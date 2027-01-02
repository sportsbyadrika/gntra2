<?php
declare(strict_types=1);

namespace App;

/** Every change to an assessment goes through here, inside a transaction with the row locked. */
final class Assessments
{
    private const LOCKED = 'This assessment has already been submitted and cannot be edited.';

    private static function lock(int $personId, int $userId): array
    {
        $row = Db::row(
            'SELECT a.*, p.category, p.role_id FROM assessments a JOIN personnel p ON p.id = a.personnel_id
             WHERE p.id = ? AND p.user_id = ? FOR UPDATE',
            [$personId, $userId]
        ) ?? throw new HttpError(404);
        if ($row['status'] === 'submitted') {
            throw new HttpError(409, self::LOCKED);
        }
        return $row;
    }

    /** Stops any change to a person whose assessment is submitted. */
    public static function assertOpen(int $personId, int $userId): array
    {
        return self::lock($personId, $userId);
    }

    /** Pending when nothing is saved, ongoing when anything is. */
    public static function refreshStatus(int $assessmentId): void
    {
        Db::run(
            "UPDATE assessments a SET a.updated_at = ?, a.status = IF(
                EXISTS (SELECT 1 FROM assessment_answers x WHERE x.assessment_id = a.id)
                OR CONCAT_WS('', a.evidence, a.achievements, a.strengths, a.improvements, a.training, a.goals, a.recommendation) <> '',
                'ongoing', 'pending')
             WHERE a.id = ? AND a.status <> 'submitted'",
            [date('Y-m-d H:i:s'), $assessmentId]
        );
    }

    public static function saveAnswer(int $personId, int $userId, int $number, string $value): array
    {
        if ($number < 1 || $number > Scoring::QUESTIONS || !in_array($value, ['1', '2', '3', '4', '5', 'NA'], true)) {
            throw new HttpError(422, 'Choose 1 to 5, or NA.');
        }
        return Db::transaction(static function () use ($personId, $userId, $number, $value): array {
            $a = self::lock($personId, $userId);
            $na = $value === 'NA';
            Db::run(
                'INSERT INTO assessment_answers (assessment_id, question_number, score, is_na) VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE score = VALUES(score), is_na = VALUES(is_na)',
                [$a['id'], $number, $na ? null : (int) $value, (int) $na]
            );
            self::refreshStatus((int) $a['id']);
            return self::state($a);
        });
    }

    public static function saveRemark(int $personId, int $userId, string $field, string $value): array
    {
        return Db::transaction(static function () use ($personId, $userId, $field, $value): array {
            $a = self::lock($personId, $userId);
            if ($field === 'recommendation') {
                if ($value !== '' && !in_array($value, Scoring::RECOMMENDATIONS[$a['category']], true)) {
                    throw new HttpError(422, 'Choose a recommendation from the list.');
                }
            } elseif (!isset(Scoring::REMARKS[$field])) {
                throw new HttpError(422, 'Unknown entry.');
            }
            // $field is one of the fixed names checked above.
            Db::run("UPDATE assessments SET `$field` = ? WHERE id = ?", [$value === '' ? null : $value, $a['id']]);
            $a[$field] = $value;
            self::refreshStatus((int) $a['id']);
            return self::state($a);
        });
    }

    private static function state(array $a): array
    {
        $answers = People::answers([$a['id']])[$a['id']];
        return Scoring::calculate($answers) + [
            'missing' => Scoring::missing($answers, $a['evidence'], $a['recommendation'], $a['category']),
        ];
    }

    public static function submit(int $personId, int $userId): void
    {
        Db::transaction(static function () use ($personId, $userId): void {
            $a = self::lock($personId, $userId);
            $answers = People::answers([$a['id']])[$a['id']];
            $missing = Scoring::missing($answers, $a['evidence'], $a['recommendation'], $a['category']);
            if ($missing) {
                throw new HttpError(422, 'This assessment is not complete. Still needed: ' . implode(', ', $missing) . '.');
            }
            $result = Scoring::calculate($answers);
            Db::run(
                'UPDATE assessment_answers x JOIN questions q ON q.role_id = ? AND q.number = x.question_number
                 SET x.title_en = q.title_en, x.text_en = q.text_en, x.title_ml = q.title_ml, x.text_ml = q.text_ml
                 WHERE x.assessment_id = ?',
                [$a['role_id'], $a['id']]
            );
            $now = date('Y-m-d H:i:s');
            Db::run(
                "UPDATE assessments SET status = 'submitted', total = ?, grade = ?, period_from = ?, period_to = ?,
                 submitted_at = ?, submitted_by = ?, updated_at = ? WHERE id = ?",
                [$result['total'], $result['grade'], setting('period_from') ?: null, setting('period_to') ?: null, $now, $userId, $now, $a['id']]
            );
            audit('assessment_submitted', 'Personnel ID ' . $personId);
        });
    }

    /**
     * A correction by the admin. The assessment stays submitted and the total is calculated again.
     * @param array<string,string>     $person  name, staff_code, designation
     * @param array<int, int|string>   $answers all 20, 1..5 or 'NA'
     * @param array<string,string>     $remarks the fields of Scoring::REMARKS and the recommendation
     */
    public static function correct(int $personId, array $person, array $answers, array $remarks, string $reason): void
    {
        Db::transaction(static function () use ($personId, $person, $answers, $remarks, $reason): void {
            $a = Db::row('SELECT a.*, p.category FROM assessments a JOIN personnel p ON p.id = a.personnel_id WHERE p.id = ? FOR UPDATE', [$personId]) ?? throw new HttpError(404);
            if ($a['status'] !== 'submitted') {
                throw new HttpError(422, 'Only a submitted assessment can be edited here. The team leader can still edit this one.');
            }
            $missing = Scoring::missing($answers, $remarks['evidence'], $remarks['recommendation'], $a['category']);
            if ($missing) {
                throw new HttpError(422, 'Still needed: ' . implode(', ', $missing) . '.');
            }
            $changes = [];
            foreach (People::answers([$a['id']])[$a['id']] as $n => $old) {
                if ($old !== $answers[$n]) {
                    $na = $answers[$n] === 'NA';
                    Db::run('UPDATE assessment_answers SET score = ?, is_na = ? WHERE assessment_id = ? AND question_number = ?', [$na ? null : $answers[$n], (int) $na, $a['id'], $n]);
                    $changes[] = "Q$n $old to {$answers[$n]}";
                }
            }
            $result = Scoring::calculate($answers);
            Db::run('UPDATE personnel SET name = ?, staff_code = ?, designation = ? WHERE id = ?', [$person['name'], $person['staff_code'], $person['designation'], $personId]);
            Db::run('UPDATE assessments SET total = ?, grade = ?, updated_at = ? WHERE id = ?', [$result['total'], $result['grade'], date('Y-m-d H:i:s'), $a['id']]);
            foreach ([...array_keys(Scoring::REMARKS), 'recommendation'] as $field) {
                Db::run("UPDATE assessments SET `$field` = ? WHERE id = ?", [$remarks[$field] === '' ? null : $remarks[$field], $a['id']]);
            }
            audit('assessment_corrected', "Personnel ID $personId. Reason: $reason. Total " . fmt_score($a['total']) . ' to ' . fmt_score($result['total']) . ($changes ? '. ' . implode(', ', $changes) : ''));
        });
    }

    /** When the admin last corrected a submitted assessment, or null. */
    public static function correctedAt(array $person): ?string
    {
        return $person['status'] !== 'submitted' ? null : Db::value(
            "SELECT MAX(created_at) FROM audit_logs WHERE action = 'assessment_corrected' AND detail LIKE ? AND created_at >= ?",
            ["Personnel ID {$person['id']}.%", $person['submitted_at']]
        );
    }

    /** The admin can delete an entry in any state. Answers and the review go with it. */
    public static function delete(int $personId): void
    {
        Db::transaction(static function () use ($personId): void {
            $p = People::get($personId, null);
            Db::run('DELETE FROM personnel WHERE id = ?', [$personId]);
            audit('entry_deleted', "Personnel ID $personId. {$p['name']}" . ($p['staff_code'] !== '' ? " ({$p['staff_code']})" : '') . ", team leader {$p['user_name']}, {$p['status']}" . ($p['total'] !== null ? ', total ' . fmt_score($p['total']) : ''));
        });
    }

    public static function reopen(int $personId, string $reason): void
    {
        Db::transaction(static function () use ($personId, $reason): void {
            $a = Db::row('SELECT * FROM assessments WHERE personnel_id = ? FOR UPDATE', [$personId]) ?? throw new HttpError(404);
            if ($a['status'] !== 'submitted') {
                throw new HttpError(422, 'Only a submitted assessment can be reopened.');
            }
            Db::run('DELETE FROM assessment_reviews WHERE assessment_id = ?', [$a['id']]);
            Db::run(
                "UPDATE assessments SET status = 'ongoing', total = NULL, grade = NULL, period_from = NULL, period_to = NULL,
                 submitted_at = NULL, submitted_by = NULL, updated_at = ? WHERE id = ?",
                [date('Y-m-d H:i:s'), $a['id']]
            );
            Db::run('UPDATE assessment_answers SET title_en = NULL, text_en = NULL, title_ml = NULL, text_ml = NULL WHERE assessment_id = ?', [$a['id']]);
            audit('assessment_reopened', "Personnel ID $personId. Reason: $reason");
        });
    }

    /** Called when a person's role changes: removes answers to questions that differ in the new role. */
    public static function clearChangedAnswers(int $assessmentId, int $oldRole, int $newRole): void
    {
        Db::run(
            'DELETE x FROM assessment_answers x
             JOIN questions o ON o.role_id = ? AND o.number = x.question_number
             JOIN questions n ON n.role_id = ? AND n.number = x.question_number
             WHERE x.assessment_id = ? AND (o.title_en <> n.title_en OR o.text_en <> n.text_en)',
            [$oldRole, $newRole, $assessmentId]
        );
    }
}

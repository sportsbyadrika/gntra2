<?php
declare(strict_types=1);

namespace App;

/** Reads personnel together with the state of their assessment. */
final class People
{
    private const SELECT = "SELECT p.*, r.code AS role_code, r.label AS role_label, r.name AS role_name,
            sm.name AS sub_module, sm.lead_name AS sub_module_lead, m.id AS module_id, m.name AS module,
            u.name AS user_name,
            a.id AS assessment_id, a.status, a.evidence, a.achievements, a.strengths, a.improvements, a.training,
            a.goals, a.recommendation, a.total, a.grade, a.period_from, a.period_to, a.submitted_at, a.updated_at,
            v.final_score, v.reason AS review_reason, v.discussed_on, v.employee_comments, v.reviewed_at,
            (SELECT COUNT(*) FROM assessment_answers x WHERE x.assessment_id = a.id) AS answered,
            (SELECT x.score FROM assessment_answers x WHERE x.assessment_id = a.id AND x.question_number = 4) AS integrity_score
        FROM personnel p
        JOIN roles r ON r.id = p.role_id
        JOIN sub_modules sm ON sm.id = p.sub_module_id
        JOIN modules m ON m.id = sm.module_id
        JOIN users u ON u.id = p.user_id
        JOIN assessments a ON a.personnel_id = p.id
        LEFT JOIN assessment_reviews v ON v.assessment_id = a.id";

    // Empanelled staff always come first.
    private const ORDER = " ORDER BY FIELD(p.category,'empanelled','on_role'), p.name, p.id";

    /** @param array<string,string> $f filters: user, status, category, role, module, sub_module, q */
    public static function find(array $f): array
    {
        $where = $params = [];
        $columns = ['user' => 'p.user_id', 'status' => 'a.status', 'category' => 'p.category', 'role' => 'r.code', 'module' => 'm.id', 'sub_module' => 'sm.id'];
        foreach ($columns as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $params[] = $f[$key];
            }
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = "(p.name LIKE ? ESCAPE '|' OR p.staff_code LIKE ? ESCAPE '|')";
            $like = '%' . strtr($f['q'], ['|' => '||', '%' => '|%', '_' => '|_']) . '%';
            array_push($params, $like, $like);
        }
        return Db::all(self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . self::ORDER, $params);
    }

    /** A person, limited to one team lead unless $userId is null (admin). */
    public static function get(int $id, ?int $userId): array
    {
        $sql = self::SELECT . ' WHERE p.id = ?' . ($userId === null ? '' : ' AND p.user_id = ?');
        return Db::row($sql, $userId === null ? [$id] : [$id, $userId]) ?? throw new HttpError(404);
    }

    /** @return array<int, array<int, int|string>> assessment id => question number => 1..5 or 'NA' */
    public static function answers(array $assessmentIds): array
    {
        if (!$assessmentIds) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($assessmentIds), '?'));
        $out = array_fill_keys($assessmentIds, []);
        foreach (Db::all("SELECT assessment_id, question_number, score, is_na FROM assessment_answers WHERE assessment_id IN ($marks) ORDER BY question_number", array_values($assessmentIds)) as $r) {
            $out[$r['assessment_id']][(int) $r['question_number']] = $r['is_na'] ? 'NA' : (int) $r['score'];
        }
        return $out;
    }

    /** Questions for a person. A submitted assessment shows the wording used at that time. */
    public static function questions(array $person): array
    {
        if ($person['status'] === 'submitted') {
            return Db::all(
                "SELECT question_number AS number, IF(question_number <= 12, 'common', 'role') AS section, title_en, text_en, title_ml, text_ml
                 FROM assessment_answers WHERE assessment_id = ? ORDER BY question_number",
                [$person['assessment_id']]
            );
        }
        return Db::all('SELECT number, section, title_en, text_en, title_ml, text_ml FROM questions WHERE role_id = ? ORDER BY number', [$person['role_id']]);
    }

    public static function counts(array $people): array
    {
        $c = ['all' => count($people), 'pending' => 0, 'ongoing' => 0, 'submitted' => 0];
        foreach ($people as $p) {
            $c[$p['status']]++;
        }
        return $c;
    }

    public static function roles(): array
    {
        return Db::all('SELECT * FROM roles ORDER BY id');
    }
}

<?php
declare(strict_types=1);

namespace App;

/**
 * Joins the employee master with the submitted assessments of the team leads
 * and the written exam scores.
 */
final class PerformanceReport
{
    /** The team leader score is a percentage. */
    private const LEAD_MARKS = 100;

    public const MISSING = [
        'lead' => 'Team leader score not submitted',
        'exam' => 'Exam result not entered',
        'any'  => 'Either one missing',
    ];

    /** Same spelling apart from capitals, dots and spaces. */
    private static function plain(string $name): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', mb_strtolower($name)));
    }

    /**
     * Finds the employee of each submitted assessment: first by employee ID, and
     * if that is not in the master, by name and category when only one employee fits.
     * @return array{0: array<int, array[]>, 1: array[]} entries by employee, and entries without an employee
     */
    private static function entries(): array
    {
        $byCode = $byName = [];
        foreach (Db::all('SELECT id, employee_code, name, category FROM employees') as $e) {
            $byCode['#' . mb_strtolower($e['employee_code'])] = $e;
            $byName[$e['category'] . ' ' . self::plain($e['name'])][] = $e;
        }
        $matched = $unmatched = [];
        $submitted = Db::all(
            "SELECT p.id, p.name, p.staff_code, p.category, u.name AS lead_name, a.total
             FROM personnel p JOIN assessments a ON a.personnel_id = p.id JOIN users u ON u.id = p.user_id
             WHERE a.status = 'submitted' AND a.total IS NOT NULL ORDER BY u.name, p.name, p.id"
        );
        foreach ($submitted as $p) {
            $employee = $byCode['#' . mb_strtolower(trim($p['staff_code']))] ?? null;
            $p['by_name'] = $employee === null;
            if ($employee === null) {
                $same = $byName[$p['category'] . ' ' . self::plain($p['name'])] ?? [];
                $employee = count($same) === 1 ? $same[0] : null;
            }
            if ($employee === null) {
                $unmatched[] = $p;
                continue;
            }
            $p['other_name'] = self::plain($p['name']) !== self::plain($employee['name']);
            $matched[(int) $employee['id']][] = $p;
        }
        return [$matched, $unmatched];
    }

    /**
     * @param array<string,string> $f q, category and missing (a key of MISSING)
     * @return array{rows: array[], exams: array[], unmatched: array[], marks: float} marks is the highest possible total
     */
    public static function build(array $f): array
    {
        [$where, $params] = ExamSheet::employeeFilter($f);
        [$matched, $unmatched] = self::entries();
        $scores = [];
        foreach (Db::all('SELECT employee_id, exam_id, SUM(marks) AS total FROM exam_scores GROUP BY employee_id, exam_id') as $s) {
            $scores[$s['employee_id']][$s['exam_id']] = $s['total'];
        }
        $exams = Db::all('SELECT id, name, total_marks FROM exams ORDER BY created_at, id');
        $rows = Db::all("SELECT e.* FROM employees e WHERE $where ORDER BY e.name, e.id", $params);
        foreach ($rows as &$r) {
            $r['entries'] = $matched[$r['id']] ?? [];
            $totals = array_map(floatval(...), array_column($r['entries'], 'total'));
            $r['average'] = $totals ? round(array_sum($totals) / count($totals), 1) : null;
            $r['exams'] = $scores[$r['id']] ?? [];
            $noLead = !$totals;
            // With several exams, one that is not entered is enough.
            $noExam = !$exams || count($r['exams']) < count($exams);
            $r['incomplete'] = $noLead || $noExam;
            $r['total'] = $noLead && !$r['exams'] ? null : round((float) $r['average'] + array_sum(array_map(floatval(...), $r['exams'])), 2);
            $r['show'] = match ($f['missing'] ?? '') {
                'lead'  => $noLead,
                'exam'  => $noExam,
                'any'   => $noLead || $noExam,
                default => true,
            };
        }
        unset($r);
        return [
            'rows'      => array_values(array_filter($rows, static fn ($r) => $r['show'])),
            'exams'     => $exams,
            'unmatched' => $unmatched,
            'marks'     => self::LEAD_MARKS + array_sum(array_map(floatval(...), array_column($exams, 'total_marks'))),
        ];
    }
}

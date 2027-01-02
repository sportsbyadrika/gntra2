<?php
declare(strict_types=1);

namespace App;

/** Written exams: the employees of an exam with their marks in every series. */
final class ExamSheet
{
    public const MAX_SERIES = 20;
    // 25 rows of 20 series stay well below PHP's usual limit of 1000 form fields.
    private const ROWS = 25;

    public static function exam(int $id, bool $lock = false): array
    {
        $exam = Db::row('SELECT * FROM exams WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]) ?? throw new HttpError(404);
        $exam['limits'] = $exam['series_marks'] === '' ? [] : explode(',', $exam['series_marks']);
        return $exam;
    }

    public static function exams(): array
    {
        return Db::all(
            'SELECT x.*, (SELECT COUNT(DISTINCT s.employee_id) FROM exam_scores s WHERE s.exam_id = x.id) AS entered,
                (SELECT COUNT(*) FROM employees) AS employees
             FROM exams x ORDER BY x.created_at DESC, x.id DESC'
        );
    }

    /** Marks in hundredths, so that sums are exact. Null when it is not a valid number of marks. */
    public static function hundredths(string $text): ?int
    {
        return preg_match('/^\d{1,4}(\.\d{1,2})?$/D', $text) ? (int) round((float) $text * 100) : null;
    }

    /** @return array{0: string, 1: array} condition on employees e, and its values */
    public static function employeeFilter(array $f): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($f['category'] ?? '') !== '') {
            $where[] = 'e.category = ?';
            $params[] = $f['category'];
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = "(e.name LIKE ? ESCAPE '|' OR e.employee_code LIKE ? ESCAPE '|' OR e.email LIKE ? ESCAPE '|')";
            $like = '%' . strtr($f['q'], ['|' => '||', '%' => '|%', '_' => '|_']) . '%';
            array_push($params, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    /** @return array{0: int, 1: int, 2: string} current page, number of pages, LIMIT clause */
    public static function page(int $found, int $size): array
    {
        $pages = max(1, (int) ceil($found / $size));
        $page = min($pages, max(1, (int) query('page')));
        return [$page, $pages, "LIMIT $size OFFSET " . ($page - 1) * $size];
    }

    public static function filters(): array
    {
        return ['state' => query('state'), 'category' => query('category'), 'q' => query('q')];
    }

    /** Rows with 'marks' as a list of text, empty when not entered yet. */
    private static function rows(int $examId, string $where, array $params, string $limit = ''): array
    {
        $rows = Db::all(
            "SELECT e.*, t.marks, t.total, t.entered_at, u.name AS entered_by
             FROM employees e
             LEFT JOIN (SELECT employee_id, GROUP_CONCAT(marks ORDER BY series) AS marks, SUM(marks) AS total, MAX(entered_at) AS entered_at, MAX(entered_by) AS entered_by
                        FROM exam_scores WHERE exam_id = ? GROUP BY employee_id) t ON t.employee_id = e.id
             LEFT JOIN users u ON u.id = t.entered_by
             WHERE $where ORDER BY e.name, e.id $limit",
            [$examId, ...$params]
        );
        foreach ($rows as &$r) {
            $r['marks'] = $r['marks'] === null ? [] : array_map(fmt_marks(...), explode(',', $r['marks']));
        }
        return $rows;
    }

    public static function all(int $examId): array
    {
        return self::rows($examId, '1 = 1', []);
    }

    /** Everything the view needs for one page of the sheet. */
    public static function view(int $examId): array
    {
        $f = self::filters();
        [$where, $params] = self::employeeFilter($f);
        $has = 'EXISTS (SELECT 1 FROM exam_scores s WHERE s.employee_id = e.id AND s.exam_id = ?)';
        $entered = (int) Db::value("SELECT COUNT(*) FROM employees e WHERE $where AND $has", [...$params, $examId]);
        $all = (int) Db::value("SELECT COUNT(*) FROM employees e WHERE $where", $params);
        $counts = ['' => $all, 'pending' => $all - $entered, 'entered' => $entered];
        if (isset($counts[$f['state']]) && $f['state'] !== '') {
            $where .= ' AND ' . ($f['state'] === 'pending' ? 'NOT ' : '') . $has;
            $params[] = $examId;
        } else {
            $f['state'] = '';
        }
        [$page, $pages, $limit] = self::page($counts[$f['state']], self::ROWS);
        return [
            'exam'    => self::exam($examId),
            'rows'    => self::rows($examId, $where, $params, $limit),
            'filters' => $f,
            'counts'  => $counts,
            'page'    => $page,
            'pages'   => $pages,
        ];
    }

    private static function problem(array $exam, array $marks): string
    {
        if (in_array('', $marks, true)) {
            return "Enter the marks of all {$exam['series_count']} series. Use 0 where there are no marks.";
        }
        $sum = 0;
        foreach ($marks as $i => $m) {
            $value = self::hundredths($m);
            if ($value === null) {
                return 'Series ' . ($i + 1) . ' must be a number, with at most two decimal places.';
            }
            if ($exam['limits'] && $value > self::hundredths($exam['limits'][$i])) {
                return 'Series ' . ($i + 1) . " cannot be more than {$exam['limits'][$i]}.";
            }
            $sum += $value;
        }
        return $sum > round((float) $exam['total_marks'] * 100)
            ? 'The total is ' . fmt_marks($sum / 100) . ', more than the ' . fmt_marks($exam['total_marks']) . ' marks of this exam.'
            : '';
    }

    /**
     * Saves the rows that were changed, or none at all if any of them has a mistake.
     * @param array<int, string[]> $sent   employee => marks as typed
     * @param array<int, string>   $before employee => marks that were on the page when it was opened
     * @return array{0: int, 1: array<int, string>} number of rows saved, problems by employee
     */
    public static function save(int $examId, array $sent, array $before): array
    {
        return Db::transaction(static function () use ($examId, $sent, $before): array {
            // The lock makes two people saving the same exam wait for each other.
            $exam = self::exam($examId, true);
            $errors = $changes = [];
            if ($sent) {
                $marks = implode(',', array_fill(0, count($sent), '?'));
                foreach (self::rows($examId, "e.id IN ($marks)", array_keys($sent)) as $r) {
                    $id = (int) $r['id'];
                    $now = implode(',', $r['marks']);
                    $blank = implode('', $sent[$id]) === '';
                    $new = $blank ? '' : implode(',', array_map(static fn ($m) => self::hundredths($m) === null ? $m : fmt_marks($m), $sent[$id]));
                    if ($new === ($before[$id] ?? '') || $new === $now) {
                        continue;
                    }
                    $problem = match (true) {
                        $now !== ($before[$id] ?? '') => 'Someone else has changed these marks to ' . ($now === '' ? 'empty' : $now) . '. Check them, then save again if yours are correct.',
                        $blank => '',
                        default => self::problem($exam, $sent[$id]),
                    };
                    if ($problem !== '') {
                        $errors[$id] = "{$r['name']} ({$r['employee_code']}): $problem";
                    }
                    $changes[] = [$id, $r['employee_code'], $now, $new];
                }
            }
            if ($errors) {
                return [0, $errors];
            }
            $time = date('Y-m-d H:i:s');
            $added = 0;
            foreach ($changes as [$id, $code, $old, $new]) {
                Db::run('DELETE FROM exam_scores WHERE exam_id = ? AND employee_id = ?', [$examId, $id]);
                foreach ($new === '' ? [] : explode(',', $new) as $i => $m) {
                    Db::run('INSERT INTO exam_scores (exam_id, employee_id, series, marks, entered_by, entered_at) VALUES (?,?,?,?,?,?)', [$examId, $id, $i + 1, $m, Auth::id(), $time]);
                }
                if ($old === '') {
                    $added++;
                } else {
                    audit('exam_score_changed', "{$exam['name']}, $code: $old to " . ($new === '' ? 'empty' : $new));
                }
            }
            if ($added) {
                audit('exam_scores_entered', "{$exam['name']}: $added " . ($added === 1 ? 'employee' : 'employees'));
            }
            return [count($changes), []];
        });
    }
}

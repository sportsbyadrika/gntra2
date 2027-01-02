<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Csv;
use App\Db;
use App\ExamSheet;
use App\HttpError;
use App\View;

/** Employee master, kept by the admin. Officials enter exam scores against it. */
final class Employees
{
    private const IMPORT_ROWS = 2000;
    private const TITLES = [
        'employee id' => 'code', 'employeeid' => 'code', 'employee_id' => 'code', 'employee code' => 'code', 'emp id' => 'code', 'id' => 'code',
        'name' => 'name', 'employee name' => 'name',
        'email' => 'email', 'email id' => 'email', 'e-mail' => 'email',
        'category' => 'category',
    ];

    public static function index(): void
    {
        $f = ['q' => query('q'), 'category' => query('category')];
        [$where, $params] = ExamSheet::employeeFilter($f);
        $counts = Db::pairs('SELECT category, COUNT(*) FROM employees GROUP BY category');
        $found = (int) Db::value("SELECT COUNT(*) FROM employees e WHERE $where", $params);
        [$page, $pages, $limit] = ExamSheet::page($found, 50);
        View::show('admin/employees', [
            'title'     => 'Employees',
            'nav'       => 'employees',
            'employees' => Db::all("SELECT e.*, (SELECT COUNT(DISTINCT s.exam_id) FROM exam_scores s WHERE s.employee_id = e.id) AS exams FROM employees e WHERE $where ORDER BY e.name, e.id $limit", $params),
            'counts'    => ['' => array_sum($counts)] + $counts + ['empanelled' => 0, 'on_role' => 0],
            'filters'   => $f,
            'found'     => $found,
            'page'      => $page,
            'pages'     => $pages,
        ]);
    }

    /** @param string[] $errors */
    private static function importPage(array $errors = []): void
    {
        if ($errors) {
            http_response_code(422);
        }
        View::show('admin/employees-import', ['title' => 'Upload employees', 'nav' => 'employees', 'errors' => $errors, 'limit' => self::IMPORT_ROWS]);
    }

    public static function importForm(): void
    {
        self::importPage();
    }

    public static function sample(): void
    {
        Csv::send('employees-sample', ['Employee ID', 'Name', 'Email', 'Category'], [
            ['EMP001', 'Example Name One', 'employee.one@example.com', 'Empanelled'],
            ['EMP002', 'Example Name Two', 'employee.two@example.com', 'On-role'],
        ]);
    }

    private static function category(string $text): ?string
    {
        $letters = preg_replace('/[^a-z]/', '', mb_strtolower($text));
        return match (true) {
            str_starts_with($letters, 'empanel') => 'empanelled',
            str_starts_with($letters, 'onrol')   => 'on_role',
            default => null,
        };
    }

    /** @param array<string,string> $r code, name, email and category */
    private static function problem(array $r): string
    {
        return match (true) {
            $r['code'] === '' => 'Enter the employee ID.',
            !preg_match('~^[A-Za-z0-9][A-Za-z0-9 ./_-]{0,39}$~D', $r['code']) => 'The employee ID can have only English letters, numbers, spaces and . / _ - (at most 40).',
            $r['name'] === '' => 'Enter the name.',
            mb_strlen($r['name']) > 120 => 'The name is too long.',
            mb_strlen($r['email']) > 190 || !filter_var($r['email'], FILTER_VALIDATE_EMAIL) => 'Enter a valid email.',
            self::category($r['category']) === null => 'The category must be Empanelled or On-role.',
            default => '',
        };
    }

    /** Adds new employees and updates those whose employee ID is already here, or changes nothing if any row has a mistake. */
    public static function import(): void
    {
        [$rows, $errors] = Csv::read(self::TITLES, ['code', 'name', 'email', 'category'], 'Employee ID, Name, Email and Category', self::IMPORT_ROWS, 'employees');
        $seen = [];
        foreach ($rows as $line => $r) {
            $code = mb_strtolower($r['code']);
            $problem = isset($seen[$code]) && $code !== '' ? "The employee ID is the same as in row {$seen[$code]}." : self::problem($r);
            $seen[$code] ??= $line;
            if ($problem !== '') {
                $errors[] = "Row $line" . ($r['name'] !== '' ? " ({$r['name']})" : '') . ": $problem";
            }
        }
        if ($errors) {
            self::importPage($errors);
            return;
        }

        [$added, $updated] = Db::transaction(static function () use ($rows): array {
            $before = (int) Db::value('SELECT COUNT(*) FROM employees');
            foreach ($rows as $r) {
                Db::run(
                    'INSERT INTO employees (employee_code, name, email, category) VALUES (?,?,?,?)
                     ON DUPLICATE KEY UPDATE name=VALUES(name), email=VALUES(email), category=VALUES(category)',
                    [$r['code'], $r['name'], mb_strtolower($r['email']), self::category($r['category'])]
                );
            }
            $added = (int) Db::value('SELECT COUNT(*) FROM employees') - $before;
            $counts = [$added, count($rows) - $added];
            audit('employees_imported', "{$counts[0]} added, {$counts[1]} already present and updated");
            return $counts;
        });
        flash('success', "Employees added: $added. Already present and updated: $updated.");
        redirect('/admin/employees');
    }

    private static function employee(int $id): array
    {
        return Db::row('SELECT * FROM employees WHERE id = ?', [$id]) ?? throw new HttpError(404);
    }

    public static function edit(int $id, string $error = '', array $v = []): void
    {
        $e = self::employee($id);
        if ($error !== '') {
            http_response_code(422);
        }
        View::show('admin/employee', ['title' => 'Edit employee', 'nav' => 'employees', 'id' => $id, 'v' => $v ?: ['code' => $e['employee_code']] + $e, 'error' => $error]);
    }

    public static function update(int $id): void
    {
        $old = self::employee($id);
        $v = ['code' => input('code', 40), 'name' => input('name', 120), 'email' => mb_strtolower(input('email', 190)), 'category' => input('category', 20)];
        $error = self::problem($v);
        if ($error === '') {
            try {
                Db::run('UPDATE employees SET employee_code = ?, name = ?, email = ?, category = ? WHERE id = ?', [$v['code'], $v['name'], $v['email'], self::category($v['category']), $id]);
                audit('employee_updated', $old['employee_code'] . ($old['employee_code'] === $v['code'] ? '' : ' to ' . $v['code']));
                flash('success', 'The details have been saved.');
                redirect('/admin/employees');
            } catch (\PDOException $x) {
                if (!Db::isDuplicate($x)) {
                    throw $x;
                }
                $error = 'Another employee already has this employee ID.';
            }
        }
        self::edit($id, $error, $v);
    }

    public static function delete(int $id): void
    {
        $employee = self::employee($id);
        try {
            Db::run('DELETE FROM employees WHERE id = ?', [$id]);
            audit('employee_deleted', $employee['employee_code']);
            flash('success', "{$employee['name']} has been removed.");
        } catch (\PDOException $x) {
            if (!Db::isInUse($x)) {
                throw $x;
            }
            flash('error', "{$employee['name']} has exam scores and cannot be removed.");
        }
        redirect('/admin/employees');
    }
}

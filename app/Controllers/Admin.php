<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Assessments;
use App\Auth;
use App\Db;
use App\HttpError;
use App\People;
use App\Report;
use App\Scoring;
use App\View;

final class Admin
{
    // ---------------------------------------------------------------- dashboard

    public static function dashboard(): void
    {
        $leads = Db::all(
            "SELECT u.id, u.name, u.email, u.is_active, u.last_login_at,
                (SELECT GROUP_CONCAT(m.name ORDER BY m.name SEPARATOR ', ') FROM modules m WHERE m.user_id = u.id) AS modules,
                COUNT(a.id) AS people,
                COALESCE(SUM(a.status = 'pending'), 0) AS pending,
                COALESCE(SUM(a.status = 'ongoing'), 0) AS ongoing,
                COALESCE(SUM(a.status = 'submitted'), 0) AS submitted,
                GREATEST(COALESCE(MAX(a.updated_at), '2000-01-01'), COALESCE(u.last_login_at, '2000-01-01')) AS last_activity
             FROM users u
             LEFT JOIN personnel p ON p.user_id = u.id
             LEFT JOIN assessments a ON a.personnel_id = p.id
             WHERE u.role = 'lead' AND (u.is_active = 1 OR p.id IS NOT NULL)
             GROUP BY u.id ORDER BY u.name"
        );
        $people = People::find([]);
        View::show('admin/dashboard', [
            'title'   => 'Dashboard',
            'nav'     => 'dashboard',
            'leads'   => $leads,
            'counts'  => People::counts($people),
            'flagged' => array_values(array_filter($people, static fn ($p) => (int) $p['integrity_score'] === 1)),
            'noHost'  => setting('host_name') === '' || setting('host_designation') === '' || setting('host_contact') === '',
        ]);
    }

    // ---------------------------------------------------------------- team leads

    public static function users(): void
    {
        $issued = $_SESSION['issued'] ?? [];
        unset($_SESSION['issued']);
        View::show('admin/users', [
            'title'  => 'Team leads',
            'nav'    => 'users',
            'users'  => Db::all("SELECT u.*, (SELECT COUNT(*) FROM personnel p WHERE p.user_id = u.id) AS people FROM users u WHERE u.role = 'lead' ORDER BY u.is_active DESC, u.name"),
            'issued' => $issued,
        ]);
    }

    private static function lead(int $id): array
    {
        return Db::row("SELECT * FROM users WHERE id = ? AND role = 'lead'", [$id]) ?? throw new HttpError(404);
    }

    private static function userForm(array $user, string $error = ''): void
    {
        if ($error !== '') {
            http_response_code(422);
        }
        View::show('admin/user', ['title' => empty($user['id']) ? 'Add team lead' : 'Edit team lead', 'nav' => 'users', 'user' => $user, 'error' => $error]);
    }

    private static function readUser(): array
    {
        $v = ['name' => input('name', 120), 'email' => mb_strtolower(input('email', 190)), 'mobile' => input('mobile', 20)];
        return [$v, self::userProblem($v)];
    }

    private static function userProblem(array $v): string
    {
        return match (true) {
            $v['name'] === '' => 'Enter the name.',
            mb_strlen($v['name']) > 120 => 'The name is too long.',
            mb_strlen($v['email']) > 190 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL) => 'Enter a valid email.',
            $v['mobile'] !== '' && !preg_match('/^\+?[0-9 ]{8,16}$/', $v['mobile']) => 'Enter a valid mobile number, or leave it empty.',
            default => '',
        };
    }

    // ---------------------------------------------------------------- team leads from a CSV file

    private const IMPORT_ROWS = 200;
    private const IMPORT_BYTES = 200 * 1024;

    /** @param string[] $errors */
    private static function importPage(array $errors = []): void
    {
        if ($errors) {
            http_response_code(422);
        }
        View::show('admin/import', ['title' => 'Upload team leads', 'nav' => 'users', 'errors' => $errors, 'limit' => self::IMPORT_ROWS]);
    }

    public static function importForm(): void
    {
        self::importPage();
    }

    public static function importSample(): void
    {
        self::csv('team-leads-sample', ['Name', 'Email', 'Mobile'], [['Example Name One', 'lead.one@example.com', '9000000001'], ['Example Name Two', 'lead.two@example.com', '']]);
    }

    /**
     * Reads the uploaded file.
     * @return array{0: array<int, array>, 1: string[]} rows by line number, and problems
     */
    private static function readImport(): array
    {
        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [[], ['Choose a CSV file.']];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > self::IMPORT_BYTES) {
            return [[], ['The file could not be uploaded. It must be smaller than 200 KB.']];
        }
        $text = (string) file_get_contents($file['tmp_name']);
        if (str_starts_with($text, "PK")) {
            return [[], ['This is an Excel file. In Excel, choose Save As and select "CSV UTF-8 (Comma delimited)".']];
        }
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (!mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
            return [[], ['The file has characters that cannot be read. Save it as "CSV UTF-8 (Comma delimited)".']];
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $first = strtok($text, "\n") ?: '';
        $separator = ',';
        foreach ([';', "\t"] as $s) {
            $separator = substr_count($first, $s) > substr_count($first, $separator) ? $s : $separator;
        }
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);

        $names = ['name' => 'name', 'team lead' => 'name', 'team lead name' => 'name', 'email' => 'email', 'email id' => 'email', 'e-mail' => 'email', 'mobile' => 'mobile', 'mobile number' => 'mobile', 'phone' => 'mobile'];
        $columns = [];
        foreach (fgetcsv($handle, null, $separator, '"', '') ?: [] as $i => $title) {
            $key = $names[mb_strtolower(trim((string) $title))] ?? null;
            if ($key !== null) {
                $columns[$key] ??= $i;
            }
        }
        if (!isset($columns['name'], $columns['email'])) {
            return [[], ['The first row must have the column titles Name, Email and Mobile.']];
        }

        $rows = [];
        for ($line = 2; ($cells = fgetcsv($handle, null, $separator, '"', '')) !== false; $line++) {
            $cell = static fn (string $k) => trim((string) ($cells[$columns[$k] ?? -1] ?? ''));
            $row = ['name' => $cell('name'), 'email' => mb_strtolower($cell('email')), 'mobile' => str_replace('-', ' ', $cell('mobile'))];
            if (implode('', $row) !== '') {
                $rows[$line] = $row;
            }
        }
        return match (true) {
            !$rows => [[], ['The file has no team leads below the column titles.']],
            count($rows) > self::IMPORT_ROWS => [[], ['The file has more than ' . self::IMPORT_ROWS . ' team leads. Split it into smaller files.']],
            default => [$rows, []],
        };
    }

    /** Adds every new team lead, or none at all if any row has a mistake. */
    public static function importUsers(): void
    {
        [$rows, $errors] = self::readImport();
        $seen = [];
        foreach ($rows as $line => $row) {
            $problem = self::userProblem($row);
            if ($problem === '' && isset($seen[$row['email']])) {
                $problem = "The email is the same as in row {$seen[$row['email']]}.";
            }
            $seen[$row['email']] ??= $line;
            if ($problem !== '') {
                $errors[] = "Row $line" . ($row['name'] !== '' ? " ({$row['name']})" : '') . ": $problem";
            }
        }
        if ($errors) {
            self::importPage($errors);
            return;
        }

        $existing = array_map('mb_strtolower', array_column(Db::all('SELECT email FROM users'), 'email'));
        $new = array_filter($rows, static fn ($r) => !in_array($r['email'], $existing, true));
        $skipped = array_column(array_diff_key($rows, $new), 'email');
        $issued = [];
        try {
            Db::transaction(static function () use ($new, &$issued): void {
                foreach ($new as $r) {
                    $password = Auth::temporaryPassword();
                    Db::run("INSERT INTO users (role, name, email, mobile, password_hash) VALUES ('lead',?,?,?,?)", [$r['name'], $r['email'], $r['mobile'], password_hash($password, PASSWORD_DEFAULT)]);
                    $issued[] = ['name' => $r['name'], 'email' => $r['email'], 'password' => $password];
                }
                audit('users_imported', count($issued) . ' team leads added');
            });
        } catch (\PDOException $x) {
            if (!Db::isDuplicate($x)) {
                throw $x;
            }
            self::importPage(['Two of the emails are treated as the same address. Nothing was added. Please check the file.']);
            return;
        }
        if ($issued) {
            $_SESSION['issued'] = $issued;
            flash('success', count($issued) . (count($issued) === 1 ? ' team lead has' : ' team leads have') . ' been added.');
        }
        if ($skipped) {
            flash('info', 'Already in the system, not changed: ' . implode(', ', $skipped) . '.');
        }
        redirect('/admin/users');
    }

    public static function newUser(): void
    {
        self::userForm([]);
    }

    public static function addUser(): void
    {
        [$v, $error] = self::readUser();
        if ($error === '') {
            $password = Auth::temporaryPassword();
            try {
                Db::run("INSERT INTO users (role, name, email, mobile, password_hash) VALUES ('lead',?,?,?,?)", [...array_values($v), password_hash($password, PASSWORD_DEFAULT)]);
                audit('user_created', 'User ID ' . Db::lastId());
                $_SESSION['issued'] = [['name' => $v['name'], 'email' => $v['email'], 'password' => $password]];
                redirect('/admin/users');
            } catch (\PDOException $x) {
                if (!Db::isDuplicate($x)) {
                    throw $x;
                }
                $error = 'This email is already used by another account.';
            }
        }
        self::userForm($v, $error);
    }

    public static function editUser(int $id): void
    {
        self::userForm(self::lead($id));
    }

    public static function updateUser(int $id): void
    {
        $user = self::lead($id);
        [$v, $error] = self::readUser();
        $active = input('is_active', 1) === '1' ? 1 : 0;
        if ($error === '') {
            try {
                // Deactivating also signs the user out everywhere.
                Db::run(
                    'UPDATE users SET name=?, email=?, mobile=?, is_active=?, session_version = session_version + ? WHERE id=?',
                    [...array_values($v), $active, (int) (!$active && $user['is_active']), $id]
                );
                audit('user_updated', "User ID $id" . ($active !== (int) $user['is_active'] ? ($active ? ', activated' : ', deactivated') : ''));
                flash('success', 'The details have been saved.');
                redirect('/admin/users');
            } catch (\PDOException $x) {
                if (!Db::isDuplicate($x)) {
                    throw $x;
                }
                $error = 'This email is already used by another account.';
            }
        }
        self::userForm($v + ['is_active' => $active] + $user, $error);
    }

    public static function resetPassword(int $id): void
    {
        $user = self::lead($id);
        $password = Auth::temporaryPassword();
        Auth::setPassword($id, $password, true);
        Db::run('DELETE FROM login_attempts WHERE email = ?', [$user['email']]);
        audit('password_reset', "User ID $id");
        $_SESSION['issued'] = [['name' => $user['name'], 'email' => $user['email'], 'password' => $password]];
        redirect('/admin/users');
    }

    // ---------------------------------------------------------------- personnel and assessments

    private static function filters(): array
    {
        $f = [];
        foreach (['status', 'category', 'role', 'user', 'module', 'sub_module', 'q'] as $k) {
            $f[$k] = query($k);
        }
        return $f;
    }

    public static function personnel(): void
    {
        $f = self::filters();
        View::show('admin/personnel', [
            'title'   => 'All personnel',
            'nav'     => 'personnel',
            'people'  => People::find($f),
            'counts'  => People::counts(People::find(['status' => ''] + $f)),
            'filters' => $f,
            'leads'   => Db::pairs("SELECT id, name FROM users WHERE role = 'lead' ORDER BY name"),
            'modules' => Db::pairs("SELECT m.id, CONCAT(m.name, ' (', u.name, ')') FROM modules m JOIN users u ON u.id = m.user_id ORDER BY m.name"),
            'subs'    => Db::pairs("SELECT s.id, CONCAT(s.name, ' (', m.name, ')') FROM sub_modules s JOIN modules m ON m.id = s.module_id ORDER BY s.name"),
            'roles'   => People::roles(),
        ]);
    }

    public static function assessment(int $id): void
    {
        self::showAssessment($id);
    }

    public static function report(int $id): void
    {
        Report::show(People::get($id, null), true);
    }

    private static function showAssessment(int $id, string $error = '', array $old = []): void
    {
        $person = People::get($id, null);
        $answers = People::answers([$person['assessment_id']])[$person['assessment_id']];
        if ($error !== '') {
            http_response_code(422);
        }
        View::show('assessment', [
            'title'     => $person['name'],
            'nav'       => 'personnel',
            'person'    => $person,
            'questions' => People::questions($person),
            'answers'   => $answers,
            'result'    => Scoring::calculate($answers),
            'missing'   => [],
            'editable'  => false,
            'previous'  => null,
            'next'      => null,
            'admin'     => true,
            'error'     => $error,
            'old'       => $old,
        ]);
    }

    public static function review(int $id): void
    {
        $person = People::get($id, null);
        if ($person['status'] !== 'submitted') {
            throw new HttpError(422, 'Only a submitted assessment can be reviewed.');
        }
        $v = [
            'final_score'       => input('final_score', 6),
            'review_reason'     => input('review_reason', 1000),
            'discussed_on'      => input('discussed_on', 10),
            'employee_comments' => input('employee_comments', 4000),
        ];
        $error = match (true) {
            $v['final_score'] !== '' && (!preg_match('/^\d{1,3}(\.\d)?$/', $v['final_score']) || (float) $v['final_score'] > 100) => 'The final score must be from 0 to 100, with at most one decimal place.',
            $v['final_score'] !== '' && $v['review_reason'] === '' => 'Give a reason for the final score.',
            $v['discussed_on'] !== '' && (!valid_date($v['discussed_on']) || $v['discussed_on'] > date('Y-m-d')) => 'The discussion date must be a valid date that is not in the future.',
            default => '',
        };
        if ($error !== '') {
            self::showAssessment($id, $error, $v);
            return;
        }
        Db::run(
            'INSERT INTO assessment_reviews (assessment_id, final_score, reason, discussed_on, employee_comments, reviewed_by, reviewed_at) VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE final_score=VALUES(final_score), reason=VALUES(reason), discussed_on=VALUES(discussed_on),
             employee_comments=VALUES(employee_comments), reviewed_by=VALUES(reviewed_by), reviewed_at=VALUES(reviewed_at)',
            [$person['assessment_id'], $v['final_score'] === '' ? null : $v['final_score'], $v['review_reason'], $v['discussed_on'] ?: null, $v['employee_comments'] ?: null, Auth::id(), date('Y-m-d H:i:s')]
        );
        audit('assessment_reviewed', "Personnel ID $id");
        flash('success', 'The review has been saved.');
        redirect("/admin/personnel/$id");
    }

    public static function reopen(int $id): void
    {
        People::get($id, null);
        $reason = input('reason', 300);
        if ($reason === '') {
            flash('error', 'Give a reason for reopening.');
        } else {
            Assessments::reopen($id, $reason);
            flash('success', 'The assessment is open again for the team lead.');
        }
        redirect("/admin/personnel/$id");
    }

    // ---------------------------------------------------------------- export

    /** @param iterable<array> $rows */
    private static function csv(string $filename, array $header, iterable $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Malayalam correctly
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            // A leading = + - @ would run as a formula in Excel.
            fputcsv($out, array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row), ',', '"', '');
        }
        exit;
    }

    private const LIST_HEADER = ['Name', 'ID', 'Category', 'Role', 'Designation', 'Module', 'Sub-Module', 'Sub-Module Lead', 'Team lead', 'Agency', 'Status', 'Questions answered', 'Total', 'Grade', 'Recommendation', 'Submitted on', 'Final score', 'Final grade'];

    private static function listRow(array $p): array
    {
        $final = $p['final_score'] ?? $p['total'];
        return [
            $p['name'], $p['staff_code'], category_label($p['category']), $p['role_label'], $p['designation'], $p['module'], $p['sub_module'],
            $p['sub_module_lead'], $p['user_name'], $p['agency'], ucfirst($p['status']), (int) $p['answered'], fmt_score($p['total']), (string) $p['grade'],
            (string) $p['recommendation'], fmt_time($p['submitted_at']), fmt_score($p['final_score']), $final === null ? '' : Scoring::grade((float) $final),
        ];
    }

    public static function exportList(): void
    {
        audit('exported', 'Personnel list');
        self::csv('personnel-status', self::LIST_HEADER, array_map(self::listRow(...), People::find(self::filters())));
    }

    public static function exportAll(): void
    {
        audit('exported', 'All data');
        $people = People::find([]);
        $answers = People::answers(array_column($people, 'assessment_id'));
        $header = self::LIST_HEADER;
        for ($i = 1; $i <= Scoring::QUESTIONS; $i++) {
            $header[] = "Q$i";
        }
        array_push($header, 'Main work', ...array_column(Scoring::REMARKS, 0));
        array_push($header, 'Review reason', 'Discussed on', "Person's comments");
        $rows = [];
        foreach ($people as $p) {
            $row = self::listRow($p);
            for ($i = 1; $i <= Scoring::QUESTIONS; $i++) {
                $row[] = $answers[$p['assessment_id']][$i] ?? '';
            }
            $row[] = $p['main_work'];
            foreach (array_keys(Scoring::REMARKS) as $field) {
                $row[] = (string) $p[$field];
            }
            array_push($row, (string) $p['review_reason'], fmt_date($p['discussed_on']), (string) $p['employee_comments']);
            $rows[] = $row;
        }
        self::csv('evaluation-all-data', $header, $rows);
    }

    // ---------------------------------------------------------------- settings

    private const SETTINGS = ['project_name', 'period_from', 'period_to', 'last_date', 'host_name', 'host_designation', 'host_contact'];

    private static function settingsPage(array $values, string $error = ''): void
    {
        if ($error !== '') {
            http_response_code(422);
        }
        View::show('admin/settings', ['title' => 'Settings', 'nav' => 'settings', 'v' => $values, 'error' => $error]);
    }

    public static function settings(): void
    {
        $v = [];
        foreach (self::SETTINGS as $k) {
            $v[$k] = setting($k);
        }
        self::settingsPage($v);
    }

    public static function saveSettings(): void
    {
        $v = [];
        foreach (self::SETTINGS as $k) {
            $v[$k] = input($k, 150);
        }
        $error = $v['project_name'] === '' ? 'Enter the project name.' : '';
        foreach (['period_from', 'period_to', 'last_date'] as $k) {
            if ($v[$k] !== '' && !valid_date($v[$k])) {
                $error = 'One of the dates is not valid.';
            }
        }
        if ($error === '' && $v['period_from'] !== '' && $v['period_to'] !== '' && $v['period_from'] > $v['period_to']) {
            $error = 'The assessment period must end after it starts.';
        }
        if ($error !== '') {
            self::settingsPage($v, $error);
            return;
        }
        foreach ($v as $k => $value) {
            Db::run('INSERT INTO settings (name, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$k, $value]);
        }
        audit('settings_saved');
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }

    public static function erase(): void
    {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!password_verify($password, Auth::user()['password_hash']) || input('word', 10) !== 'ERASE') {
            audit('erase_refused');
            flash('error', 'Nothing was erased. Enter your password and type ERASE in capital letters.');
            redirect('/admin/settings');
        }
        Db::transaction(static function (): void {
            // Assessments, answers and reviews are removed with the personnel.
            Db::run('DELETE FROM personnel');
            Db::run('DELETE FROM sub_modules');
            Db::run('DELETE FROM modules');
            audit('all_data_erased');
        });
        flash('success', 'All modules, personnel and assessments have been erased. Remember to delete any database backups in cPanel as well.');
        redirect('/admin/settings');
    }

    public static function activity(): void
    {
        View::show('admin/activity', [
            'title' => 'Activity log',
            'nav'   => 'activity',
            'rows'  => Db::all('SELECT l.*, u.name AS user_name FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 300'),
        ]);
    }
}

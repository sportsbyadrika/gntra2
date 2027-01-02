<?php
declare(strict_types=1);

namespace App;

use App\Controllers\Account;
use App\Controllers\Admin;
use App\Controllers\Employees;
use App\Controllers\Exams;
use App\Controllers\Lead;
use App\Controllers\Official;
use App\Controllers\Reports;

final class Kernel
{
    /** access: guest (signed out), any (signed in), lead, official, admin, open (everyone) */
    private const ROUTES = [
        ['GET',  '/',                                   [Account::class, 'home'],          'open'],
        ['GET',  '/login',                              [Account::class, 'loginForm'],     'guest'],
        ['POST', '/login',                              [Account::class, 'login'],         'guest'],
        ['GET',  '/setup',                              [Account::class, 'setupForm'],     'guest'],
        ['POST', '/setup',                              [Account::class, 'setup'],         'guest'],
        ['POST', '/logout',                             [Account::class, 'logout'],        'any'],
        ['GET',  '/password',                           [Account::class, 'passwordForm'],  'any'],
        ['POST', '/password',                           [Account::class, 'password'],      'any'],
        ['POST', '/session/keep-alive',                 [Account::class, 'keepAlive'],     'any'],
        ['GET',  '/session/token',                      [Account::class, 'token'],         'any'],

        ['GET',  '/dashboard',                          [Lead::class, 'dashboard'],        'lead'],
        ['GET',  '/modules',                            [Lead::class, 'modules'],          'lead'],
        ['POST', '/modules',                            [Lead::class, 'addModule'],        'lead'],
        ['POST', '/modules/{id}',                       [Lead::class, 'renameModule'],     'lead'],
        ['POST', '/modules/{id}/delete',                [Lead::class, 'deleteModule'],     'lead'],
        ['POST', '/modules/{id}/sub-modules',           [Lead::class, 'addSubModule'],     'lead'],
        ['POST', '/sub-modules/{id}',                   [Lead::class, 'updateSubModule'],  'lead'],
        ['POST', '/sub-modules/{id}/delete',            [Lead::class, 'deleteSubModule'],  'lead'],
        ['GET',  '/personnel/new',                      [Lead::class, 'newPerson'],        'lead'],
        ['POST', '/personnel',                          [Lead::class, 'addPerson'],        'lead'],
        ['GET',  '/personnel/{id}/edit',                [Lead::class, 'editPerson'],       'lead'],
        ['POST', '/personnel/{id}',                     [Lead::class, 'updatePerson'],     'lead'],
        ['POST', '/personnel/{id}/delete',              [Lead::class, 'deletePerson'],     'lead'],
        ['GET',  '/personnel/{id}/assessment',          [Lead::class, 'assessment'],       'lead'],
        ['POST', '/personnel/{id}/assessment/answer',   [Lead::class, 'saveAnswer'],       'lead'],
        ['POST', '/personnel/{id}/assessment/remark',   [Lead::class, 'saveRemark'],       'lead'],
        ['POST', '/personnel/{id}/submit',              [Lead::class, 'submit'],           'lead'],
        ['GET',  '/personnel/{id}/report',              [Lead::class, 'report'],           'lead'],
        ['POST', '/submit-completed',                   [Lead::class, 'submitCompleted'],  'lead'],

        ['GET',  '/exams',                              [Official::class, 'exams'],        'official'],
        ['GET',  '/exams/{id}',                         [Official::class, 'sheet'],        'official'],
        ['POST', '/exams/{id}',                         [Official::class, 'save'],         'official'],

        ['GET',  '/admin',                              [Admin::class, 'dashboard'],       'admin'],
        ['GET',  '/admin/users',                        [Admin::class, 'users'],           'admin'],
        ['GET',  '/admin/users/new',                    [Admin::class, 'newUser'],         'admin'],
        ['POST', '/admin/users',                        [Admin::class, 'addUser'],         'admin'],
        ['GET',  '/admin/users/import',                 [Admin::class, 'importForm'],      'admin'],
        ['POST', '/admin/users/import',                 [Admin::class, 'importUsers'],     'admin'],
        ['GET',  '/admin/users/import/sample',          [Admin::class, 'importSample'],    'admin'],
        ['GET',  '/admin/users/{id}/edit',              [Admin::class, 'editUser'],        'admin'],
        ['POST', '/admin/users/{id}',                   [Admin::class, 'updateUser'],      'admin'],
        ['POST', '/admin/users/{id}/reset-password',    [Admin::class, 'resetPassword'],   'admin'],
        ['GET',  '/admin/officials',                    [Admin::class, 'officials'],       'admin'],
        ['GET',  '/admin/officials/new',                [Admin::class, 'newOfficial'],     'admin'],
        ['POST', '/admin/officials',                    [Admin::class, 'addOfficial'],     'admin'],
        ['GET',  '/admin/employees',                    [Employees::class, 'index'],       'admin'],
        ['GET',  '/admin/employees/import',             [Employees::class, 'importForm'],  'admin'],
        ['POST', '/admin/employees/import',             [Employees::class, 'import'],      'admin'],
        ['GET',  '/admin/employees/import/sample',      [Employees::class, 'sample'],      'admin'],
        ['GET',  '/admin/employees/{id}/edit',          [Employees::class, 'edit'],        'admin'],
        ['POST', '/admin/employees/{id}/edit',          [Employees::class, 'update'],      'admin'],
        ['POST', '/admin/employees/{id}/delete',        [Employees::class, 'delete'],      'admin'],
        ['GET',  '/admin/exams',                        [Exams::class, 'index'],           'admin'],
        ['GET',  '/admin/exams/new',                    [Exams::class, 'create'],          'admin'],
        ['POST', '/admin/exams',                        [Exams::class, 'add'],             'admin'],
        ['GET',  '/admin/exams/{id}',                   [Exams::class, 'results'],         'admin'],
        ['GET',  '/admin/exams/{id}/export',            [Exams::class, 'export'],          'admin'],
        ['GET',  '/admin/exams/{id}/scores',            [Official::class, 'adminSheet'],   'admin'],
        ['POST', '/admin/exams/{id}/scores',            [Official::class, 'adminSave'],    'admin'],
        ['GET',  '/admin/exams/{id}/edit',              [Exams::class, 'edit'],            'admin'],
        ['POST', '/admin/exams/{id}',                   [Exams::class, 'update'],          'admin'],
        ['POST', '/admin/exams/{id}/delete',            [Exams::class, 'delete'],          'admin'],
        ['GET',  '/admin/personnel',                    [Admin::class, 'personnel'],       'admin'],
        ['GET',  '/admin/personnel/export',             [Admin::class, 'exportList'],      'admin'],
        ['GET',  '/admin/personnel/{id}',               [Admin::class, 'assessment'],      'admin'],
        ['GET',  '/admin/personnel/{id}/report',        [Admin::class, 'report'],          'admin'],
        ['POST', '/admin/personnel/{id}/review',        [Admin::class, 'review'],          'admin'],
        ['GET',  '/admin/personnel/{id}/edit',          [Admin::class, 'editEntry'],       'admin'],
        ['POST', '/admin/personnel/{id}/edit',          [Admin::class, 'updateEntry'],     'admin'],
        ['POST', '/admin/personnel/{id}/delete',        [Admin::class, 'deleteEntry'],     'admin'],
        ['POST', '/admin/personnel/{id}/reopen',        [Admin::class, 'reopen'],          'admin'],
        ['GET',  '/admin/reports',                      [Reports::class, 'index'],         'admin'],
        ['GET',  '/admin/reports/performance',          [Reports::class, 'performance'],   'admin'],
        ['GET',  '/admin/reports/performance/export',   [Reports::class, 'performanceExport'], 'admin'],
        ['GET',  '/admin/settings',                     [Admin::class, 'settings'],        'admin'],
        ['POST', '/admin/settings',                     [Admin::class, 'saveSettings'],    'admin'],
        ['GET',  '/admin/export-all',                   [Admin::class, 'exportAll'],       'admin'],
        ['POST', '/admin/erase',                        [Admin::class, 'erase'],           'admin'],
        ['GET',  '/admin/activity',                     [Admin::class, 'activity'],        'admin'],
    ];

    public static function run(): void
    {
        try {
            self::headers();
            if (config('force_https', true) && !is_https()) {
                $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
                header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
                return;
            }
            Auth::start();
            if (Auth::isAdmin()) {
                Upgrade::run();
            }
            self::dispatch();
        } catch (HttpError $x) {
            self::fail($x->status, $x->getMessage());
        } catch (\Throwable $t) {
            error_log((string) $t);
            $detail = 'Something went wrong on the server. Please try again. If it continues, inform the administrator.';
            try {
                $detail = config('debug', false) ? (string) $t : $detail;
            } catch (\Throwable) {
                $detail = 'The site is not set up yet: config/config.php is missing or has a mistake in it.';
            }
            if ($t instanceof \PDOException) {
                $detail = self::databaseHint($t) ?? $detail;
            }
            self::fail(500, $detail);
        }
    }

    /** Names a setup problem without showing any database name, user or password. */
    private static function databaseHint(\PDOException $x): ?string
    {
        $code = (int) ($x->errorInfo[1] ?? $x->getCode());
        return match (true) {
            str_contains($x->getMessage(), 'could not find driver') => 'Database problem: the pdo_mysql extension is not switched on for this PHP version.',
            in_array($code, [1045, 1698], true) => 'Database problem (1045): the user name or password in config/config.php is not correct.',
            $code === 1044 => 'Database problem (1044): the user has not been given access to the database, or the database name is not correct.',
            $code === 1049 => 'Database problem (1049): the database name in config/config.php is not correct.',
            in_array($code, [2002, 2005], true) => 'Database problem (2002): the database server cannot be reached. The host in config/config.php is normally localhost.',
            $code === 1265 && str_contains($x->getMessage(), "'role'") => 'Database problem (1265): the database is from an earlier version. Import database/install.sql in phpMyAdmin. Existing data is kept.',
            in_array($code, [1146, 1054], true) => 'Database problem (1146): some tables are missing. Import database/install.sql in phpMyAdmin. Existing data is kept.',
            default => null,
        };
    }

    private static function headers(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        header('Content-Type: text/html; charset=utf-8');
        if (is_https()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }

    private static function dispatch(): void
    {
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $path = '/' . trim(substr($path, strlen(base_path())), '/');
        $method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
        $known = false;

        foreach (self::ROUTES as [$verb, $pattern, $handler, $access]) {
            $regex = '#^' . str_replace('{id}', '(\d{1,9})', $pattern) . '$#D';
            if (!preg_match($regex, $path, $m)) {
                continue;
            }
            $known = true;
            if ($verb !== $method) {
                continue;
            }
            self::guard($access, $path);
            if ($method === 'POST') {
                Auth::checkCsrf();
            }
            [$class, $action] = $handler;
            $class::$action(...array_map('intval', array_slice($m, 1)));
            return;
        }
        throw new HttpError($known ? 405 : 404, $known ? 'This action is not available here.' : '');
    }

    private static function guard(string $access, string $path): void
    {
        $user = Auth::user();
        if ($access === 'open') {
            return;
        }
        if ($access === 'guest') {
            if ($user) {
                redirect('/');
            }
            return;
        }
        if (!$user) {
            if (self::wantsJson()) {
                throw new HttpError(401, 'You are signed out. Sign in again in another tab, then press Retry.');
            }
            redirect('/login');
        }
        if ($user['must_change_password'] && !in_array($path, ['/password', '/logout'], true)) {
            redirect('/password');
        }
        if ($access !== 'any' && $access !== $user['role']) {
            throw new HttpError(404);
        }
    }

    private static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    private static function fail(int $status, string $message): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $titles = [401 => 'Signed out', 404 => 'Page not found', 405 => 'Not available', 409 => 'Already submitted', 403 => 'Page expired', 422 => 'Please check the details', 500 => 'Something went wrong'];
        $title = $titles[$status] ?? 'Request not accepted';
        $message = $message !== '' ? $message : 'The page does not exist, or you do not have access to it.';
        if (self::wantsJson()) {
            json_out(['ok' => false, 'message' => $message], $status);
        }
        http_response_code($status);
        try {
            View::show('error', ['title' => $title, 'message' => $message], 'plain');
        } catch (\Throwable) {
            echo '<!doctype html><meta charset="utf-8"><title>' . e($title) . '</title><h1>' . e($title) . '</h1><p>' . e($message) . '</p>';
        }
    }
}

<?php
declare(strict_types=1);

namespace App;

final class Auth
{
    private const WINDOW_MINUTES = 15;
    private const MAX_PER_EMAIL = 8;
    private const MAX_PER_IP = 30;

    private static ?array $user = null;

    public static function start(): void
    {
        session_name('evaluation_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => base_path() . '/',
            'secure'   => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) (self::idleSeconds() + 300));
        session_start();

        if (isset($_SESSION['uid'])) {
            if (time() - ($_SESSION['seen'] ?? 0) > self::idleSeconds()) {
                self::forget();
                flash('info', 'You were signed out because there was no activity. Saved entries are safe. Please sign in again.');
                return;
            }
            $user = Db::row('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['uid']]);
            if (!$user || (int) $user['session_version'] !== ($_SESSION['ver'] ?? 0)) {
                self::forget();
                return;
            }
            $_SESSION['seen'] = time();
            self::$user = $user;
        }
    }

    public static function idleSeconds(): int
    {
        return max(5, (int) config('idle_minutes', 30)) * 60;
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user ? (int) self::$user['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::$user['role'] ?? '') === 'admin';
    }

    /** The first page after signing in. */
    public static function homePath(): string
    {
        return match (self::$user['role'] ?? '') {
            'admin'    => '/admin',
            'official' => '/exams',
            'lead'     => '/dashboard',
            default    => '/login',
        };
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function checkCsrf(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(self::csrf(), $sent)) {
            throw new HttpError(403, 'This page was open for too long. Please reload it and try again.');
        }
    }

    /** Returns an error message, or null when signed in. */
    public static function attempt(string $email, string $password): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
        Db::run('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        $byEmail = (int) Db::value('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > ?', [$email, $since]);
        $byIp = (int) Db::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?', [$ip, $since]);
        if ($byEmail >= self::MAX_PER_EMAIL || $byIp >= self::MAX_PER_IP) {
            return 'Too many failed attempts. Please wait ' . self::WINDOW_MINUTES . ' minutes and try again.';
        }

        $user = Db::row('SELECT * FROM users WHERE email = ?', [$email]);
        // Always verify something, so that timing does not reveal which emails exist.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $ok = password_verify($password, $hash);
        if (!$ok || !$user || !$user['is_active']) {
            Db::run('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?,?,?)', [mb_substr($email, 0, 190), $ip, date('Y-m-d H:i:s')]);
            audit('login_failed', 'Email: ' . $email, $user ? (int) $user['id'] : null);
            return 'The email or password is not correct.';
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        Db::run('DELETE FROM login_attempts WHERE email = ?', [$email]);
        self::signIn($user);
        audit('login');
        return null;
    }

    public static function signIn(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int) $user['id'], 'ver' => (int) $user['session_version'], 'seen' => time()];
        Db::run('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $user['id']]);
        self::$user = $user;
    }

    /** Changes the password and signs out every other session of this user. */
    public static function setPassword(int $userId, string $password, bool $temporary): void
    {
        Db::run(
            'UPDATE users SET password_hash = ?, must_change_password = ?, session_version = session_version + 1 WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), (int) $temporary, $userId]
        );
    }

    public static function passwordProblem(string $password, string $email): ?string
    {
        return match (true) {
            mb_strlen($password) < 10 => 'The password must have at least 10 characters.',
            strlen($password) > 72 => 'The password is too long. Use at most 72 characters.',
            mb_strtolower($password) === mb_strtolower($email) => 'The password must not be the same as the email.',
            !preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password) => 'Use at least one letter and one number.',
            default => null,
        };
    }

    public static function temporaryPassword(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $p = '';
            for ($i = 0; $i < 12; $i++) {
                $p .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::passwordProblem($p, '') !== null);
        return $p;
    }

    public static function forget(): void
    {
        self::$user = null;
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

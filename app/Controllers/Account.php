<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Db;
use App\HttpError;
use App\View;

final class Account
{
    public static function home(): void
    {
        redirect(!Auth::user() ? '/login' : (Auth::isAdmin() ? '/admin' : '/dashboard'));
    }

    public static function loginForm(string $error = '', string $email = ''): void
    {
        View::show('login', ['title' => 'Sign in', 'error' => $error, 'email' => $email, 'wide' => true], 'plain');
    }

    public static function login(): void
    {
        $email = mb_strtolower(input('email', 190));
        $error = Auth::attempt($email, is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        if ($error !== null) {
            http_response_code(422);
            self::loginForm($error, $email);
            return;
        }
        redirect('/');
    }

    public static function logout(): void
    {
        audit('logout');
        Auth::forget();
        flash('success', 'You are signed out.');
        redirect('/login');
    }

    public static function passwordForm(string $error = ''): void
    {
        $first = (bool) Auth::user()['must_change_password'];
        View::show('password', ['title' => $first ? 'Set your own password' : 'Change password', 'error' => $error, 'first' => $first], $first ? 'plain' : 'layout');
    }

    public static function password(): void
    {
        $user = Auth::user();
        $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $error = match (true) {
            !password_verify($current, $user['password_hash']) => 'The current password is not correct.',
            $new !== ($_POST['confirm'] ?? '') => 'The two new passwords do not match.',
            $new === $current => 'Choose a password different from the current one.',
            default => Auth::passwordProblem($new, $user['email']),
        };
        if ($error !== null) {
            http_response_code(422);
            self::passwordForm($error);
            return;
        }
        Auth::setPassword((int) $user['id'], $new, false);
        Auth::signIn(Db::row('SELECT * FROM users WHERE id = ?', [$user['id']]));
        audit('password_changed');
        flash('success', 'Your password has been changed.');
        redirect('/');
    }

    public static function keepAlive(): void
    {
        json_out(['ok' => true]);
    }

    public static function token(): void
    {
        json_out(['ok' => true, 'token' => Auth::csrf()]);
    }

    /** The setup page works only while there is no admin and a key is set in config.php. */
    private static function assertSetupAllowed(): void
    {
        if (strlen((string) config('setup_key', '')) < 20 || Db::value("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0) {
            throw new HttpError(404);
        }
    }

    public static function setupForm(string $error = '', array $old = []): void
    {
        self::assertSetupAllowed();
        View::show('setup', ['title' => 'Create the first admin', 'error' => $error, 'old' => $old], 'plain');
    }

    public static function setup(): void
    {
        self::assertSetupAllowed();
        $name = input('name', 120);
        $email = mb_strtolower(input('email', 190));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = match (true) {
            !hash_equals((string) config('setup_key'), input('setup_key', 200)) => 'The setup key is not correct.',
            $name === '' => 'Enter your name.',
            !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Enter a valid email.',
            $password !== ($_POST['confirm'] ?? '') => 'The two passwords do not match.',
            default => Auth::passwordProblem($password, $email),
        };
        if ($error !== null) {
            sleep(1); // slows down guessing of the key
            http_response_code(422);
            self::setupForm($error, ['name' => $name, 'email' => $email]);
            return;
        }
        Db::run("INSERT INTO users (role, name, email, password_hash, must_change_password) VALUES ('admin',?,?,?,0)", [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        audit('admin_created', '', Db::lastId());
        flash('success', 'The admin account is ready. Please sign in. Also empty setup_key in config.php.');
        redirect('/login');
    }
}

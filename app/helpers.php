<?php
declare(strict_types=1);

use App\Db;
use App\HttpError;

function config(string $key, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $file = ROOT . '/config/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('config/config.php is missing. Copy config/config.example.php and fill it in.');
        }
        $config = require $file;
    }
    return $config[$key] ?? $default;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Folder the application runs in, e.g. '' or '/evaluation'. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim((string) config('base_path', ''), '/');
        if ($base === '') {
            $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            // The root .htaccess forwards to public/, which must not show in links.
            if (str_ends_with($base, '/public') && $uri !== $base && !str_starts_with($uri, $base . '/')) {
                $base = substr($base, 0, -7);
            }
        }
    }
    return $base;
}

function url(string $path = '/', array $query = []): string
{
    $query = array_filter($query, static fn ($v) => $v !== '' && $v !== null);
    return base_path() . $path . ($query ? '?' . http_build_query($query) : '');
}

function asset(string $path): string
{
    $file = ROOT . '/public/assets/' . $path;
    return base_path() . '/assets/' . $path . '?v=' . (is_file($file) ? filemtime($file) : 0);
}

function redirect(string $path, array $query = []): never
{
    header('Location: ' . url($path, $query), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function is_https(): bool
{
    return (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/** Trimmed text from the request, cut-off checked with an error rather than silently. */
function input(string $key, int $max = 250): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new HttpError(400, 'Some of the details sent were not valid text.');
    }
    $value = trim(str_replace(["\r\n", "\0"], ["\n", ''], $value));
    if (mb_strlen($value) > $max) {
        throw new HttpError(422, "One of the entries is too long. The limit is $max characters.");
    }
    return $value;
}

function query(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(mb_substr($v, 0, 150)) : '';
}

function valid_date(string $value): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

function setting(string $name): string
{
    static $all = null;
    $all ??= Db::pairs('SELECT name, value FROM settings');
    return $all[$name] ?? '';
}

function fmt_date(?string $value): string
{
    return $value ? date('d/m/Y', strtotime($value)) : '';
}

function fmt_time(?string $value): string
{
    return $value ? date('d/m/Y, h:i A', strtotime($value)) : '';
}

function fmt_score(mixed $value): string
{
    return $value === null || $value === '' ? '' : number_format((float) $value, 1);
}

/** Exam marks without needless zeros: 10.00 is 10, 7.50 is 7.5. */
function fmt_marks(mixed $value): string
{
    return $value === null || $value === '' ? '' : (string) round((float) $value, 2);
}

function audit(string $action, string $detail = '', ?int $userId = null): void
{
    Db::run('INSERT INTO audit_logs (user_id, action, detail, ip) VALUES (?,?,?,?)', [
        $userId ?? App\Auth::id(), $action, mb_substr($detail, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '',
    ]);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Auth::csrf()) . '">';
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function category_label(string $c): string
{
    return $c === 'empanelled' ? 'Empanelled' : 'On-role (IKM Employees)';
}

function status_badge(string $status): string
{
    $map = [
        'pending'   => 'bg-amber-50 text-amber-700',
        'ongoing'   => 'bg-violet-50 text-violet-700',
        'submitted' => 'bg-emerald-50 text-emerald-700',
    ];
    return '<span class="badge ' . $map[$status] . '">' . ucfirst($status) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/[\s.]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
}

function icon(string $name, string $class = 'h-4 w-4'): string
{
    static $paths = [
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
        'home'     => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'layers'   => '<path d="M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5"/>',
        'user-add' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M19 8v6M16 11h6"/>',
        'users'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 8M18 15c3 .6 4 3 4 6"/>',
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3.500 6h.01M3.500 12h.01M3.500 18h.01"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.900 4.900l2.100 2.100M17 17l2.100 2.100M2 12h3M19 12h3M4.900 19.100L7 17M17 7l2.100-2.100"/>',
        'eye'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'lock'     => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.500-4.500"/>',
        'alert'    => '<path d="M12 3l10 18H2zM12 10v5M12 18h.01"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'check'    => '<path d="M5 13l4 4L19 7"/>',
        'download' => '<path d="M12 3v12M7 11l5 5 5-5M4 21h16"/>',
        'print'    => '<path d="M7 8V3h10v5M7 17H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-3M7 14h10v7H7z"/>',
        'upload'   => '<path d="M12 16V4M7 9l5-5 5 5M4 21h16"/>',
        'down'     => '<path d="M6 9l6 6 6-6"/>',
        'left'     => '<path d="M15 6l-6 6 6 6"/>',
        'right'    => '<path d="M9 6l6 6-6 6"/>',
        'id-card'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.500" cy="11" r="2"/><path d="M5.500 16c0-2 1.300-2.500 3-2.500s3 .5 3 2.500M14.500 10H18M14.500 14H18"/>',
        'exam'     => '<path d="M9 4H6a1 1 0 0 0-1 1v15a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1h-3M9 3h6v4H9zM8.500 14l2.500 2.500 4.500-4.500"/>',
        'report'   => '<path d="M4 4v16h16M8 16v-4M12 16V8M16 16v-6"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'logout'   => '<path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5M16 8l4 4-4 4M20 12H9"/>',
    ];
    return '<svg class="' . e($class) . ' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

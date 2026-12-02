<?php
declare(strict_types=1);

const MONTHS_GEN = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
const MONTHS_SHORT = ['', 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
const WEEKDAYS = ['воскресенье', 'понедельник', 'вторник', 'среда', 'четверг', 'пятница', 'суббота'];

/** Экранирование вывода (защита от XSS). */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function is_api_request(): bool
{
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') === 0;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/** Безопасный адрес возврата: только локальные пути. */
function safe_next($next, string $fallback = '/'): string
{
    if (is_string($next) && $next !== '' && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, '\\')) {
        return $next;
    }
    return $fallback;
}

// ---------- flash-сообщения ----------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}
/** Для обычных форм: при неверном токене — понятное сообщение и возврат назад. */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        render_error_page(419, 'Сессия устарела', 'Форма была открыта слишком давно или отправлена с другого сайта. Вернитесь назад, обновите страницу и повторите действие.');
        exit;
    }
}

// ---------- ввод ----------
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function int_param($v, int $default = 0): int
{
    return filter_var($v, FILTER_VALIDATE_INT) !== false ? (int)$v : $default;
}
function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}
function keep_old(array $data): void
{
    unset($data['password'], $data['password2'], $data['current_password'], $data['new_password'], $data['_csrf']);
    $_SESSION['old'] = $data;
}
function clear_old(): void
{
    unset($_SESSION['old']);
}

// ---------- валидация ----------
function valid_email(string $v): bool
{
    return strlen($v) <= 190 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
}
/** Возвращает телефон в формате +7XXXXXXXXXX либо null. */
function normalize_phone(string $v): ?string
{
    $d = preg_replace('/\D+/', '', $v);
    if (strlen($d) === 11 && ($d[0] === '7' || $d[0] === '8')) {
        return '+7' . substr($d, 1);
    }
    if (strlen($d) === 10) {
        return '+7' . $d;
    }
    return null;
}
function password_errors(string $p): array
{
    $err = [];
    if (mb_strlen($p) < 8) { $err[] = 'Пароль должен быть не короче 8 символов.'; }
    if (mb_strlen($p) > 72) { $err[] = 'Пароль должен быть не длиннее 72 символов.'; }
    if (!preg_match('/\p{L}/u', $p) || !preg_match('/\d/', $p)) { $err[] = 'Пароль должен содержать хотя бы одну букву и одну цифру.'; }
    return $err;
}
function valid_name(string $v): bool
{
    $len = mb_strlen($v);
    return $len >= 2 && $len <= 100 && preg_match('/^[\p{L}\s\'.-]+$/u', $v) === 1;
}

// ---------- форматирование ----------
function money($n): string
{
    return number_format((float)$n, 0, ',', ' ') . ' ₸';
}
function dt($ts): ?DateTimeImmutable
{
    return $ts ? new DateTimeImmutable((string)$ts) : null;
}
function fmt_date($ts): string
{
    $d = dt($ts);
    return $d ? (int)$d->format('j') . ' ' . MONTHS_GEN[(int)$d->format('n')] . ' ' . $d->format('Y') : '';
}
function fmt_day_month($ts): string
{
    $d = dt($ts);
    return $d ? (int)$d->format('j') . ' ' . MONTHS_GEN[(int)$d->format('n')] : '';
}
function fmt_datetime($ts): string
{
    $d = dt($ts);
    return $d ? fmt_day_month($ts) . ', ' . WEEKDAYS[(int)$d->format('w')] . ' · ' . $d->format('H:i') : '';
}
function fmt_stamp($ts): string
{
    $d = dt($ts);
    return $d ? $d->format('d.m.Y H:i') : '';
}
function age_label(int $age): string
{
    return $age > 0 ? $age . '+' : '0+';
}
function plural(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) { return $many; }
    if ($n1 > 1 && $n1 < 5) { return $few; }
    if ($n1 === 1) { return $one; }
    return $many;
}

function image_url(?string $path, string $category = ''): string
{
    if ($path && preg_match('#^(assets/img/events|uploads)/[A-Za-z0-9._-]+$#', $path)
        && is_file(ROOT . '/public/' . $path)) {
        return '/' . $path;
    }
    $cat = preg_match('/^[a-z]+$/', $category) ? $category : 'entertainment';
    return '/assets/img/events/default-' . $cat . '.svg';
}

/** Ссылка на текущую страницу с изменёнными параметрами запроса (для пагинации и сортировки). */
function url_with(array $changes): string
{
    $params = array_merge($_GET, $changes);
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') { unset($params[$k]); }
    }
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return $path . ($params ? '?' . http_build_query($params) : '');
}

// ---------- JSON ----------
function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}
function json_fail(string $message, int $code = 400, array $extra = []): never
{
    json_out(array_merge(['ok' => false, 'error' => $message], $extra), $code);
}

// ---------- иконки (встроенный SVG вместо эмодзи) ----------
function icon(string $name, string $class = ''): string
{
    static $paths = [
        'heart'      => 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z',
        'star'       => 'M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z',
        'search'     => 'M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z',
        'user'       => 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z',
        'eye'        => 'M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z',
        'menu'       => 'M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z',
        'arrow-left' => 'M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z',
    ];
    $d = $paths[$name] ?? '';
    return '<svg class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
}

<?php
declare(strict_types=1);

const SESSION_IDLE_SECONDS = 1800;      // 30 минут бездействия
const LOGIN_MAX_ATTEMPTS   = 5;
const LOGIN_LOCK_SECONDS   = 300;

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (PHP_SAPI === 'cli') {            // тесты и скрипты миграции: сессия — обычный массив
        $_SESSION = $_SESSION ?? [];
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('eventtix_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['last_seen']) && $now - (int)$_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        $expired = !empty($_SESSION['uid']);
        $_SESSION = [];
        session_regenerate_id(true);
        if ($expired) {
            flash('info', 'Сессия завершена из-за бездействия. Войдите снова.');
        }
    }
    $_SESSION['last_seen'] = $now;
}

/** Текущий пользователь из БД (роль и активность проверяются при каждом запросе). */
function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $uid = (int)($_SESSION['uid'] ?? 0);
    if ($uid <= 0) {
        return $cache = null;
    }
    $u = q_one('SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at, r.name AS role
                FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id', ['id' => $uid]);
    if (!$u || !$u['is_active']) {
        logout_user();
        return $cache = null;
    }
    return $cache = $u;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        session_boot();
        flash('info', 'Войдите, чтобы продолжить.');
        redirect('/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        render_error_page(403, 'Доступ запрещён', 'У вас нет прав для просмотра этой страницы. Она доступна только администраторам.');
        exit;
    }
    return $u;
}

function api_require_login(): array
{
    $u = current_user();
    if (!$u) {
        json_fail('Требуется вход в аккаунт.', 401);
    }
    return $u;
}
function api_require_admin(): array
{
    $u = api_require_login();
    if ($u['role'] !== 'admin') {
        json_fail('Недостаточно прав.', 403);
    }
    return $u;
}
function api_require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        json_fail('Метод не поддерживается.', 405);
    }
    if (!csrf_valid()) {
        json_fail('Недействительный токен безопасности. Обновите страницу.', 419);
    }
}

/** Возвращает [ok, сообщение об ошибке]. */
function attempt_login(string $email, string $password): array
{
    $now = time();
    if (($_SESSION['login_locked_until'] ?? 0) > $now) {
        $left = (int)ceil(($_SESSION['login_locked_until'] - $now) / 60);
        return [false, "Слишком много неудачных попыток. Повторите через $left мин."];
    }

    $u = q_one('SELECT id, password_hash, is_active FROM users WHERE lower(email) = lower(:e)', ['e' => $email]);
    // одинаковое время ответа и одинаковое сообщение, чтобы нельзя было перебирать email-ы
    $hash = $u['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuJ8pQ0E2o3b3H1rJ0Q8b7n8m3pZr6K1G';
    $ok = password_verify($password, $hash) && $u && $u['is_active'];

    if (!$ok) {
        $_SESSION['login_fails'] = (int)($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= LOGIN_MAX_ATTEMPTS) {
            $_SESSION['login_locked_until'] = $now + LOGIN_LOCK_SECONDS;
            $_SESSION['login_fails'] = 0;
        }
        return [false, 'Неверный email или пароль.'];
    }

    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => $u['id']]);
    }
    session_regenerate_id(true);               // защита от фиксации сессии
    $_SESSION['uid'] = (int)$u['id'];
    unset($_SESSION['login_fails'], $_SESSION['login_locked_until']);
    return [true, ''];
}

/** Регистрирует пользователя; возвращает [id|null, ошибки[]]. */
function register_user(string $name, string $email, string $phone, string $password): array
{
    $errors = [];
    if (!valid_name($name)) { $errors['full_name'] = 'Введите имя (2–100 букв).'; }
    if (!valid_email($email)) { $errors['email'] = 'Введите корректный email.'; }
    $p = normalize_phone($phone);
    if ($phone !== '' && $p === null) { $errors['phone'] = 'Телефон в формате +7 700 123 45 67.'; }
    $pe = password_errors($password);
    if ($pe) { $errors['password'] = implode(' ', $pe); }
    if ($errors) {
        return [null, $errors];
    }
    if (q_val('SELECT 1 FROM users WHERE lower(email) = lower(:e)', ['e' => $email])) {
        return [null, ['email' => 'Пользователь с таким email уже зарегистрирован.']];
    }
    try {
        $id = q_val("INSERT INTO users (role_id, full_name, email, password_hash, phone)
                     VALUES ((SELECT id FROM roles WHERE name = 'user'), :n, :e, :h, :p) RETURNING id",
            ['n' => $name, 'e' => $email, 'h' => password_hash($password, PASSWORD_DEFAULT), 'p' => $p]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23505') {      // гонка: email занят между проверкой и вставкой
            return [null, ['email' => 'Пользователь с таким email уже зарегистрирован.']];
        }
        throw $ex;
    }
    return [(int)$id, []];
}

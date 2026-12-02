<?php
declare(strict_types=1);

/**
 * Подключение к PostgreSQL через PDO.
 * Поддерживает DATABASE_URL (Neon, Render, Supabase: postgres://user:pass@host:5432/db?sslmode=require)
 * или отдельные переменные DB_HOST / DB_PORT / DB_NAME / DB_USER / DB_PASSWORD.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $url = env('DATABASE_URL');
    if ($url) {
        $p = parse_url($url);
        if ($p === false || empty($p['host'])) {
            throw new RuntimeException('Некорректный DATABASE_URL');
        }
        parse_str($p['query'] ?? '', $q);
        $host = $p['host'];
        $port = (string)($p['port'] ?? 5432);
        $name = ltrim($p['path'] ?? '', '/');
        $user = urldecode($p['user'] ?? '');
        $pass = urldecode($p['pass'] ?? '');
        $ssl  = $q['sslmode'] ?? 'prefer';
    } else {
        $host = env('DB_HOST', 'localhost');
        $port = env('DB_PORT', '5432');
        $name = env('DB_NAME', 'eventtix');
        $user = env('DB_USER', 'eventtix');
        $pass = env('DB_PASSWORD', 'eventtix');
        $ssl  = env('DB_SSLMODE', 'prefer');
    }

    $dsn = "pgsql:host=$host;port=$port;dbname=$name;sslmode=$ssl";
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // настоящие подготовленные запросы
        ]);
    } catch (PDOException $e) {
        error_log('[eventtix] DB connect failed: ' . $e->getMessage());
        throw new RuntimeException('База данных недоступна');
    }
    $pdo->exec("SET TIME ZONE 'Asia/Almaty'");
    return $pdo;
}

/** Выполняет запрос с параметрами и возвращает statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $type = is_int($v) ? PDO::PARAM_INT : (is_bool($v) ? PDO::PARAM_BOOL : (is_null($v) ? PDO::PARAM_NULL : PDO::PARAM_STR));
        $st->bindValue(is_int($k) ? $k + 1 : $k, $v, $type);
    }
    $st->execute();
    return $st;
}
function q_all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function q_one(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r === false ? null : $r; }
function q_val(string $sql, array $params = [])        { $r = q($sql, $params)->fetchColumn(); return $r === false ? null : $r; }

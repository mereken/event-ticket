<?php
declare(strict_types=1);
/**
 * HTTP-проверки доступа и безопасности на запущенном сайте:
 *     php tests/smoke_http.php http://localhost:8080
 */
$base = rtrim($argv[1] ?? 'http://localhost:8080', '/');
$pass = 0; $fail = 0;

function req(string $method, string $url, array $headers = [], ?string $body = null): array
{
    $ctx = stream_context_create(['http' => [
        'method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 15,
        'header' => implode("\r\n", $headers), 'content' => $body ?? '',
    ]]);
    $content = @file_get_contents($url, false, $ctx);
    $status = 0; $hdrs = [];
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $status = (int)$m[1]; }
        elseif (strpos($h, ':') !== false) { [$k, $v] = explode(':', $h, 2); $hdrs[strtolower(trim($k))] = trim($v); }
    }
    return ['status' => $status, 'headers' => $hdrs, 'body' => (string)$content];
}
function check(string $name, bool $cond): void
{
    global $pass, $fail;
    echo ($cond ? '  ✔ ' : '  ✘ ') . $name . "\n";
    $cond ? $pass++ : $fail++;
}

echo "Проверка $base\n";
$r = req('GET', "$base/");
check('S01 Главная отвечает 200', $r['status'] === 200);
check('S02 Заголовки безопасности (CSP, X-Frame-Options)', isset($r['headers']['content-security-policy'], $r['headers']['x-frame-options']));
check('S03 Афиша отвечает 200', req('GET', "$base/events.php")['status'] === 200);
check('S04 Несуществующее событие → 404', req('GET', "$base/event.php?id=99999999")['status'] === 404);
check('S05 Нечисловой id → 404, а не ошибка сервера', req('GET', "$base/event.php?id=abc")['status'] === 404);
check('S06 Админка без входа → редирект на вход', in_array(req('GET', "$base/admin/")['status'], [302, 303], true));
check('S07 Заказы без входа → редирект на вход', in_array(req('GET', "$base/my_bookings.php")['status'], [302, 303], true));
check('S08 Чужие/любые заказы без входа недоступны', in_array(req('GET', "$base/confirmation.php?id=1")['status'], [302, 303], true));
check('S09 JSON-статистика без входа → 401', req('GET', "$base/api/stats.php")['status'] === 401);
check('S10 Избранное без входа/CSRF → 401', req('POST', "$base/api/favorite.php", ['Content-Type: application/x-www-form-urlencoded'], 'event_id=1')['status'] === 401);
check('S11 GET на POST-эндпоинт → 405', req('GET', "$base/api/booking_cancel.php")['status'] === 405);
$xss = '<script>alert(1)</script>';
$r = req('GET', "$base/events.php?q=" . urlencode($xss));
check('S12 XSS в поиске экранируется', $r['status'] === 200 && strpos($r['body'], $xss) === false);
check('S13 SQL-инъекция в поиске не ломает страницу', req('GET', "$base/events.php?q=" . urlencode("' OR 1=1 --"))['status'] === 200);
$r = req('GET', "$base/api/events.php?q=" . urlencode("'; DROP TABLE events;--") . '&sort=' . urlencode('id;DROP'));
$j = json_decode($r['body'], true);
check('S14 JSON-эндпоинт устойчив к мусору и отдаёт валидный JSON', $r['status'] === 200 && is_array($j) && ($j['ok'] ?? false) === true);
check('S15 Папка с кодом (src/) из интернета недоступна', in_array(req('GET', "$base/../src/config.php")['status'], [400, 403, 404], true));
check('S16 Исполнение PHP в uploads запрещено', in_array(req('GET', "$base/uploads/shell.php")['status'], [403, 404], true));
check('S17 Выход только через POST (GET безвреден)', in_array(req('GET', "$base/logout.php")['status'], [302, 303], true));

echo "\nИтого: пройдено $pass, провалено $fail\n";
exit($fail > 0 ? 1 : 0);

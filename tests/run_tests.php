<?php
declare(strict_types=1);
/**
 * Автотесты бизнес-логики, БД и валидации. Запуск (нужна заполненная БД):
 *     php tests/run_tests.php --yes
 * Скрипт создаёт временные записи TEST_* и удаляет их в конце. Не запускайте на «боевой» базе с реальными данными.
 */
if (PHP_SAPI !== 'cli') { exit; }
if (!in_array('--yes', $argv, true)) { fwrite(STDERR, "Добавьте флаг --yes (тесты пишут во временные записи БД).\n"); exit(2); }

require_once __DIR__ . '/../src/bootstrap.php';

$pass = 0; $fail = 0;
function t(string $name, callable $fn): void
{
    global $pass, $fail;
    try { $fn(); echo "  ✔ $name\n"; $pass++; }
    catch (Throwable $e) { echo "  ✘ $name\n      → " . get_class($e) . ': ' . $e->getMessage() . "\n"; $fail++; }
}
function ok(bool $cond, string $msg = 'условие не выполнено'): void { if (!$cond) { throw new RuntimeException($msg); } }
function throws(callable $fn, string $class = BookingException::class, ?int $code = null): void
{
    try { $fn(); } catch (Throwable $e) {
        ok($e instanceof $class, 'ожидалось ' . $class . ', получено ' . get_class($e) . ': ' . $e->getMessage());
        if ($code !== null && $e instanceof BookingException) { ok($e->httpCode() === $code, "ожидался код $code, получен " . $e->httpCode()); }
        return;
    }
    throw new RuntimeException('исключение не было выброшено');
}
function cleanup(): void
{
    q("DELETE FROM users WHERE email LIKE 'test\\_%@example.test'");       // каскадом заказы, платежи, отзывы, избранное
    q("DELETE FROM events WHERE title LIKE 'TEST\\_%'");                   // каскадом ticket_types
}
function sold(int $typeId): int { return (int)q_val('SELECT sold FROM ticket_types WHERE id = :i', ['i' => $typeId]); }

cleanup();
$cat = (int)q_val("SELECT id FROM categories WHERE slug = 'standup'");          // категория без выбора мест
$catSeats = (int)q_val("SELECT id FROM categories WHERE slug = 'concert'");       // категория с выбором мест
$venue = (int)q_val('SELECT id FROM venues ORDER BY id LIMIT 1');
$role = (int)q_val("SELECT id FROM roles WHERE name = 'user'");
$mkUser = fn(string $n) => (int)q_val("INSERT INTO users (role_id, full_name, email, password_hash) VALUES (:r, 'Тест Тестов', :e, :h) RETURNING id",
    ['r' => $role, 'e' => "test_$n@example.test", 'h' => password_hash('Test12345', PASSWORD_DEFAULT)]);
$mkEvent = function (string $title, string $startsSql, int $stdQty = 5, int $vipQty = 2) use ($cat, $venue): array {
    $id = (int)q_val("INSERT INTO events (category_id, venue_id, title, description, starts_at, status)
                      VALUES (:c, :v, :t, 'Тестовое событие для автотестов', $startsSql, 'published') RETURNING id", ['c' => $cat, 'v' => $venue, 't' => $title]);
    $std = (int)q_val("INSERT INTO ticket_types (event_id, name, price, quantity) VALUES (:e, 'Стандарт', 1000, :q) RETURNING id", ['e' => $id, 'q' => $stdQty]);
    $vip = (int)q_val("INSERT INTO ticket_types (event_id, name, price, quantity) VALUES (:e, 'VIP', 5000, :q) RETURNING id", ['e' => $id, 'q' => $vipQty]);
    return ['id' => $id, 'std' => $std, 'vip' => $vip];
};

$mkSeated = function (string $title, string $startsSql, int $rows = 3, int $perRow = 4, int $vipRows = 1) use ($catSeats, $venue): array {
    $id = (int)q_val("INSERT INTO events (category_id, venue_id, title, description, starts_at, status, seat_rows, seats_per_row, vip_rows)
                      VALUES (:c, :v, :t, 'Тестовое событие со схемой зала', $startsSql, 'published', :r, :p, :vr) RETURNING id",
        ['c' => $catSeats, 'v' => $venue, 't' => $title, 'r' => $rows, 'p' => $perRow, 'vr' => $vipRows]);
    $std = (int)q_val("INSERT INTO ticket_types (event_id, name, price, quantity) VALUES (:e, 'Стандарт', 1000, :q) RETURNING id", ['e' => $id, 'q' => ($rows - $vipRows) * $perRow]);
    $vip = (int)q_val("INSERT INTO ticket_types (event_id, name, price, quantity) VALUES (:e, 'VIP', 5000, :q) RETURNING id", ['e' => $id, 'q' => $vipRows * $perRow]);
    generate_event_seats($id, $rows, $perRow, $vipRows);
    return ['id' => $id, 'std' => $std, 'vip' => $vip];
};
$seatId = fn(int $eventId, int $row, int $n) => (int)q_val('SELECT id FROM event_seats WHERE event_id = :e AND row_no = :r AND seat_no = :n', ['e' => $eventId, 'r' => $row, 'n' => $n]);

$u1 = $mkUser('a'); $u2 = $mkUser('b');
$future = $mkEvent('TEST_future', "LOCALTIMESTAMP + interval '5 days'");
$soon   = $mkEvent('TEST_soon',   "LOCALTIMESTAMP + interval '1 hour'");
$past   = $mkEvent('TEST_past',   "LOCALTIMESTAMP - interval '2 days'");
$hall   = $mkSeated('TEST_hall', "LOCALTIMESTAMP + interval '6 days'");   // 3 ряда × 4 места, ряд 1 — VIP

echo "\n== Бизнес-логика бронирования ==\n";
t('T01 Валидный заказ: сумма, остатки, оплата', function () use ($u1, $future) {
    $id = create_booking($u1, $future['id'], [$future['std'] => 2, $future['vip'] => 1], '+7 700 123 45 67', 'card');
    $b = booking_for_user($id, $u1);
    ok($b && (float)$b['total'] === 7000.0, 'сумма должна быть 7000');
    ok(sold($future['std']) === 2 && sold($future['vip']) === 1, 'sold должен вырасти');
    ok($b['pay_status'] === 'paid' && $b['phone'] === '+77001234567', 'платёж и нормализация телефона');
});
t('T02 Нельзя продать больше, чем есть (409)', function () use ($u2, $future) {
    $before = sold($future['std']);
    throws(fn() => create_booking($u2, $future['id'], [$future['std'] => 4], '+77001234567', 'kaspi'), BookingException::class, 409);
    ok(sold($future['std']) === $before, 'остаток не должен измениться после ошибки (откат транзакции)');
});
t('T03 Граница: ровно весь остаток покупается, следующий — отказ', function () use ($u2, $future) {
    $left = 5 - sold($future['std']);
    create_booking($u2, $future['id'], [$future['std'] => $left], '+77001234567', 'card');
    ok(sold($future['std']) === 5, 'все билеты проданы');
    throws(fn() => create_booking($u2, $future['id'], [$future['std'] => 1], '+77001234567', 'card'), BookingException::class, 409);
});
t('T04 Невалидное количество: 0, отрицательное, больше лимита', function () use ($u1, $future) {
    throws(fn() => create_booking($u1, $future['id'], [$future['vip'] => 0], '+77001234567', 'card'));
    throws(fn() => create_booking($u1, $future['id'], [$future['vip'] => -3], '+77001234567', 'card'));
    throws(fn() => create_booking($u1, $future['id'], [$future['vip'] => 11], '+77001234567', 'card'));
});
t('T05 Подмена типа билета другого события отклоняется', function () use ($u1, $future, $soon) {
    throws(fn() => create_booking($u1, $future['id'], [$soon['std'] => 1], '+77001234567', 'card'));
});
t('T06 Прошедшее событие: покупка запрещена', function () use ($u1, $past) {
    throws(fn() => create_booking($u1, $past['id'], [$past['std'] => 1], '+77001234567', 'card'));
});
t('T07 Невалидный телефон и способ оплаты', function () use ($u1, $soon) {
    throws(fn() => create_booking($u1, $soon['id'], [$soon['std'] => 1], '12345', 'card'));
    throws(fn() => create_booking($u1, $soon['id'], [$soon['std'] => 1], '+77001234567', 'bitcoin'));
});

echo "\n== Отмена заказов и права доступа ==\n";
t('T08 Чужой заказ не виден и не отменяется (IDOR)', function () use ($u1, $u2, $soon, $future) {
    $b = (int)q_val("SELECT id FROM bookings WHERE user_id = :u AND event_id = :e LIMIT 1", ['u' => $u1, 'e' => $future['id']]);
    ok(booking_for_user($b, $u2) === null, 'чужой заказ не должен читаться');
    throws(fn() => cancel_booking($b, $u2, false), BookingException::class, 404);
});
t('T09 Отмена владельцем возвращает билеты; повторная отмена — 409', function () use ($u1, $future) {
    $b = (int)q_val("SELECT id FROM bookings WHERE user_id = :u AND event_id = :e AND status = 'confirmed' LIMIT 1", ['u' => $u1, 'e' => $future['id']]);
    $before = sold($future['std']);
    cancel_booking($b, $u1, false);
    ok(sold($future['std']) === $before - 2, 'два стандартных билета вернулись');
    ok(q_val('SELECT status FROM payments WHERE booking_id = :b', ['b' => $b]) === 'refunded', 'платёж помечен как возвращённый');
    throws(fn() => cancel_booking($b, $u1, false), BookingException::class, 409);
});
t('T10 Граница дедлайна: за < 2 ч до начала отмена запрещена', function () use ($u1, $soon) {
    $id = create_booking($u1, $soon['id'], [$soon['std'] => 1], '+77001234567', 'card');
    throws(fn() => cancel_booking($id, $u1, false), BookingException::class, 422);
    cancel_booking($id, $u1, true);   // администратор может отменить
    ok(booking_for_user($id, $u1)['status'] === 'cancelled');
});

echo "\n== Валидация и безопасность ==\n";
t('T11 Пароли: короткий, без цифр, без букв, корректный', function () {
    ok(count(password_errors('abc1')) > 0 && count(password_errors('abcdefgh')) > 0 && count(password_errors('12345678')) > 0);
    ok(count(password_errors('Secure123')) === 0);
});
t('T12 Email и телефон: форматы и границы', function () {
    ok(valid_email('a@b.kz') && !valid_email('a@b') && !valid_email('') && !valid_email(str_repeat('a', 200) . '@x.kz'));
    ok(normalize_phone('8 (700) 123-45-67') === '+77001234567' && normalize_phone('700 123 45 67') === '+77001234567' && normalize_phone('123') === null);
});
t('T13 Регистрация: дубль email (без учёта регистра) и слабый пароль', function () {
    [$id, $err] = register_user('Тест Регистр', 'TEST_reg@example.test', '', 'Secure123');
    ok($id !== null && !$err, 'первая регистрация успешна');
    [$id2, $err2] = register_user('Тест Регистр', 'test_REG@example.test', '', 'Secure123');
    ok($id2 === null && isset($err2['email']), 'дубль email отклонён');
    [$id3, $err3] = register_user('Тест Слабый', 'test_weak@example.test', '', '123');
    ok($id3 === null && isset($err3['password']), 'слабый пароль отклонён');
});
t('T14 Пароль хранится как хеш и проверяется', function () {
    $hash = (string)q_val("SELECT password_hash FROM users WHERE lower(email) = 'test_reg@example.test'");
    ok($hash !== 'Secure123' && str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2'), 'это не хеш');
    ok(password_verify('Secure123', $hash) && !password_verify('secure123', $hash));
});
t('T15 SQL-инъекция в поиске: безопасно, ничего лишнего не возвращается', function () {
    foreach (["' OR '1'='1", "'; DROP TABLE events; --", "%' OR 1=1 --"] as $payload) {
        $r = events_search(['q' => $payload, 'when' => 'all']);
        ok($r['total'] === 0, 'инъекция не должна менять выборку: ' . $payload);
    }
    ok((int)q_val('SELECT COUNT(*) FROM events') > 0, 'таблица events на месте');
});
t('T16 Фильтры: неверные значения игнорируются без ошибок', function () {
    $r = events_search(['sort' => 'id; DROP TABLE users', 'category' => 'x" OR 1=1', 'date_from' => 'вчера', 'price_min' => 'abc', 'page' => -5, 'when' => 'all']);
    ok($r['page'] === 1 && is_array($r['items']));
});
t('T17 Экранирование XSS в e()', function () {
    ok(e('<script>alert(1)</script>"\'') === '&lt;script&gt;alert(1)&lt;/script&gt;&quot;&#039;');
});
t('T18 Безопасный redirect: внешние адреса отклоняются', function () {
    ok(safe_next('https://evil.example') === '/' && safe_next('//evil.example') === '/' && safe_next('/events.php?x=1') === '/events.php?x=1');
});
t('T19 Блокировка входа после 5 неудачных попыток', function () {
    $_SESSION = [];
    for ($i = 0; $i < 5; $i++) { [$okLogin] = attempt_login('test_a@example.test', 'wrong-pass-1'); ok(!$okLogin); }
    [$okLogin, $msg] = attempt_login('test_a@example.test', 'Test12345');
    ok(!$okLogin && str_contains($msg, 'Слишком много'), 'вход должен быть временно заблокирован');
    $_SESSION = [];
});
t('T20 Админ-операции: количество билетов нельзя сделать меньше проданного', function () use ($future) {
    $d = ['title' => 'TEST_future', 'description' => 'Описание для проверки', 'category_id' => (int)q_val('SELECT category_id FROM events WHERE id = :i', ['i' => $future['id']]),
          'venue_id' => (int)q_val('SELECT venue_id FROM events WHERE id = :i', ['i' => $future['id']]), 'date' => date('Y-m-d', strtotime('+5 days')), 'time' => '19:00',
          'age_limit' => 0, 'status' => 'published', 'features' => [], 'std_price' => 1000, 'std_qty' => 1, 'vip_price' => 5000, 'vip_qty' => 2, 'seat_rows' => 0, 'seats_per_row' => 0, 'vip_rows' => 0, 'image' => null];
    throws(fn() => event_save($future['id'], $d));       // продано 5 стандартных, ставим 1
    ok((int)q_val('SELECT quantity FROM ticket_types WHERE id = :i', ['i' => $future['std']]) === 5, 'после отката количество прежнее');
});
t('T21 Удаление события с заказами запрещено', function () use ($future) {
    throws(fn() => event_delete($future['id']));
});
t('T22 Отзыв: только после посещения и только один раз', function () use ($u1, $past, $future) {
    ok(!can_review($u1, $future['id']), 'на будущее событие отзыв нельзя');
    q("INSERT INTO bookings (code, user_id, event_id, status, total, phone) VALUES ('TESTCODE01', :u, :e, 'confirmed', 1000, '+77001234567')", ['u' => $u1, 'e' => $past['id']]);
    ok(can_review($u1, $past['id']), 'после посещения можно');
    q('INSERT INTO reviews (user_id, event_id, rating, comment) VALUES (:u, :e, 5, NULL)', ['u' => $u1, 'e' => $past['id']]);
    ok(!can_review($u1, $past['id']), 'второй отзыв нельзя');
    throws(fn() => q('INSERT INTO reviews (user_id, event_id, rating) VALUES (:u, :e, 6)', ['u' => $u1, 'e' => $past['id']]), PDOException::class);   // CHECK rating 1..5
});
t('T23 Ограничение БД: sold не может превышать quantity', function () use ($future) {
    throws(fn() => q('UPDATE ticket_types SET sold = quantity + 1 WHERE id = :i', ['i' => $future['vip']]), PDOException::class);
});
t('T24 Целостность: проданные билеты = сумма подтверждённых заказов (по всей БД)', function () {
    $bad = q_val("SELECT COUNT(*) FROM ticket_types tt WHERE tt.sold <> COALESCE((
                    SELECT SUM(bi.quantity) FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id AND b.status = 'confirmed'
                    WHERE bi.ticket_type_id = tt.id), 0)");
    ok((int)$bad === 0, "рассинхронизация в $bad типах билетов");
});
t('T25 Аналитические запросы выполняются и возвращают структуру', function () {
    $r = report_range(null, null);
    ok(is_array(report_kpis()) && is_array(report_revenue_by_category($r['from'], $r['to'])) && is_array(report_revenue_by_month($r['from'], $r['to'])));
    ok(is_array(report_event_occupancy(0)) && is_array(report_events_without_sales()) && is_array(report_top_customers()) && is_array(report_best_rated()));
    ok(is_array(report_cancellations()) && is_array(report_venue_load()) && is_array(report_upcoming_soon(30, 5)) && is_array(report_user_stats(1)));
});

echo "\n== Выбор мест в зале ==\n";
t('T26 Покупка мест: места привязаны к заказу, билеты и сумма сходятся', function () use ($u1, $hall, $seatId) {
    $vipSeat = $seatId($hall['id'], 1, 2); $stdSeat = $seatId($hall['id'], 2, 3);
    $id = create_booking($u1, $hall['id'], [], '+77001234567', 'card', [$vipSeat, $stdSeat]);
    $b = booking_for_user($id, $u1);
    ok((float)$b['total'] === 6000.0, 'VIP 5000 + Стандарт 1000');
    ok(count($b['seats']) === 2 && $b['seats'][0]['zone'] === 'VIP', 'в заказе два места, первое VIP');
    ok(sold($hall['vip']) === 1 && sold($hall['std']) === 1, 'sold по зонам');
    ok((int)q_val('SELECT booking_id FROM event_seats WHERE id = :s', ['s' => $vipSeat]) === $id, 'место привязано к заказу');
});
t('T27 Занятое место нельзя купить второй раз (409), заказ не создаётся', function () use ($u2, $hall, $seatId) {
    $taken = $seatId($hall['id'], 1, 2); $free = $seatId($hall['id'], 3, 1);
    $before = (int)q_val('SELECT COUNT(*) FROM bookings WHERE user_id = :u', ['u' => $u2]);
    throws(fn() => create_booking($u2, $hall['id'], [], '+77001234567', 'card', [$free, $taken]), BookingException::class, 409);
    ok((int)q_val('SELECT COUNT(*) FROM bookings WHERE user_id = :u', ['u' => $u2]) === $before, 'заказ не создан');
    ok(q_val('SELECT booking_id FROM event_seats WHERE id = :s', ['s' => $free]) === null, 'свободное место осталось свободным (откат)');
});
t('T28 Отмена заказа освобождает места; их можно купить снова', function () use ($u1, $u2, $hall, $seatId) {
    $b = (int)q_val("SELECT id FROM bookings WHERE user_id = :u AND event_id = :e AND status = 'confirmed'", ['u' => $u1, 'e' => $hall['id']]);
    $seat = $seatId($hall['id'], 1, 2);
    cancel_booking($b, $u1, false);
    ok(q_val('SELECT booking_id FROM event_seats WHERE id = :s', ['s' => $seat]) === null, 'место свободно');
    ok(sold($hall['vip']) === 0 && sold($hall['std']) === 0, 'sold уменьшился');
    create_booking($u2, $hall['id'], [], '+77001234567', 'kaspi', [$seat]);
    ok(q_val('SELECT booking_id FROM event_seats WHERE id = :s', ['s' => $seat]) !== null, 'место куплено заново');
});
t('T29 Мусор вместо мест: пусто, чужое событие, несуществующий id, больше лимита', function () use ($u1, $hall, $future, $seatId) {
    throws(fn() => create_booking($u1, $hall['id'], [], '+77001234567', 'card', []));                            // места не выбраны
    throws(fn() => create_booking($u1, $hall['id'], [$hall['std'] => 2], '+77001234567', 'card', []));           // количество вместо мест
    throws(fn() => create_booking($u1, $hall['id'], [], '+77001234567', 'card', [999999999]));
    throws(fn() => create_booking($u1, $hall['id'], [], '+77001234567', 'card', ['abc']));
    $all = array_map(fn($r) => (int)$r['id'], q_all('SELECT id FROM event_seats WHERE event_id = :e ORDER BY id LIMIT 11', ['e' => $hall['id']]));
    throws(fn() => create_booking($u1, $hall['id'], [], '+77001234567', 'card', $all));                          // 11 мест > лимита 10
    throws(fn() => create_booking($u1, $future['id'], [], '+77001234567', 'card', [$seatId($hall['id'], 3, 4)])); // место другого события / без мест
});
t('T30 Админ: схема зала создаётся, пересоздаётся без продаж и блокируется после продаж', function () use ($catSeats, $venue, $hall) {
    $d = ['title' => 'TEST_admin_hall', 'description' => 'Описание для проверки схемы', 'category_id' => $catSeats, 'venue_id' => $venue,
          'date' => date('Y-m-d', strtotime('+9 days')), 'time' => '20:00', 'age_limit' => 12, 'status' => 'published', 'features' => ['тест'],
          'std_price' => 3000, 'std_qty' => 0, 'vip_price' => 9000, 'vip_qty' => 0, 'seat_rows' => 5, 'seats_per_row' => 6, 'vip_rows' => 2, 'image' => null];
    ok(validate_event_input($d) === [], 'форма валидна');
    $id = event_save(null, $d);
    ok((int)q_val('SELECT COUNT(*) FROM event_seats WHERE event_id = :e', ['e' => $id]) === 30, '5 × 6 = 30 мест');
    ok((int)q_val("SELECT quantity FROM ticket_types WHERE event_id = :e AND name = 'VIP'", ['e' => $id]) === 12, 'VIP = 2 ряда × 6');
    $d['seat_rows'] = 6;
    event_save($id, $d);
    ok((int)q_val('SELECT COUNT(*) FROM event_seats WHERE event_id = :e', ['e' => $id]) === 36, 'схема пересоздана без продаж');
    $bad = $d; $bad['vip_rows'] = 6;
    ok(isset(validate_event_input($bad)['vip_rows']), 'VIP-рядов не может быть столько же, сколько рядов');
    throws(fn() => event_save($hall['id'], array_merge($d, ['title' => 'TEST_hall', 'seat_rows' => 5, 'seats_per_row' => 4, 'vip_rows' => 1])), BookingException::class);   // в зале уже есть проданные места
});
t('T31 Целостность мест: занятых мест столько же, сколько проданных билетов (по всей БД)', function () {
    $bad = q_val("SELECT COUNT(*) FROM events e WHERE e.seat_rows IS NOT NULL AND
                    (SELECT COUNT(*) FROM event_seats s WHERE s.event_id = e.id AND s.booking_id IS NOT NULL)
                    <> (SELECT COALESCE(SUM(sold), 0) FROM ticket_types t WHERE t.event_id = e.id)");
    ok((int)$bad === 0, "расхождение в $bad событиях");
    ok((int)q_val("SELECT COUNT(*) FROM event_seats s JOIN bookings b ON b.id = s.booking_id WHERE b.status = 'cancelled'") === 0, 'за отменёнными заказами нет мест');
});
t('T32 Каталог отдаёт данные для счётчика заполненности', function () {
    $r = events_search(['when' => 'upcoming', 'per_page' => 5]);
    foreach ($r['items'] as $it) { ok(isset($it['sold_total'], $it['available']) && $it['sold_total'] >= 0 && $it['available'] >= 0, 'sold_total/available'); }
});

cleanup();
echo "\nИтого: пройдено $pass, провалено $fail\n";
exit($fail > 0 ? 1 : 0);

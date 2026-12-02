<?php
require_once __DIR__ . '/../../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { header('Allow: GET'); json_fail('Метод не поддерживается.', 405); }
$eventId = int_param(get('event_id'), 0);
if ($eventId <= 0) { json_fail('Не указано событие.', 422); }
$ev = q_one("SELECT id, status, seat_rows, (starts_at <= LOCALTIMESTAMP) AS is_past FROM events WHERE id = :id", ['id' => $eventId]);
if (!$ev || $ev['status'] !== 'published') { json_fail('Событие не найдено.', 404); }
$types = array_map(fn($t) => [
    'id' => (int)$t['id'], 'name' => $t['name'], 'price' => (float)$t['price'], 'available' => max(0, (int)$t['available']),
], ticket_types_for($eventId));
$taken = [];
if ($ev['seat_rows'] !== null) {
    $taken = array_map('intval', array_column(q_all('SELECT id FROM event_seats WHERE event_id = :e AND booking_id IS NOT NULL ORDER BY id', ['e' => $eventId]), 'id'));
}
json_out(['ok' => true, 'is_past' => (bool)$ev['is_past'], 'seated' => $ev['seat_rows'] !== null, 'types' => $types, 'taken_seats' => $taken, 'updated_at' => date('H:i:s')]);

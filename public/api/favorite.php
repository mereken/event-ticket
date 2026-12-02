<?php
require_once __DIR__ . '/../../src/bootstrap.php';

api_require_post();
$user = api_require_login();
$eventId = int_param(post('event_id'), 0);
if ($eventId <= 0) { json_fail('Некорректный идентификатор события.', 422); }
try {
    $isFav = toggle_favorite((int)$user['id'], $eventId);
} catch (BookingException $e) {
    json_fail($e->getMessage(), $e->httpCode());
}
json_out(['ok' => true, 'is_fav' => $isFav, 'message' => $isFav ? 'Добавлено в избранное' : 'Удалено из избранного']);

<?php
require_once __DIR__ . '/../../src/bootstrap.php';

api_require_post();
$user = api_require_login();
$id = int_param(post('booking_id'), 0);
if ($id <= 0) { json_fail('Некорректный номер заказа.', 422); }
try {
    // права проверяются на сервере: чужой заказ → 404, как будто его нет
    cancel_booking($id, (int)$user['id'], $user['role'] === 'admin');
} catch (BookingException $e) {
    json_fail($e->getMessage(), $e->httpCode());
}
json_out(['ok' => true, 'message' => 'Заказ отменён, билеты возвращены в продажу.', 'status' => 'cancelled']);

<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { redirect('/events.php'); }
$user = require_login();
require_csrf();

$eventId = int_param(post('event_id'), 0);
$back = '/event.php?id=' . $eventId . '#reviews';

if (post('action') === 'delete') {
    $rid = int_param(post('review_id'), 0);
    // удалить можно только свой отзыв (или любой — администратору)
    $n = $user['role'] === 'admin'
        ? q('DELETE FROM reviews WHERE id = :r AND event_id = :e', ['r' => $rid, 'e' => $eventId])->rowCount()
        : q('DELETE FROM reviews WHERE id = :r AND event_id = :e AND user_id = :u', ['r' => $rid, 'e' => $eventId, 'u' => $user['id']])->rowCount();
    flash($n ? 'success' : 'error', $n ? 'Отзыв удалён.' : 'Отзыв не найден.');
    redirect($back);
}

$rating = int_param(post('rating'), 0);
$comment = mb_substr(post('comment'), 0, 1000);
if ($rating < 1 || $rating > 5) {
    flash('error', 'Выберите оценку от 1 до 5.');
    redirect($back);
}
if (!can_review($user['id'], $eventId)) {
    flash('error', 'Оставить отзыв можно только после посещения события, и только один раз.');
    redirect($back);
}
q('INSERT INTO reviews (user_id, event_id, rating, comment) VALUES (:u, :e, :r, :c)',
    ['u' => $user['id'], 'e' => $eventId, 'r' => $rating, 'c' => $comment !== '' ? $comment : null]);
flash('success', 'Спасибо! Ваш отзыв опубликован.');
redirect($back);

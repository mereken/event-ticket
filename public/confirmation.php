<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$id = int_param(get('id'), 0);
$b = $id > 0 ? booking_for_user($id, (int)$user['id'], false) : null;   // чужой заказ вернёт null → 404
if (!$b) {
    http_response_code(404);
    render_error_page(404, 'Заказ не найден', 'Такого заказа нет в вашем аккаунте.');
    exit;
}
$methods = ['card' => 'Банковская карта', 'kaspi' => 'Kaspi', 'cash' => 'Наличные'];
render_header('Заказ ' . $b['code'], 'bookings');
?>
<section class="section">
    <div class="container narrow-lg">
        <?= back_link('/my_bookings.php', 'К моим билетам') ?>
        <ol class="stepper" aria-label="Шаги оформления"><li class="done">Событие</li><li class="done">Билеты и оплата</li><li class="current" aria-current="step">Готово</li></ol>
        <h1><?= $b['status'] === 'confirmed' ? 'Заказ оформлен' : 'Заказ отменён' ?></h1>
        <article class="ticket card">
            <div class="ticket-main">
                <p class="muted small">Код заказа</p>
                <p class="ticket-code"><?= e($b['code']) ?></p>
                <h2 class="h3"><a href="/event.php?id=<?= (int)$b['event_id'] ?>"><?= e($b['title']) ?></a></h2>
                <p><?= e(fmt_datetime($b['starts_at'])) ?><br><?= e($b['venue_name']) ?></p>
                <?php if (!empty($b['seats'])): ?>
                    <p class="seats-line"><strong>Места:</strong>
                        <?php foreach ($b['seats'] as $st): ?><span class="seat-chip">ряд <?= (int)$st['row_no'] ?>, место <?= (int)$st['seat_no'] ?><small><?= e($st['zone']) ?></small></span><?php endforeach; ?>
                    </p>
                <?php endif; ?>
                <table class="table">
                    <caption class="sr-only">Состав заказа</caption>
                    <thead><tr><th scope="col">Билет</th><th scope="col">Кол-во</th><th scope="col">Цена</th></tr></thead>
                    <tbody>
                    <?php foreach ($b['items'] as $it): ?>
                        <tr><th scope="row"><?= e($it['name']) ?></th><td><?= (int)$it['quantity'] ?></td><td><?= e(money($it['unit_price'])) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th scope="row" colspan="2">Итого</th><td><strong><?= e(money($b['total'])) ?></strong></td></tr></tfoot>
                </table>
                <p class="muted small">Оплата: <?= e($methods[$b['pay_method']] ?? '—') ?> · <?= $b['pay_status'] === 'refunded' ? 'возврат оформлен' : 'оплачено' ?> · Телефон: <?= e($b['phone']) ?></p>
            </div>
        </article>
        <p class="actions">
            <a class="btn" href="/my_bookings.php">Мои билеты</a>
            <button class="btn btn-outline" type="button" data-print>Распечатать</button>
            <a class="btn btn-outline" href="/events.php">Вернуться в афишу</a>
        </p>
    </div>
</section>
<?php
render_footer();

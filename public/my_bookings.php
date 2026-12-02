<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$filter = in_array(get('status'), ['upcoming', 'past', 'cancelled'], true) ? get('status') : 'all';
$bookings = user_bookings((int)$user['id'], $filter);
$tabs = ['all' => 'Все', 'upcoming' => 'Предстоящие', 'past' => 'Прошедшие', 'cancelled' => 'Отменённые'];

render_header('Мои билеты', 'bookings');
?>
<section class="section">
    <div class="container">
        <h1>Мои билеты</h1>
        <nav class="tabs" aria-label="Фильтр заказов">
            <?php foreach ($tabs as $k => $label): ?>
                <a href="/my_bookings.php<?= $k === 'all' ? '' : '?status=' . $k ?>"<?= $filter === $k ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if (!$bookings): ?>
            <div class="empty">
                <p><strong>Здесь пока пусто.</strong></p>
                <p class="muted">Выберите событие в афише — и ваши билеты появятся здесь.</p>
                <a class="btn" href="/events.php">Открыть афишу</a>
            </div>
        <?php endif; ?>
        <div class="booking-list">
            <?php foreach ($bookings as $b):
                $past = strtotime($b['starts_at']) <= time();
                $cancelled = $b['status'] === 'cancelled';
                $statusLabel = $cancelled ? 'Отменён' : ($past ? 'Состоялось' : '');
                $statusClass = $cancelled ? 'status-cancelled' : 'status-past'; ?>
                <article class="card booking-card" data-booking-id="<?= (int)$b['id'] ?>">
                    <img src="<?= e(image_url($b['image'], $b['category_slug'])) ?>" alt="" width="86" height="122" loading="lazy">
                    <div class="booking-body">
                        <h2 class="h3"><a href="/confirmation.php?id=<?= (int)$b['id'] ?>"><?= e($b['title']) ?></a></h2>
                        <p class="muted"><?= e(fmt_datetime($b['starts_at'])) ?> · <?= e($b['venue_name']) ?></p>
                        <p><?= e($b['items']) ?> · <strong><?= e(money($b['total'])) ?></strong></p>
                        <?php if (!empty($b['seats']) && !$cancelled): ?><p class="small">Места: <?= e($b['seats']) ?></p><?php endif; ?>
                        <p class="small muted">Код: <strong><?= e($b['code']) ?></strong> · оформлен <?= e(fmt_stamp($b['created_at'])) ?></p>
                    </div>
                    <div class="booking-side">
                        <span class="status <?= $statusLabel !== '' ? $statusClass : '' ?>" data-status<?= $statusLabel === '' ? ' hidden' : '' ?>><?= e($statusLabel) ?></span>
                        <a class="btn btn-sm btn-outline" href="/confirmation.php?id=<?= (int)$b['id'] ?>">Подробнее</a>
                        <?php if ($b['can_cancel']): ?>
                            <button type="button" class="btn btn-sm btn-outline btn-outline-danger" data-cancel="<?= (int)$b['id'] ?>" data-title="<?= e($b['title']) ?>">Отменить заказ</button>
                        <?php elseif (!$cancelled && !$past): ?>
                            <span class="muted small">Отмена закрыта: меньше <?= CANCEL_DEADLINE_HOURS ?> ч до начала</span>
                        <?php elseif ($past && !$cancelled): ?>
                            <a class="btn btn-sm btn-outline" href="/event.php?id=<?= (int)$b['event_id'] ?>#reviews">Оставить отзыв</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php
render_footer(['bookings.js']);

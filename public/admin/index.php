<?php
require_once __DIR__ . '/../../src/bootstrap.php';
admin_header('Обзор', 'dashboard');

$k = report_kpis();
$occupancy = report_event_occupancy(1);
$noSales = report_events_without_sales();
$soon = report_upcoming_soon(7, 8);
?>
<section class="section">
    <div class="container">
        <h1>Обзор</h1>
        <div class="stat-cards">
            <div class="stat"><span class="stat-num"><?= e(money($k['revenue'])) ?></span><span class="muted">выручка</span></div>
            <div class="stat"><span class="stat-num"><?= (int)$k['bookings'] ?></span><span class="muted">заказов</span></div>
            <div class="stat"><span class="stat-num"><?= (int)$k['tickets'] ?></span><span class="muted">билетов продано</span></div>
            <div class="stat"><span class="stat-num"><?= (int)$k['users'] ?></span><span class="muted">пользователей</span></div>
            <div class="stat"><span class="stat-num"><?= (int)$k['upcoming_events'] ?></span><span class="muted">предстоящих событий</span></div>
        </div>

        <div class="card form-card">
            <div class="section-head tight"><h2 class="h3">Выручка по месяцам</h2><span id="chart-loader" class="loader">Загружаем…</span></div>
            <div id="revenue-chart" class="bar-chart" role="img" aria-label="График выручки по месяцам"></div>
            <p id="chart-msg" class="muted" hidden></p>
        </div>

        <div class="card form-card">
            <h2 class="h3">Ближайшие 7 дней</h2>
            <div class="table-wrap">
            <table class="table">
                <caption class="sr-only">События ближайшей недели</caption>
                <thead><tr><th scope="col">Событие</th><th scope="col">Площадка</th><th scope="col">Дата</th><th scope="col">Билетов осталось</th><th scope="col">Цена от</th></tr></thead>
                <tbody>
                <?php foreach ($soon as $r): ?>
                    <tr><td><a href="/admin/event_form.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></td><td><?= e($r['venue_name']) ?></td>
                        <td><?= e(fmt_stamp($r['starts_at'])) ?></td><td><?= (int)$r['available'] ?></td><td><?= e(money($r['min_price'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$soon): ?><tr><td colspan="5" class="muted">На ближайшую неделю событий нет или билеты закончились.</td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="two-col">
            <div class="card form-card">
                <h2 class="h3">Заполняемость событий</h2>
                <table class="table">
                    <caption class="sr-only">Заполняемость событий</caption>
                    <thead><tr><th scope="col">Событие</th><th scope="col">Продано</th><th scope="col">Заполн.</th></tr></thead>
                    <tbody>
                    <?php foreach ($occupancy as $r): ?>
                        <tr><td><a href="/event.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></td><td><?= (int)$r['sold'] ?>/<?= (int)$r['quantity'] ?></td>
                            <td><div class="meter" data-value="<?= e($r['occupancy']) ?>"><span></span></div><small><?= e($r['occupancy']) ?>%</small></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$occupancy): ?><tr><td colspan="3" class="muted">Данных пока нет.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card form-card">
                <h2 class="h3">Будущие события без продаж</h2>
                <table class="table">
                    <caption class="sr-only">События без продаж</caption>
                    <thead><tr><th scope="col">Событие</th><th scope="col">Дата</th></tr></thead>
                    <tbody>
                    <?php foreach ($noSales as $r): ?>
                        <tr><td><a href="/admin/event_form.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></td><td><?= e(fmt_day_month($r['starts_at'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$noSales): ?><tr><td colspan="2" class="muted">У всех предстоящих событий есть продажи.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php
render_footer(['admin.js']);

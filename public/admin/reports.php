<?php
require_once __DIR__ . '/../../src/bootstrap.php';
admin_header('Отчёты', 'reports');

$range = report_range(get('from') ?: null, get('to') ?: null);
$byCat = report_revenue_by_category($range['from'], $range['to']);
$byMonth = report_revenue_by_month($range['from'], $range['to']);
$occ = report_event_occupancy((int)(get('min_occ') !== '' ? max(0, min(100, int_param(get('min_occ'), 30))) : 30));
$noSales = report_events_without_sales();
$customers = report_top_customers();
$best = report_best_rated();
$cancel = report_cancellations();
$venues = report_venue_load();
?>
<section class="section">
    <div class="container">
        <h1>Отчёты</h1>
        <form class="card form-card filter-inline" method="get" action="/admin/reports.php" data-validate>
            <div class="field"><label for="r-from">С даты</label><input id="r-from" type="date" name="from" value="<?= e($range['from']) ?>"></div>
            <div class="field"><label for="r-to">По дату</label><input id="r-to" type="date" name="to" value="<?= e($range['to']) ?>"></div>
            <div class="field"><label for="r-occ">Мин. заполняемость, %</label><input id="r-occ" type="number" name="min_occ" min="0" max="100" value="<?= e(get('min_occ', '30')) ?>"></div>
            <button class="btn" type="submit">Показать</button>
        </form>

        <div class="card form-card"><h2 class="h3">Выручка по категориям</h2>
            <div class="table-wrap"><table class="table"><caption class="sr-only">Выручка по категориям</caption>
            <thead><tr><th scope="col">Категория</th><th scope="col">Заказов</th><th scope="col">Билетов</th><th scope="col">Выручка</th><th scope="col">Средний чек</th><th scope="col">Макс. заказ</th></tr></thead><tbody>
            <?php foreach ($byCat as $r): ?><tr><th scope="row"><?= e($r['category']) ?></th><td><?= (int)$r['orders'] ?></td><td><?= (int)$r['tickets'] ?></td><td><?= e(money($r['revenue'])) ?></td><td><?= e(money($r['avg_order'])) ?></td><td><?= e(money($r['max_order'])) ?></td></tr><?php endforeach; ?>
            <?php if (!$byCat): ?><tr><td colspan="6" class="muted">Нет данных за выбранный период.</td></tr><?php endif; ?>
            </tbody></table></div></div>

        <div class="card form-card"><h2 class="h3">Выручка по месяцам</h2>
            <div class="table-wrap"><table class="table"><caption class="sr-only">Выручка по месяцам</caption>
            <thead><tr><th scope="col">Месяц</th><th scope="col">Заказов</th><th scope="col">Выручка</th></tr></thead><tbody>
            <?php foreach ($byMonth as $r): ?><tr><th scope="row"><?= e($r['month']) ?></th><td><?= (int)$r['orders'] ?></td><td><?= e(money($r['revenue'])) ?></td></tr><?php endforeach; ?>
            <?php if (!$byMonth): ?><tr><td colspan="3" class="muted">Нет данных за выбранный период.</td></tr><?php endif; ?>
            </tbody></table></div></div>

        <div class="two-col">
            <div class="card form-card"><h2 class="h3">Заполняемость (от <?= (int)(get('min_occ') !== '' ? int_param(get('min_occ'), 30) : 30) ?>%)</h2>
                <table class="table"><caption class="sr-only">Заполняемость событий</caption><thead><tr><th scope="col">Событие</th><th scope="col">Площадка</th><th scope="col">%</th><th scope="col">Выручка</th></tr></thead><tbody>
                <?php foreach ($occ as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['venue']) ?></td><td><?= e($r['occupancy']) ?></td><td><?= e(money($r['revenue'])) ?></td></tr><?php endforeach; ?>
                <?php if (!$occ): ?><tr><td colspan="4" class="muted">Нет событий с такой заполняемостью.</td></tr><?php endif; ?></tbody></table></div>
            <div class="card form-card"><h2 class="h3">Клиенты, тратящие больше среднего</h2>
                <table class="table"><caption class="sr-only">Лучшие клиенты</caption><thead><tr><th scope="col">Клиент</th><th scope="col">Заказов</th><th scope="col">Сумма</th></tr></thead><tbody>
                <?php foreach ($customers as $r): ?><tr><td><?= e($r['full_name']) ?><br><small class="muted"><?= e($r['email']) ?></small></td><td><?= (int)$r['orders'] ?></td><td><?= e(money($r['spent'])) ?></td></tr><?php endforeach; ?>
                <?php if (!$customers): ?><tr><td colspan="3" class="muted">Нет данных.</td></tr><?php endif; ?></tbody></table></div>
        </div>

        <div class="two-col">
            <div class="card form-card"><h2 class="h3">Лучшие по отзывам (от 2 отзывов)</h2>
                <table class="table"><caption class="sr-only">Лучшие по отзывам</caption><thead><tr><th scope="col">Событие</th><th scope="col">Оценка</th><th scope="col">Отзывов</th></tr></thead><tbody>
                <?php foreach ($best as $r): ?><tr><td><?= e($r['title']) ?></td><td><span class="rating"><?= icon('star') ?> <?= e($r['avg_rating']) ?></span></td><td><?= (int)$r['reviews'] ?></td></tr><?php endforeach; ?>
                <?php if (!$best): ?><tr><td colspan="3" class="muted">Нет данных.</td></tr><?php endif; ?></tbody></table></div>
            <div class="card form-card"><h2 class="h3">Отмены по категориям</h2>
                <table class="table"><caption class="sr-only">Отмены по категориям</caption><thead><tr><th scope="col">Категория</th><th scope="col">Заказов</th><th scope="col">Отмен</th><th scope="col">%</th></tr></thead><tbody>
                <?php foreach ($cancel as $r): ?><tr><td><?= e($r['category']) ?></td><td><?= (int)$r['total_orders'] ?></td><td><?= (int)$r['cancelled'] ?></td><td><?= $r['cancel_rate'] !== null ? e($r['cancel_rate']) : '—' ?></td></tr><?php endforeach; ?></tbody></table></div>
        </div>

        <div class="two-col">
            <div class="card form-card"><h2 class="h3">Нагрузка площадок</h2>
                <table class="table"><caption class="sr-only">Нагрузка площадок</caption><thead><tr><th scope="col">Площадка</th><th scope="col">Событий</th><th scope="col">Продано</th><th scope="col">Выручка</th></tr></thead><tbody>
                <?php foreach ($venues as $r): ?><tr><td><?= e($r['venue']) ?></td><td><?= (int)$r['events'] ?></td><td><?= (int)$r['sold'] ?></td><td><?= e(money($r['revenue'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
            <div class="card form-card"><h2 class="h3">События без продаж</h2>
                <table class="table"><caption class="sr-only">События без продаж</caption><thead><tr><th scope="col">Событие</th><th scope="col">Категория</th><th scope="col">Дата</th></tr></thead><tbody>
                <?php foreach ($noSales as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['category']) ?></td><td><?= e(fmt_day_month($r['starts_at'])) ?></td></tr><?php endforeach; ?>
                <?php if (!$noSales): ?><tr><td colspan="3" class="muted">Все предстоящие события имеют продажи.</td></tr><?php endif; ?></tbody></table></div>
        </div>
    </div>
</section>
<?php
render_footer(['validate.js']);

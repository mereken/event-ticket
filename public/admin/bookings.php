<?php
require_once __DIR__ . '/../../src/bootstrap.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = int_param(post('id'), 0);
    try {
        if (post('action') === 'cancel') {
            cancel_booking($id, (int)$me['id'], true);
            flash('success', 'Заказ отменён, билеты возвращены в продажу.');
        } elseif (post('action') === 'delete') {
            $n = q("DELETE FROM bookings WHERE id = :id AND status = 'cancelled'", ['id' => $id])->rowCount();
            flash($n ? 'success' : 'error', $n ? 'Запись об отменённом заказе удалена.' : 'Удалять можно только отменённые заказы.');
        }
    } catch (BookingException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('/admin/bookings.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

admin_header('Заказы', 'bookings');
$res = admin_bookings_list(['status' => get('status'), 'q' => get('q')], int_param(get('page', '1'), 1));
?>
<section class="section">
    <div class="container">
        <h1>Заказы</h1>
        <form class="card form-card filter-inline" method="get" action="/admin/bookings.php">
            <div class="field"><label for="b-q">Код, email или событие</label><input id="b-q" type="search" name="q" value="<?= e(get('q')) ?>"></div>
            <div class="field"><label for="b-st">Статус</label><select id="b-st" name="status"><option value="">Любой</option>
                <option value="confirmed"<?= get('status') === 'confirmed' ? ' selected' : '' ?>>Активные</option><option value="cancelled"<?= get('status') === 'cancelled' ? ' selected' : '' ?>>Отменённые</option></select></div>
            <button class="btn" type="submit">Найти</button>
        </form>
        <p class="muted">Найдено: <?= (int)$res['total'] ?></p>
        <div class="table-wrap">
        <table class="table table-admin">
            <caption class="sr-only">Заказы</caption>
            <thead><tr><th scope="col">Код</th><th scope="col">Клиент</th><th scope="col">Событие</th><th scope="col">Билетов</th><th scope="col">Сумма</th><th scope="col">Статус</th><th scope="col">Действия</th></tr></thead>
            <tbody>
            <?php foreach ($res['items'] as $b): ?>
                <tr>
                    <td><strong><?= e($b['code']) ?></strong><br><small class="muted"><?= e(fmt_stamp($b['created_at'])) ?></small></td>
                    <td><?= e($b['full_name']) ?><br><small class="muted"><?= e($b['email']) ?></small></td>
                    <td><?= e($b['title']) ?><br><small class="muted"><?= e(fmt_stamp($b['starts_at'])) ?></small></td>
                    <td><?= (int)$b['tickets'] ?></td>
                    <td><?= e(money($b['total'])) ?></td>
                    <td><span class="status status-<?= $b['status'] === 'cancelled' ? 'cancelled' : 'ok' ?>"><?= $b['status'] === 'cancelled' ? 'Отменён' : 'Активен' ?></span></td>
                    <td class="row-actions">
                        <form method="post" class="inline-form"<?= $b['status'] === 'confirmed' ? ' data-confirm="Отменить заказ?"' : ' data-confirm="Удалить запись об отменённом заказе?"' ?>>
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                            <?php if ($b['status'] === 'confirmed'): ?><input type="hidden" name="action" value="cancel"><button class="btn btn-sm btn-danger" type="submit">Отменить</button>
                            <?php else: ?><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline" type="submit">Удалить</button><?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$res['items']): ?><tr><td colspan="7" class="muted">Ничего не найдено.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
        <?php admin_pagination($res); ?>
    </div>
</section>
<?php
render_footer(['validate.js']);

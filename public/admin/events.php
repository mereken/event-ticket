<?php
require_once __DIR__ . '/../../src/bootstrap.php';
$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = int_param(post('id'), 0);
    try {
        if (post('action') === 'delete') {
            event_delete($id);
            flash('success', 'Событие удалено.');
        } elseif (post('action') === 'cancel') {
            $n = event_cancel($id);
            flash('success', "Событие отменено. Возвращено заказов: $n.");
        } elseif (post('action') === 'toggle') {
            q("UPDATE events SET status = CASE WHEN status = 'published' THEN 'draft' ELSE 'published' END WHERE id = :id AND status <> 'cancelled'", ['id' => $id]);
            flash('success', 'Статус обновлён.');
        }
    } catch (BookingException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('/admin/events.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

admin_header('События', 'events');
$f = ['q' => get('q'), 'status' => get('status'), 'when' => get('when')];
$res = admin_events_list($f, int_param(get('page', '1'), 1));
$statusLabels = ['published' => 'Опубликовано', 'draft' => 'Черновик', 'cancelled' => 'Отменено'];
?>
<section class="section">
    <div class="container">
        <div class="section-head"><h1>События</h1><a class="btn" href="/admin/event_form.php">+ Добавить событие</a></div>
        <form class="card form-card filter-inline" method="get" action="/admin/events.php">
            <div class="field"><label for="a-q">Поиск</label><input id="a-q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Название или площадка"></div>
            <div class="field"><label for="a-st">Статус</label><select id="a-st" name="status"><option value="">Любой</option>
                <?php foreach ($statusLabels as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="a-w">Время</label><select id="a-w" name="when"><option value="">Все</option>
                <option value="upcoming"<?= $f['when'] === 'upcoming' ? ' selected' : '' ?>>Предстоящие</option><option value="past"<?= $f['when'] === 'past' ? ' selected' : '' ?>>Прошедшие</option></select></div>
            <button class="btn" type="submit">Найти</button>
        </form>
        <p class="muted">Найдено: <?= (int)$res['total'] ?></p>
        <div class="table-wrap">
        <table class="table table-admin">
            <caption class="sr-only">Список событий</caption>
            <thead><tr><th scope="col">ID</th><th scope="col">Событие</th><th scope="col">Дата</th><th scope="col">Статус</th><th scope="col">Продано</th><th scope="col">Действия</th></tr></thead>
            <tbody>
            <?php foreach ($res['items'] as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><a href="/event.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a><br><small class="muted"><?= e($r['category_name']) ?> · <?= e($r['venue_name']) ?></small></td>
                    <td><?= e(fmt_stamp($r['starts_at'])) ?><?= $r['is_past'] ? '<br><span class="badge badge-past static">Прошло</span>' : '' ?></td>
                    <td><span class="status status-<?= $r['status'] === 'published' ? 'ok' : 'cancelled' ?>"><?= e($statusLabels[$r['status']] ?? $r['status']) ?></span></td>
                    <td><?= (int)$r['sold'] ?>/<?= (int)$r['quantity'] ?></td>
                    <td class="row-actions">
                        <a class="btn btn-sm btn-outline" href="/admin/event_form.php?id=<?= (int)$r['id'] ?>">Изменить</a>
                        <?php if ($r['status'] !== 'cancelled'): ?>
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="toggle">
                            <button class="btn btn-sm btn-outline" type="submit"><?= $r['status'] === 'published' ? 'Скрыть' : 'Опубликовать' ?></button></form>
                        <?php if (!$r['is_past']): ?>
                        <form method="post" class="inline-form" data-confirm="Отменить событие и вернуть все заказы?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="cancel">
                            <button class="btn btn-sm btn-outline" type="submit">Отменить</button></form>
                        <?php endif; endif; ?>
                        <form method="post" class="inline-form" data-confirm="Удалить событие безвозвратно?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete">
                            <button class="btn btn-sm btn-danger" type="submit">Удалить</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$res['items']): ?><tr><td colspan="6" class="muted">Ничего не найдено.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
        <?php admin_pagination($res); ?>
    </div>
</section>
<?php
render_footer(['validate.js']);

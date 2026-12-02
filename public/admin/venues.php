<?php
require_once __DIR__ . '/../../src/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');
    $id = int_param(post('id'), 0);
    $name = mb_substr(post('name'), 0, 120);
    $address = mb_substr(post('address'), 0, 200);
    $capRaw = post('capacity');
    $cap = $capRaw === '' ? null : int_param($capRaw, 0);
    try {
        if ($action === 'delete') {
            if (q_val('SELECT 1 FROM events WHERE venue_id = :v LIMIT 1', ['v' => $id])) {
                throw new BookingException('Нельзя удалить площадку, на которой есть события.');
            }
            q('DELETE FROM venues WHERE id = :id', ['id' => $id]);
            flash('success', 'Площадка удалена.');
        } else {
            if (mb_strlen($name) < 2) { throw new BookingException('Название площадки: от 2 символов.'); }
            if ($capRaw !== '' && ($cap === null || $cap < 1 || $cap > 1000000)) { throw new BookingException('Вместимость — положительное число.'); }
            if ($action === 'create') {
                q('INSERT INTO venues (name, address, capacity) VALUES (:n, :a, :c)', ['n' => $name, 'a' => $address !== '' ? $address : null, 'c' => $cap]);
                flash('success', 'Площадка добавлена.');
            } elseif ($action === 'update') {
                q('UPDATE venues SET name = :n, address = :a, capacity = :c WHERE id = :id', ['n' => $name, 'a' => $address !== '' ? $address : null, 'c' => $cap, 'id' => $id]);
                flash('success', 'Площадка обновлена.');
            }
        }
    } catch (BookingException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('error', $ex->getCode() === '23505' ? 'Площадка с таким названием уже существует.' : 'Ошибка базы данных. Попробуйте позже.');
        if ($ex->getCode() !== '23505') { error_log('[eventtix] ' . $ex->getMessage()); }
    }
    redirect('/admin/venues.php');
}

admin_header('Площадки', 'venues');
$venues = venues_all();
?>
<section class="section">
    <div class="container">
        <h1>Площадки</h1>
        <form class="card form-card filter-inline" method="post" action="/admin/venues.php" novalidate data-validate>
            <?= csrf_field() ?><input type="hidden" name="action" value="create">
            <div class="field"><label for="v-name">Название</label><input id="v-name" name="name" required maxlength="120" data-rule="required"><p class="field-error" hidden></p></div>
            <div class="field"><label for="v-addr">Адрес</label><input id="v-addr" name="address" maxlength="200"></div>
            <div class="field"><label for="v-cap">Вместимость</label><input id="v-cap" type="number" name="capacity" min="1"></div>
            <button class="btn" type="submit">Добавить</button>
        </form>
        <div class="table-wrap">
        <table class="table table-admin">
            <caption class="sr-only">Площадки</caption>
            <thead><tr><th scope="col">Название</th><th scope="col">Адрес</th><th scope="col">Вместимость</th><th scope="col">Событий</th><th scope="col">Действия</th></tr></thead>
            <tbody>
            <?php foreach ($venues as $v): $fid = 'vf-' . (int)$v['id']; ?>
                <tr>
                    <td><form id="<?= e($fid) ?>" method="post" action="/admin/venues.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"></form>
                        <input form="<?= e($fid) ?>" name="name" value="<?= e($v['name']) ?>" aria-label="Название" required maxlength="120"></td>
                    <td><input form="<?= e($fid) ?>" name="address" value="<?= e($v['address'] ?? '') ?>" aria-label="Адрес" maxlength="200"></td>
                    <td><input form="<?= e($fid) ?>" type="number" name="capacity" value="<?= e($v['capacity'] ?? '') ?>" min="1" aria-label="Вместимость"></td>
                    <td><?= (int)$v['events_count'] ?></td>
                    <td class="row-actions">
                        <button form="<?= e($fid) ?>" class="btn btn-sm" name="action" value="update" type="submit">Сохранить</button>
                        <button form="<?= e($fid) ?>" class="btn btn-sm btn-danger" name="action" value="delete" type="submit" data-confirm-btn="Удалить площадку?"<?= (int)$v['events_count'] > 0 ? ' disabled title="На площадке есть события"' : '' ?>>Удалить</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</section>
<?php
render_footer(['validate.js']);

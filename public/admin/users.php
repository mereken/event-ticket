<?php
require_once __DIR__ . '/../../src/bootstrap.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = int_param(post('id'), 0);
    $action = post('action');
    try {
        if ($id === (int)$me['id']) { throw new BookingException('Нельзя изменять или удалять собственный аккаунт.'); }
        if ($action === 'update') {
            $role = post('role') === 'admin' ? 'admin' : 'user';
            $active = post('is_active') === '1';
            $n = q('UPDATE users SET role_id = (SELECT id FROM roles WHERE name = :r), is_active = :a WHERE id = :id',
                ['r' => $role, 'a' => $active, 'id' => $id])->rowCount();
            flash($n ? 'success' : 'error', $n ? 'Пользователь обновлён.' : 'Пользователь не найден.');
        } elseif ($action === 'delete') {
            if (q_val("SELECT 1 FROM bookings WHERE user_id = :u AND status = 'confirmed' LIMIT 1", ['u' => $id])) {
                throw new BookingException('У пользователя есть активные заказы — сначала отмените их или деактивируйте аккаунт.');
            }
            q('DELETE FROM users WHERE id = :id', ['id' => $id]);
            flash('success', 'Пользователь удалён.');
        }
    } catch (BookingException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('/admin/users.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

admin_header('Пользователи', 'users');
$res = users_list(get('q'), int_param(get('page', '1'), 1));
?>
<section class="section">
    <div class="container">
        <h1>Пользователи</h1>
        <form class="card form-card filter-inline" method="get" action="/admin/users.php">
            <div class="field"><label for="u-q">Поиск по имени или email</label><input id="u-q" type="search" name="q" value="<?= e(get('q')) ?>"></div>
            <button class="btn" type="submit">Найти</button>
        </form>
        <p class="muted">Найдено: <?= (int)$res['total'] ?></p>
        <div class="table-wrap">
        <table class="table table-admin">
            <caption class="sr-only">Пользователи</caption>
            <thead><tr><th scope="col">Пользователь</th><th scope="col">Заказов</th><th scope="col">Потрачено</th><th scope="col">Роль</th><th scope="col">Активен</th><th scope="col">Действия</th></tr></thead>
            <tbody>
            <?php foreach ($res['items'] as $u): $fid = 'uf-' . (int)$u['id']; $self = (int)$u['id'] === (int)$me['id']; ?>
                <tr>
                    <td><form id="<?= e($fid) ?>" method="post" action="/admin/users.php<?= !empty($_SERVER['QUERY_STRING']) ? '?' . e($_SERVER['QUERY_STRING']) : '' ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"></form>
                        <strong><?= e($u['full_name']) ?></strong><br><small class="muted"><?= e($u['email']) ?></small></td>
                    <td><?= (int)$u['bookings_count'] ?></td>
                    <td><?= e(money($u['spent'])) ?></td>
                    <td><select form="<?= e($fid) ?>" name="role" aria-label="Роль"<?= $self ? ' disabled' : '' ?>>
                        <option value="user"<?= $u['role'] === 'user' ? ' selected' : '' ?>>Пользователь</option>
                        <option value="admin"<?= $u['role'] === 'admin' ? ' selected' : '' ?>>Администратор</option></select></td>
                    <td><input form="<?= e($fid) ?>" type="checkbox" name="is_active" value="1" aria-label="Активен"<?= $u['is_active'] ? ' checked' : '' ?><?= $self ? ' disabled' : '' ?>></td>
                    <td class="row-actions">
                        <?php if ($self): ?><span class="muted small">это вы</span><?php else: ?>
                        <button form="<?= e($fid) ?>" class="btn btn-sm" name="action" value="update" type="submit">Сохранить</button>
                        <button form="<?= e($fid) ?>" class="btn btn-sm btn-danger" name="action" value="delete" type="submit" data-confirm-btn="Удалить пользователя безвозвратно?">Удалить</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php admin_pagination($res); ?>
    </div>
</section>
<?php
render_footer(['validate.js']);

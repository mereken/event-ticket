<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');
    if ($action === 'profile') {
        $name = post('full_name');
        $phoneRaw = post('phone');
        $phone = $phoneRaw === '' ? null : normalize_phone($phoneRaw);
        $errs = [];
        if (!valid_name($name)) { $errs[] = 'Введите имя (2–100 букв).'; }
        if ($phoneRaw !== '' && $phone === null) { $errs[] = 'Телефон в формате +7 700 123 45 67.'; }
        if ($errs) {
            flash('error', implode(' ', $errs));
        } else {
            q('UPDATE users SET full_name = :n, phone = :p WHERE id = :id', ['n' => $name, 'p' => $phone, 'id' => $uid]);
            flash('success', 'Профиль обновлён.');
        }
    } elseif ($action === 'password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $new2 = $_POST['new_password2'] ?? '';
        $hash = (string)q_val('SELECT password_hash FROM users WHERE id = :id', ['id' => $uid]);
        $errs = is_string($new) ? password_errors($new) : ['Введите новый пароль.'];
        if (!is_string($cur) || !password_verify($cur, $hash)) { $errs[] = 'Текущий пароль указан неверно.'; }
        if ($new !== $new2) { $errs[] = 'Новые пароли не совпадают.'; }
        if ($errs) {
            flash('error', implode(' ', $errs));
        } else {
            q('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($new, PASSWORD_DEFAULT), 'id' => $uid]);
            session_regenerate_id(true);
            flash('success', 'Пароль изменён.');
        }
    }
    redirect('/profile.php');
}

$stats = report_user_stats($uid);
render_header('Профиль', 'profile');
?>
<section class="section">
    <div class="container">
        <h1>Профиль</h1>
        <div class="stat-cards">
            <div class="stat"><span class="stat-num"><?= (int)$stats['orders'] ?></span><span class="muted">заказов</span></div>
            <div class="stat"><span class="stat-num"><?= e(money($stats['spent'])) ?></span><span class="muted">потрачено</span></div>
            <div class="stat"><span class="stat-num"><?= (int)$stats['favorites'] ?></span><span class="muted">в избранном</span></div>
            <div class="stat"><span class="stat-num small-num"><?= e($stats['favorite_category'] ?? '—') ?></span><span class="muted">любимая категория</span></div>
        </div>
        <div class="two-col">
            <form class="card form-card" action="/profile.php" method="post" novalidate data-validate>
                <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                <h2 class="h3">Личные данные</h2>
                <div class="field"><label for="pe">Email</label><input id="pe" type="email" value="<?= e($user['email']) ?>" disabled><p class="muted small">Email изменить нельзя — он используется для входа.</p></div>
                <div class="field"><label for="pn">Имя и фамилия</label><input id="pn" type="text" name="full_name" value="<?= e($user['full_name']) ?>" required maxlength="100" data-rule="name"><p class="field-error" hidden></p></div>
                <div class="field"><label for="pp">Телефон</label><input id="pp" type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="+7 700 123 45 67" data-rule="phone-optional"><p class="field-error" hidden></p></div>
                <button class="btn" type="submit">Сохранить</button>
            </form>
            <form class="card form-card" action="/profile.php" method="post" novalidate data-validate>
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <h2 class="h3">Смена пароля</h2>
                <div class="field"><label for="cp">Текущий пароль</label><input id="cp" type="password" name="current_password" required autocomplete="current-password" data-rule="required"><p class="field-error" hidden></p></div>
                <div class="field"><label for="np">Новый пароль</label><input id="np" type="password" name="new_password" required minlength="8" autocomplete="new-password" data-rule="password"><p class="field-error" hidden></p></div>
                <div class="field"><label for="np2">Повторите новый пароль</label><input id="np2" type="password" name="new_password2" required autocomplete="new-password" data-rule="match:new_password"><p class="field-error" hidden></p></div>
                <button class="btn" type="submit">Изменить пароль</button>
            </form>
        </div>
        <p class="muted small">Аккаунт создан: <?= e(fmt_date($user['created_at'])) ?> · Роль: <?= $user['role'] === 'admin' ? 'администратор' : 'пользователь' ?></p>
    </div>
</section>
<?php
render_footer(['validate.js']);

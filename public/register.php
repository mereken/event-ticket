<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (current_user()) { redirect('/'); }
$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null, '/');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $data = ['full_name' => post('full_name'), 'email' => post('email'), 'phone' => post('phone')];
    if (!is_string($password) || !is_string($password2)) { $password = $password2 = ''; }
    if ($password !== $password2) {
        $errors['password2'] = 'Пароли не совпадают.';
    }
    [$id, $regErrors] = register_user($data['full_name'], $data['email'], $data['phone'], $password);
    $errors = array_merge($regErrors, $errors);
    if (!$errors && $id) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        clear_old();
        flash('success', 'Аккаунт создан. Добро пожаловать в Билетон!');
        redirect($next);
    }
    keep_old($data);
}

render_header('Регистрация', 'register');
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error" role="alert">' . e($errors[$k]) . '</p>' : '<p class="field-error" hidden></p>';
?>
<section class="section">
    <div class="container narrow">
        <div class="card form-card auth-card">
            <h1>Регистрация</h1>
            <form action="/register.php" method="post" novalidate data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="field">
                    <label for="full_name">Имя и фамилия</label>
                    <input id="full_name" type="text" name="full_name" value="<?= old('full_name') ?>" required maxlength="100" autocomplete="name" data-rule="name">
                    <?= $err('full_name') ?>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="<?= old('email') ?>" required maxlength="190" autocomplete="email" data-rule="email">
                    <?= $err('email') ?>
                </div>
                <div class="field">
                    <label for="phone">Телефон <span class="muted">(необязательно)</span></label>
                    <input id="phone" type="tel" name="phone" value="<?= old('phone') ?>" placeholder="+7 700 123 45 67" autocomplete="tel" data-rule="phone-optional">
                    <?= $err('phone') ?>
                </div>
                <div class="field">
                    <label for="password">Пароль</label>
                    <div class="pw-wrap">
                        <input id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" data-rule="password" aria-describedby="pw-hint">
                        <button type="button" class="pw-toggle" aria-label="Показать пароль" aria-pressed="false"><?= icon('eye') ?></button>
                    </div>
                    <p id="pw-hint" class="muted small">Не менее 8 символов, буквы и цифры. <span id="pw-strength" class="pw-strength"></span></p>
                    <?= $err('password') ?>
                </div>
                <div class="field">
                    <label for="password2">Повторите пароль</label>
                    <input id="password2" type="password" name="password2" required autocomplete="new-password" data-rule="match:password">
                    <?= $err('password2') ?>
                </div>
                <button class="btn btn-block" type="submit">Создать аккаунт</button>
            </form>
            <p class="small muted">Уже есть аккаунт? <a href="/login.php">Войти</a></p>
        </div>
    </div>
</section>
<?php
clear_old();
render_footer(['validate.js']);

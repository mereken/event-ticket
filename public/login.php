<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (current_user()) { redirect('/'); }
$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null, '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = post('email');
    $password = $_POST['password'] ?? '';
    if (!valid_email($email) || !is_string($password) || $password === '') {
        flash('error', 'Введите email и пароль.');
        keep_old(['email' => $email]);
        redirect('/login.php?next=' . urlencode($next));
    }
    [$ok, $msg] = attempt_login($email, $password);
    if (!$ok) {
        flash('error', $msg);
        keep_old(['email' => $email]);
        redirect('/login.php?next=' . urlencode($next));
    }
    clear_old();
    $u = current_user();
    flash('success', 'Добро пожаловать, ' . $u['full_name'] . '!');
    redirect($u['role'] === 'admin' && $next === '/' ? '/admin/' : $next);
}

render_header('Вход', 'login');
?>
<section class="section">
    <div class="container narrow">
        <div class="card form-card auth-card">
            <h1>Вход</h1>
            <form action="/login.php" method="post" novalidate data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="<?= old('email') ?>" required autocomplete="email" autofocus data-rule="email">
                    <p class="field-error" hidden></p>
                </div>
                <div class="field">
                    <label for="password">Пароль</label>
                    <div class="pw-wrap">
                        <input id="password" type="password" name="password" required autocomplete="current-password" data-rule="required">
                        <button type="button" class="pw-toggle" aria-label="Показать пароль" aria-pressed="false"><?= icon('eye') ?></button>
                    </div>
                    <p class="field-error" hidden></p>
                </div>
                <button class="btn btn-block" type="submit">Войти</button>
            </form>
            <p class="small"><a href="/forgot.php">Забыли пароль?</a></p>
            <p class="small muted">Нет аккаунта? <a href="/register.php?next=<?= e(urlencode($next)) ?>">Зарегистрируйтесь</a></p>
            <details class="demo-accounts small">
                <summary>Тестовые аккаунты</summary>
                <p>Пользователь: <code>user@example.kz</code> / <code>User12345</code><br>Администратор: <code>admin@example.kz</code> / <code>Admin123!</code></p>
            </details>
        </div>
    </div>
</section>
<?php
clear_old();
render_footer(['validate.js']);

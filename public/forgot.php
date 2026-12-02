<?php
require_once __DIR__ . '/../src/bootstrap.php';

$link = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = post('email');
    if (!valid_email($email)) {
        flash('error', 'Введите корректный email.');
        redirect('/forgot.php');
    }
    $u = q_one('SELECT id FROM users WHERE lower(email) = lower(:e) AND is_active', ['e' => $email]);
    if ($u) {
        $token = bin2hex(random_bytes(32));
        q('UPDATE password_resets SET used = TRUE WHERE user_id = :u AND NOT used', ['u' => $u['id']]);
        q("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:u, :h, LOCALTIMESTAMP + interval '30 minutes')",
            ['u' => $u['id'], 'h' => hash('sha256', $token)]);
        // В учебном проекте почта не настроена: ссылку показываем на странице (DEMO_SHOW_RESET_LINK=1).
        // В боевой системе её нужно отправлять письмом, а не показывать.
        if (env('DEMO_SHOW_RESET_LINK', '1') === '1') {
            $link = '/reset.php?token=' . $token;
        }
    }
    $sent = true;
}

render_header('Восстановление пароля', 'login');
?>
<section class="section">
    <div class="container narrow">
        <div class="card form-card auth-card">
            <h1>Восстановление пароля</h1>
            <?php if (!empty($sent)): ?>
                <p>Если аккаунт с таким email существует, мы отправили на него ссылку для сброса пароля (действует 30 минут).</p>
                <?php if ($link): ?>
                    <div class="alert alert-info"><span>Демо-режим (почта не подключена): <a href="<?= e($link) ?>">перейти к сбросу пароля</a></span></div>
                <?php endif; ?>
                <p><a href="/login.php">← Ко входу</a></p>
            <?php else: ?>
                <form action="/forgot.php" method="post" novalidate data-validate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="email">Email, указанный при регистрации</label>
                        <input id="email" type="email" name="email" required autocomplete="email" data-rule="email">
                        <p class="field-error" hidden></p>
                    </div>
                    <button class="btn btn-block" type="submit">Отправить ссылку</button>
                </form>
                <p class="small"><a href="/login.php">← Ко входу</a></p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php
render_footer(['validate.js']);

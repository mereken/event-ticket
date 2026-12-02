<?php
require_once __DIR__ . '/../src/bootstrap.php';

$token = $_POST['token'] ?? get('token');
$token = is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) ? $token : '';
$row = $token ? q_one('SELECT id, user_id FROM password_resets WHERE token_hash = :h AND NOT used AND expires_at > LOCALTIMESTAMP', ['h' => hash('sha256', $token)]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $row) {
    require_csrf();
    $p1 = $_POST['password'] ?? '';
    $p2 = $_POST['password2'] ?? '';
    $errs = is_string($p1) ? password_errors($p1) : ['Введите пароль.'];
    if ($p1 !== $p2) { $errs[] = 'Пароли не совпадают.'; }
    if ($errs) {
        flash('error', implode(' ', $errs));
        redirect('/reset.php?token=' . $token);
    }
    $pdo = db();
    $pdo->beginTransaction();
    q('UPDATE users SET password_hash = :h WHERE id = :u', ['h' => password_hash($p1, PASSWORD_DEFAULT), 'u' => $row['user_id']]);
    q('UPDATE password_resets SET used = TRUE WHERE id = :id', ['id' => $row['id']]);
    $pdo->commit();
    flash('success', 'Пароль изменён. Войдите с новым паролем.');
    redirect('/login.php');
}

render_header('Новый пароль', 'login');
?>
<section class="section">
    <div class="container narrow">
        <div class="card form-card auth-card">
            <h1>Новый пароль</h1>
            <?php if (!$row): ?>
                <p>Ссылка недействительна или устарела.</p>
                <p><a class="btn" href="/forgot.php">Запросить новую</a></p>
            <?php else: ?>
                <form action="/reset.php" method="post" novalidate data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="field">
                        <label for="password">Новый пароль</label>
                        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" data-rule="password">
                        <p class="field-error" hidden></p>
                    </div>
                    <div class="field">
                        <label for="password2">Повторите пароль</label>
                        <input id="password2" type="password" name="password2" required autocomplete="new-password" data-rule="match:password">
                        <p class="field-error" hidden></p>
                    </div>
                    <button class="btn btn-block" type="submit">Сохранить пароль</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php
render_footer(['validate.js']);

<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$items = user_favorites((int)$user['id']);
render_header('Избранное', 'favorites');
?>
<section class="section">
    <div class="container">
        <h1>Избранное</h1>
        <?php if (!$items): ?>
            <div class="empty"><p><strong>Вы пока ничего не добавили.</strong></p>
                <p class="muted">Нажмите на значок сердца на карточке события, чтобы не потерять его.</p>
                <a class="btn" href="/events.php">Открыть афишу</a></div>
        <?php else: ?>
            <div class="grid grid-3" id="fav-grid"><?php foreach ($items as $ev): render_event_card($ev, true, true); endforeach; ?></div>
        <?php endif; ?>
    </div>
</section>
<?php
render_footer(['favorites.js']);

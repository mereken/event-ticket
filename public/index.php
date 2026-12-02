<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = layout_user();
$uid = $user ? (int)$user['id'] : 0;
$upRes = events_search(['when' => 'upcoming', 'per_page' => 8, 'sort' => 'date_asc'], $uid);
$upcoming = $upRes['items'];
$totalUpcoming = $upRes['total'];
$popular = events_search(['when' => 'upcoming', 'per_page' => 4, 'sort' => 'popular'], $uid)['items'];
$best = report_best_rated();
$posters = array_slice($upcoming, 0, 3);
$catCount = count(categories_all());

render_header('Афиша событий Алматы', 'home');
?>
<section class="hero">
    <div class="hero-bg" aria-hidden="true"></div>
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="hero-kicker">Концерты · театр · спорт · туры</p>
            <h1>Афиша событий Алматы</h1>
            <p class="hero-lead">Найдите событие, выберите места и получите билет за пару минут. Всё в одном месте.</p>
            <form class="hero-search" action="/events.php" method="get" role="search">
                <label class="sr-only" for="hero-q">Название события или площадка</label>
                <input id="hero-q" type="search" name="q" placeholder="Название события или площадка" autocomplete="off">
                <button type="submit" class="btn">Найти</button>
            </form>
            <ul class="hero-facts">
                <li><strong><?= (int)$totalUpcoming ?></strong> <?= e(plural((int)$totalUpcoming, 'событие', 'события', 'событий')) ?> в афише</li>
                <li><strong><?= (int)$catCount ?></strong> <?= e(plural((int)$catCount, 'категория', 'категории', 'категорий')) ?></li>
                <li>Отмена заказа в один клик</li>
            </ul>
        </div>
        <?php if ($posters): ?>
        <div class="hero-posters" aria-hidden="true">
            <?php foreach ($posters as $k => $pe): ?>
                <a class="hero-poster hp-<?= $k + 1 ?>" href="/event.php?id=<?= (int)$pe['id'] ?>" tabindex="-1">
                    <img src="<?= e(image_url($pe['image'], $pe['category_slug'])) ?>" alt="" width="344" height="489">
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>



<section class="section section-grey">
    <div class="container">
        <div class="section-head"><h2>Ближайшие события</h2><a href="/events.php">Вся афиша →</a></div>
        <?php if (!$upcoming): ?>
            <p class="empty">Пока нет предстоящих событий. Загляните позже!</p>
        <?php else: ?>
            <div class="grid"><?php foreach ($upcoming as $ev): render_event_card($ev, true, (bool)$user); endforeach; ?></div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>Популярное сейчас</h2><a href="/events.php?sort=popular">Смотреть все →</a></div>
        <div class="grid"><?php foreach ($popular as $ev): render_event_card($ev, true, (bool)$user); endforeach; ?></div>
    </div>
</section>

<?php if ($best): ?>
<section class="section section-grey">
    <div class="container">
        <h2>Выбор зрителей</h2>
        <p class="muted">События с лучшими оценками посетителей.</p>
        <ol class="best-list">
            <?php foreach ($best as $b): ?>
                <li><a href="/event.php?id=<?= (int)$b['id'] ?>"><?= e($b['title']) ?></a>
                    <span class="muted"><?= e($b['category']) ?></span>
                    <span class="rating"><?= icon('star') ?> <?= e(number_format((float)$b['avg_rating'], 1)) ?> <small class="muted">(<?= (int)$b['reviews'] ?> <?= e(plural((int)$b['reviews'], 'отзыв', 'отзыва', 'отзывов')) ?>)</small></span></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <h2>Как это работает</h2>
        <ol class="steps-3">
            <li><span class="step-num">1</span><strong>Выберите событие</strong><span class="muted">Поиск, категории, даты и цена помогут быстро найти нужное.</span></li>
            <li><span class="step-num">2</span><strong>Выберите билеты</strong><span class="muted">Стандарт или VIP — сумма считается сразу, без сюрпризов.</span></li>
            <li><span class="step-num">3</span><strong>Получите билет</strong><span class="muted">Код заказа появится в разделе «Мои билеты». Отмена — в один клик.</span></li>
        </ol>
    </div>
</section>
<?php
render_footer(['favorites.js']);
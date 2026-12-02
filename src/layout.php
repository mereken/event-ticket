<?php
declare(strict_types=1);

function layout_user(): ?array
{
    try {
        return current_user();
    } catch (Throwable $e) {
        return null;       // страница ошибки не должна падать из-за БД
    }
}

function nav_items(?array $user): array
{
    $items = [
        ['/events.php', 'Афиша', 'events'],
        ['/about.php', 'О сервисе', 'about'],
    ];
    if ($user) {
        $items[] = ['/my_bookings.php', 'Мои билеты', 'bookings'];
        $items[] = ['/favorites.php', 'Избранное', 'favorites'];
    }
    return $items;
}

function render_header(string $title, string $active = '', string $description = 'Билетон — афиша событий Алматы: концерты, театр, стендап, туры. Купите билет онлайн за пару минут.'): void
{
    $user = layout_user();
    $cats = [];
    try { $cats = categories_all(); } catch (Throwable $e) { $cats = []; }
    $flashes = flashes();
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Билетон</title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="/" aria-label="Билетон — на главную">
            <img src="/assets/img/logo.png" alt="Билетон" width="147" height="34">
        </a>
        <form class="header-search" action="/events.php" method="get" role="search">
            <label class="sr-only" for="h-q">Поиск событий</label>
            <input id="h-q" type="search" name="q" placeholder="Найти событие или площадку" value="">
            <button type="submit" aria-label="Найти"><?= icon('search') ?></button>
        </form>
        <button class="burger" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Открыть меню"><?= icon('menu') ?></button>
        <nav id="main-nav" class="main-nav" aria-label="Основная навигация">
            <?php foreach (nav_items($user) as [$href, $label, $key]): ?>
                <a href="<?= e($href) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'admin'): ?><a href="/admin/"<?= $active === 'admin' ? ' class="active" aria-current="page"' : '' ?>>Админ-панель</a><?php endif; ?>
                <a href="/profile.php" class="user-link<?= $active === 'profile' ? ' active' : '' ?>"<?= $active === 'profile' ? ' aria-current="page"' : '' ?>><span class="avatar"><?= icon('user') ?></span><span class="user-name"><?= e(mb_strstr($user['full_name'], ' ', true) ?: $user['full_name']) ?></span></a>
                <form action="/logout.php" method="post" class="inline-form"><?= csrf_field() ?><button type="submit" class="nav-link-btn">Выйти</button></form>
            <?php else: ?>
                <a href="/login.php"<?= $active === 'login' ? ' class="active" aria-current="page"' : '' ?>>Войти</a>
                <a href="/register.php" class="nav-btn">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
    <?php if ($cats && $active !== 'admin'): ?>
    <?php
        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        $selectedCat = $currentPath === '/events.php' ? (string)get('category', '') : '';
    ?>
    <div class="cats-bar">
        <div class="container">
            <nav class="cats" aria-label="Категории событий">
                <a href="/events.php"<?= ($currentPath === '/events.php' && $selectedCat === '') ? ' class="active" aria-current="page"' : '' ?>>Все</a>
                <?php foreach ($cats as $c):
                    $isCatActive = $selectedCat !== '' && $selectedCat === (string)$c['slug'];
                ?>
                    <a href="/events.php?category=<?= e($c['slug']) ?>"<?= $isCatActive ? ' class="active" aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</header>
<main id="main" class="site-main" tabindex="-1">
    <div class="container flash-area" aria-live="polite">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
                <span><?= e($f['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Закрыть">×</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php
}

function render_footer(array $scripts = []): void
{
    ?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <strong class="footer-logo">Билетон</strong>
            <p class="muted">Афиша событий Алматы и онлайн-покупка билетов.</p>
        </div>
        <nav aria-label="Навигация в подвале">
            <a href="/events.php">Афиша</a>
            <a href="/about.php">О сервисе</a>
            <a href="/about.php#refund">Правила возврата</a>
            <a href="/about.php#contacts">Контакты</a>
        </nav>
        <p class="muted small">Учебный проект. События, цены и площадки вымышлены, реальные платежи не принимаются.</p>
    </div>
</footer>
<div id="toasts" class="toasts" aria-live="polite" aria-atomic="false"></div>
<noscript><p class="noscript">Для удобной работы сайта (живой поиск, расчёт стоимости) включите JavaScript.</p></noscript>
<script src="/assets/js/app.js"></script>
<?php foreach ($scripts as $s): ?>
<script src="/assets/js/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

function render_error_page(int $code, string $title, string $text): void
{
    render_header("$title ($code)");
    ?>
    <section class="section">
        <div class="container narrow center">
            <p class="error-code"><?= (int)$code ?></p>
            <h1><?= e($title) ?></h1>
            <p class="muted"><?= e($text) ?></p>
            <p><a class="btn" href="/">На главную</a> <a class="btn btn-outline" href="/events.php">Открыть афишу</a></p>
        </div>
    </section>
    <?php
    render_footer();
}

/** Карточка события (используется на главной, в афише и в избранном). */
function render_event_card(array $ev, bool $showFav = false, bool $isLoggedIn = false): void
{
    $past = !empty($ev['is_past']) || (isset($ev['starts_at']) && strtotime((string)$ev['starts_at']) <= time());
    $soldOut = isset($ev['available']) && (int)$ev['available'] <= 0;
    ?>
    <article class="card event-card" data-event-id="<?= (int)$ev['id'] ?>">
        <a class="card-media" href="/event.php?id=<?= (int)$ev['id'] ?>">
            <img src="<?= e(image_url($ev['image'] ?? null, $ev['category_slug'] ?? '')) ?>" alt="Афиша: <?= e($ev['title']) ?>" loading="lazy" width="344" height="489">
            <span class="badge badge-cat"><?= e($ev['category_name'] ?? '') ?></span>
            <?php if ($past): ?><span class="badge badge-past">Завершено</span>
            <?php elseif ($soldOut): ?><span class="badge badge-sold">Билетов нет</span><?php endif; ?>
        </a>
        <div class="card-body">
            <h3 class="card-title"><a href="/event.php?id=<?= (int)$ev['id'] ?>"><?= e($ev['title']) ?></a></h3>
            <p class="card-meta"><time datetime="<?= e(date('c', strtotime((string)$ev['starts_at']))) ?>"><?= e(fmt_datetime($ev['starts_at'])) ?></time></p>
            <p class="card-meta muted"><?= e($ev['venue_name'] ?? '') ?></p>
            <?php if (isset($ev['sold_total'], $ev['available'])) { render_meter((int)$ev['sold_total'], (int)$ev['available'], $past); } ?>
            <div class="card-foot">
                <span class="price"><?= isset($ev['min_price']) && $ev['min_price'] !== null ? 'от ' . e(money($ev['min_price'])) : '—' ?></span>
                <?php if (!empty($ev['rating'])): ?><span class="rating" title="Средняя оценка"><?= icon('star') ?> <?= e(number_format((float)$ev['rating'], 1)) ?></span><?php endif; ?>
                <?php if ($showFav): ?>
                    <button type="button" class="fav-btn<?= !empty($ev['is_fav']) ? ' is-fav' : '' ?>" data-fav="<?= (int)$ev['id'] ?>"
                            aria-pressed="<?= !empty($ev['is_fav']) ? 'true' : 'false' ?>" aria-label="<?= !empty($ev['is_fav']) ? 'Убрать из избранного' : 'Добавить в избранное' ?>"
                            <?= $isLoggedIn ? '' : 'data-guest="1"' ?>><?= icon('heart') ?></button>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}

/** Пагинация (ссылки сохраняют текущие фильтры). */
function render_pagination(int $page, int $pages): void
{
    if ($pages <= 1) { return; }
    $from = max(1, $page - 2);
    $to = min($pages, $page + 2);
    ?>
    <nav class="pagination" aria-label="Страницы">
        <?php if ($page > 1): ?><a href="<?= e(url_with(['page' => $page - 1])) ?>" rel="prev">← Назад</a><?php endif; ?>
        <?php if ($from > 1): ?><a href="<?= e(url_with(['page' => 1])) ?>">1</a><?php if ($from > 2): ?><span>…</span><?php endif; endif; ?>
        <?php for ($i = $from; $i <= $to; $i++): ?>
            <a href="<?= e(url_with(['page' => $i])) ?>"<?= $i === $page ? ' class="current" aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($to < $pages): ?><?php if ($to < $pages - 1): ?><span>…</span><?php endif; ?><a href="<?= e(url_with(['page' => $pages])) ?>"><?= $pages ?></a><?php endif; ?>
        <?php if ($page < $pages): ?><a href="<?= e(url_with(['page' => $page + 1])) ?>" rel="next">Вперёд →</a><?php endif; ?>
    </nav>
    <?php
}

/** Индикатор заполненности: сколько мест занято и сколько осталось. */
function render_meter(int $sold, int $available, bool $past = false, string $class = ''): void
{
    $total = $sold + max(0, $available);
    if ($total <= 0) { return; }
    $pct = (int)round($sold / $total * 100);
    $level = $pct >= 85 ? 'high' : ($pct >= 60 ? 'mid' : 'low');
    if ($past) {
        $text = 'Продано ' . $sold . ' из ' . $total;
    } elseif ($available <= 0) {
        $text = 'Все билеты проданы';
    } else {
        $text = 'Занято ' . $sold . ' из ' . $total . ' · осталось ' . $available;
    }
    ?>
    <div class="meter-block <?= e($class) ?>">
        <progress class="seat-meter <?= $level ?>" max="<?= $total ?>" value="<?= $sold ?>" aria-label="Заполненность: <?= $pct ?>%"><?= $pct ?>%</progress>
        <p class="meter-text"><?= e($text) ?></p>
    </div>
    <?php
}

/** Кнопка «Назад». $history=true — вернуться на предыдущую страницу (с сохранёнными фильтрами), иначе перейти по ссылке. */
function back_link(string $href, string $label = 'Назад', bool $history = false): string
{
    return '<a class="back-link" href="' . e($href) . '"' . ($history ? ' data-back' : '') . '>' . icon('arrow-left') . '<span>' . e($label) . '</span></a>';
}
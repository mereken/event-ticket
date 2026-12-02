<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = layout_user();
$uid = $user ? (int)$user['id'] : 0;
$id = int_param(get('id'), 0);
$ev = $id > 0 ? event_find($id, $user && $user['role'] === 'admin', $uid) : null;
if (!$ev) {
    http_response_code(404);
    render_error_page(404, 'Событие не найдено', 'Возможно, оно удалено или ссылка введена неверно.');
    exit;
}

$types = ticket_types_for($id);
$reviews = reviews_for($id);
$related = related_events($id, (int)$ev['category_id']);
$available = array_sum(array_map(fn($t) => (int)$t['available'], $types));
$soldTotal = array_sum(array_map(fn($t) => (int)$t['sold'], $types));
$seated = $ev['seat_rows'] !== null;
$canBuy = !$ev['is_past'] && $ev['status'] === 'published' && $available > 0;
$canReview = $uid > 0 && can_review($uid, $id);
$myReview = null;
foreach ($reviews as $r) { if ($uid > 0 && (int)$r['user_id'] === $uid) { $myReview = $r; } }

render_header($ev['title'], 'events', mb_substr($ev['description'], 0, 150));
?>
<section class="section">
    <div class="container">
        <?= back_link('/events.php', 'Назад к афише', true) ?>
        <nav class="breadcrumbs" aria-label="Хлебные крошки">
            <a href="/">Главная</a> / <a href="/events.php">Афиша</a> / <a href="/events.php?category=<?= e($ev['category_slug']) ?>"><?= e($ev['category_name']) ?></a>
        </nav>
        <div class="event-layout">
            <figure class="event-poster">
                <img src="<?= e(image_url($ev['image'], $ev['category_slug'])) ?>" alt="Афиша: <?= e($ev['title']) ?>" width="344" height="489">
            </figure>
            <div class="event-info">
                <div class="badges">
                    <span class="badge badge-cat static"><?= e($ev['category_name']) ?></span>
                    <span class="badge static"><?= e(age_label((int)$ev['age_limit'])) ?></span>
                    <?php if ($ev['status'] !== 'published'): ?><span class="badge badge-sold static"><?= $ev['status'] === 'draft' ? 'Черновик' : 'Отменено' ?></span><?php endif; ?>
                    <?php if ($ev['is_past']): ?><span class="badge badge-past static">Завершено</span><?php endif; ?>
                </div>
                <h1><?= e($ev['title']) ?></h1>
                <?php if ($ev['reviews_count'] > 0): ?>
                    <p class="rating big"><?= icon('star') ?> <?= e(number_format((float)$ev['rating'], 1)) ?> <a href="#reviews" class="muted">(<?= (int)$ev['reviews_count'] ?> <?= e(plural((int)$ev['reviews_count'], 'отзыв', 'отзыва', 'отзывов')) ?>)</a></p>
                <?php endif; ?>
                <dl class="facts">
                    <div><dt>Дата и время</dt><dd><time datetime="<?= e(date('c', strtotime($ev['starts_at']))) ?>"><?= e(fmt_datetime($ev['starts_at'])) ?></time></dd></div>
                    <div><dt>Площадка</dt><dd><?= e($ev['venue_name']) ?><?php if ($ev['venue_address']): ?><br><span class="muted small"><?= e($ev['venue_address']) ?></span><?php endif; ?></dd></div>
                    <div><dt>Возраст</dt><dd><?= e(age_label((int)$ev['age_limit'])) ?></dd></div>
                </dl>
                <?php if ($ev['features']): ?>
                    <ul class="tags"><?php foreach ($ev['features'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
                <p><?= nl2br(e($ev['description'])) ?></p>

                <h2 class="h3">Билеты</h2>
                <table class="table tickets-table" id="tickets-table" data-event-id="<?= (int)$id ?>">
                    <caption class="sr-only">Типы билетов, цены и наличие</caption>
                    <thead><tr><th scope="col">Тип</th><th scope="col">Цена</th><th scope="col">В наличии</th></tr></thead>
                    <tbody>
                    <?php foreach ($types as $t): ?>
                        <tr data-type-id="<?= (int)$t['id'] ?>">
                            <th scope="row"><?= e($t['name']) ?></th>
                            <td><?= e(money($t['price'])) ?></td>
                            <td class="avail"><?= (int)$t['available'] > 0 ? (int)$t['available'] : '<span class="muted">нет</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <?php render_meter($soldTotal, $available, (bool)$ev['is_past'], 'meter-lg'); ?>
                <?php if ($seated && !$ev['is_past']): ?><p class="muted small">Места выбираются на схеме зала при оформлении заказа.</p><?php endif; ?>

                <div class="cta-row">
                    <?php if ($canBuy): ?>
                        <a class="btn btn-lg" href="/booking.php?event_id=<?= (int)$id ?>">Купить билет</a>
                    <?php elseif ($ev['is_past']): ?>
                        <button class="btn btn-lg" type="button" disabled>Событие прошло</button>
                    <?php elseif ($ev['status'] !== 'published'): ?>
                        <button class="btn btn-lg" type="button" disabled>Продажа закрыта</button>
                    <?php else: ?>
                        <button class="btn btn-lg" type="button" disabled>Билеты закончились</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline fav-btn-lg fav-btn<?= $ev['is_fav'] ? ' is-fav' : '' ?>" data-fav="<?= (int)$id ?>"
                            aria-pressed="<?= $ev['is_fav'] ? 'true' : 'false' ?>"<?= $user ? '' : ' data-guest="1"' ?>>
                        <?= icon('heart') ?> <span class="fav-label"><?= $ev['is_fav'] ? 'В избранном' : 'В избранное' ?></span>
                    </button>
                </div>
            </div>
        </div>

        <section id="reviews" class="reviews">
            <h2>Отзывы</h2>
            <?php if ($canReview): ?>
                <form class="card form-card" action="/review.php" method="post" novalidate data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= (int)$id ?>">
                    <h3>Оцените событие</h3>
                    <div class="field">
                        <label for="rv-rating">Оценка</label>
                        <select id="rv-rating" name="rating" required>
                            <option value="">Выберите…</option>
                            <?php foreach ([5 => 'отлично', 4 => 'хорошо', 3 => 'нормально', 2 => 'плохо', 1 => 'ужасно'] as $i => $lbl): ?><option value="<?= $i ?>"><?= $i ?> — <?= e($lbl) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="rv-comment">Комментарий <span class="muted">(необязательно)</span></label>
                        <textarea id="rv-comment" name="comment" rows="3" maxlength="1000"></textarea>
                    </div>
                    <button class="btn" type="submit">Опубликовать отзыв</button>
                </form>
            <?php elseif ($user && $ev['is_past'] && !$myReview): ?>
                <p class="muted">Оставить отзыв могут посетители, купившие билет на это событие.</p>
            <?php endif; ?>
            <?php if (!$reviews): ?>
                <p class="muted">Отзывов пока нет.</p>
            <?php endif; ?>
            <ul class="review-list">
                <?php foreach ($reviews as $r): ?>
                    <li class="review">
                        <div class="review-head">
                            <strong><?= e(mb_strstr($r['full_name'], ' ', true) ?: $r['full_name']) ?></strong>
                            <span class="rating"><?= icon('star') ?> <?= (int)$r['rating'] ?></span>
                            <time class="muted small" datetime="<?= e(date('c', strtotime($r['created_at']))) ?>"><?= e(fmt_date($r['created_at'])) ?></time>
                        </div>
                        <?php if ($r['comment']): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
                        <?php if ($user && ((int)$r['user_id'] === $uid || $user['role'] === 'admin')): ?>
                            <form action="/review.php" method="post" class="inline-form" data-confirm="Удалить отзыв?">
                                <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int)$id ?>">
                                <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete">
                                <button class="link-btn danger" type="submit">Удалить</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <?php if ($related): ?>
            <section class="related">
                <h2>Похожие события</h2>
                <div class="grid"><?php foreach ($related as $r): render_event_card($r); endforeach; ?></div>
            </section>
        <?php endif; ?>
    </div>
</section>
<?php
render_footer(['favorites.js', 'event.js', 'validate.js']);

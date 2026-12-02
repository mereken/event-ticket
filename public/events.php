<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = layout_user();
$uid = $user ? (int)$user['id'] : 0;

$filters = [
    'q'         => mb_substr(get('q'), 0, 80),
    'category'  => get('category'),
    'when'      => in_array(get('when'), ['upcoming', 'past', 'all'], true) ? get('when') : 'upcoming',
    'date_from' => get('date_from'),
    'date_to'   => get('date_to'),
    'price_min' => get('price_min'),
    'price_max' => get('price_max'),
    'available' => get('available') === '1' ? 1 : 0,
    'sort'      => get('sort'),
    'page'      => int_param(get('page', '1'), 1),
];
$res = events_search($filters, $uid);
$cats = categories_all();
$sorts = sort_options();

render_header('Афиша событий', 'events');
?>
<section class="section">
    <div class="container">
        <h1>Афиша событий</h1>
        <div class="catalog">
            <aside class="filters" aria-label="Фильтры">
                <form id="filter-form" action="/events.php" method="get">
                    <div class="field">
                        <label for="f-q">Поиск</label>
                        <input id="f-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Название или площадка" maxlength="80" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="f-cat">Категория</label>
                        <select id="f-cat" name="category">
                            <option value="">Все категории</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= e($c['slug']) ?>"<?= $filters['category'] === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <fieldset class="field">
                        <legend>Когда</legend>
                        <label class="radio"><input type="radio" name="when" value="upcoming"<?= $filters['when'] === 'upcoming' ? ' checked' : '' ?>> Предстоящие</label>
                        <label class="radio"><input type="radio" name="when" value="past"<?= $filters['when'] === 'past' ? ' checked' : '' ?>> Прошедшие</label>
                        <label class="radio"><input type="radio" name="when" value="all"<?= $filters['when'] === 'all' ? ' checked' : '' ?>> Все</label>
                    </fieldset>
                    <div class="field-row">
                        <div class="field"><label for="f-df">С даты</label><input id="f-df" type="date" name="date_from" value="<?= e($filters['date_from']) ?>"></div>
                        <div class="field"><label for="f-dt">По дату</label><input id="f-dt" type="date" name="date_to" value="<?= e($filters['date_to']) ?>"></div>
                    </div>
                    <div class="field-row">
                        <div class="field"><label for="f-pmin">Цена от, ₸</label><input id="f-pmin" type="number" name="price_min" min="0" step="500" value="<?= e($filters['price_min']) ?>"></div>
                        <div class="field"><label for="f-pmax">до, ₸</label><input id="f-pmax" type="number" name="price_max" min="0" step="500" value="<?= e($filters['price_max']) ?>"></div>
                    </div>
                    <label class="check"><input type="checkbox" name="available" value="1"<?= $filters['available'] ? ' checked' : '' ?>> Только с билетами в наличии</label>
                    <div class="field">
                        <label for="f-sort">Сортировка</label>
                        <select id="f-sort" name="sort">
                            <?php foreach ($sorts as $k => $label): ?>
                                <option value="<?= e($k) ?>"<?= $res['sort'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn">Применить</button>
                        <a class="btn btn-outline" href="/events.php" id="reset-filters">Сбросить</a>
                    </div>
                </form>
            </aside>

            <div class="results-col">
                <div class="results-head">
                    <p id="results-count" class="muted" aria-live="polite">Найдено: <?= (int)$res['total'] ?> <?= e(plural($res['total'], 'событие', 'события', 'событий')) ?></p>
                    <span id="loader" class="loader" hidden>Загружаем…</span>
                </div>
                <div id="results" class="grid grid-3" data-logged-in="<?= $user ? '1' : '0' ?>">
                    <?php foreach ($res['items'] as $ev): render_event_card($ev, true, (bool)$user); endforeach; ?>
                </div>
                <div id="empty" class="empty"<?= $res['items'] ? ' hidden' : '' ?>>
                    <p><strong>Ничего не найдено.</strong></p>
                    <p class="muted">Попробуйте изменить запрос, расширить диапазон цены или <a href="/events.php">сбросить фильтры</a>.</p>
                </div>
                <div id="error-box" class="alert alert-error" role="alert" hidden>
                    Не удалось загрузить события. <button type="button" class="link-btn" id="retry">Повторить</button>
                </div>
                <div id="pager"><?php render_pagination($res['page'], $res['pages']); ?></div>
            </div>
        </div>
    </div>
</section>
<?php
render_footer(['favorites.js', 'catalog.js']);

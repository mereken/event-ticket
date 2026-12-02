<?php
require_once __DIR__ . '/../../src/bootstrap.php';
require_admin();

$id = int_param(get('id'), 0) ?: null;
$ev = $id ? event_find($id, true) : null;
if ($id && !$ev) {
    http_response_code(404);
    render_error_page(404, 'Событие не найдено', 'Возможно, оно уже удалено.');
    exit;
}

$cats = categories_all();
$venues = venues_all();
$venuesById = [];
foreach ($venues as $v) {
    $venuesById[(int)$v['id']] = $v;
}

$errors = [];
$d = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $feat = array_values(array_filter(array_map(fn($l) => mb_substr(trim($l), 0, 40), preg_split('/\R/u', post('features')) ?: [])));
    $venueId = int_param(post('venue_id'), 0);
    $chosenVenue = $venuesById[$venueId] ?? null;
    $vLayout = $chosenVenue ? normalize_layout_type($chosenVenue['layout_type'] ?? 'none') : 'none';

    $d = [
        'title'       => post('title'),
        'description' => post('description'),
        'category_id' => int_param(post('category_id'), 0),
        'venue_id'    => $venueId,
        'date'        => post('date'),
        'time'        => post('time'),
        'age_limit'   => int_param(post('age_limit'), -1),
        'status'      => post('status'),
        'features'    => array_slice($feat, 0, 6),
        'std_price'   => int_param(post('std_price'), -1),
        'std_qty'     => int_param(post('std_qty'), 0),
        'vip_price'   => int_param(post('vip_price'), -1),
        'vip_qty'     => int_param(post('vip_qty'), 0),
        'seat_rows'     => $chosenVenue && $vLayout !== 'none' ? (int)($chosenVenue['seat_rows'] ?? 0) : 0,
        'seats_per_row' => $chosenVenue && $vLayout !== 'none' ? (int)($chosenVenue['seats_per_row'] ?? 0) : 0,
        'vip_rows'      => $chosenVenue && $vLayout !== 'none' ? (int)($chosenVenue['vip_rows'] ?? 0) : 0,
        'image'         => null,
    ];
    $errors = validate_event_input($d);
    if (!$errors) {
        try {
            $d['image'] = handle_image_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            $savedId = event_save($id, $d);
            flash('success', $id ? 'Событие обновлено.' : 'Событие создано.');
            redirect('/admin/events.php');
        } catch (BookingException $ex) {
            $errors['form'] = $ex->getMessage();
        }
    }
}

if ($d === null) {
    $types = $ev ? array_column(ticket_types_for((int)$id), null, 'name') : [];
    $initVenueId = (int)($ev['venue_id'] ?? ($venues[0]['id'] ?? 0));
    $initVenue = $venuesById[$initVenueId] ?? null;
    $d = [
        'title'         => $ev['title'] ?? '',
        'description'   => $ev['description'] ?? '',
        'category_id'   => (int)($ev['category_id'] ?? ($cats[0]['id'] ?? 0)),
        'venue_id'      => $initVenueId,
        'date'          => $ev ? date('Y-m-d', strtotime($ev['starts_at'])) : date('Y-m-d', strtotime('+14 days')),
        'time'          => $ev ? date('H:i', strtotime($ev['starts_at'])) : '19:00',
        'age_limit'     => (int)($ev['age_limit'] ?? 0),
        'status'        => $ev['status'] ?? 'draft',
        'features'      => $ev['features'] ?? [],
        'std_price'     => (int)($types['Стандарт']['price'] ?? 5000),
        'std_qty'       => (int)($types['Стандарт']['quantity'] ?? 50),
        'vip_price'     => (int)($types['VIP']['price'] ?? 12000),
        'vip_qty'       => (int)($types['VIP']['quantity'] ?? 20),
        'seat_rows'     => (int)($ev['seat_rows'] ?? ($initVenue['seat_rows'] ?? 0)),
        'seats_per_row' => (int)($ev['seats_per_row'] ?? ($initVenue['seats_per_row'] ?? 0)),
        'vip_rows'      => (int)($ev['vip_rows'] ?? ($initVenue['vip_rows'] ?? 0)),
    ];
}

$soldTotal = $id ? (int)q_val('SELECT COALESCE(SUM(sold), 0) FROM ticket_types WHERE event_id = :e', ['e' => $id]) : 0;
$lockLayout = $soldTotal > 0;
$activeVenue = $venuesById[(int)$d['venue_id']] ?? null;
$activeLayout = $activeVenue ? normalize_layout_type($activeVenue['layout_type'] ?? 'none') : 'none';
$activeCap = (int)($activeVenue['capacity'] ?? 0);
$hasSeats = $activeLayout !== 'none';
$layoutLabels = venue_layout_type_labels();
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error" role="alert">' . e($errors[$k]) . '</p>' : '<p class="field-error" hidden></p>';

admin_header($ev ? 'Редактирование события' : 'Новое событие', 'events');
?>
<section class="section">
    <div class="container narrow-lg">
        <?= back_link('/admin/events.php', 'К списку событий') ?>
        <h1><?= $ev ? 'Редактирование события' : 'Новое событие' ?></h1>
        <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><span><?= e($errors['form']) ?></span></div><?php endif; ?>
        <?php if ($ev && $ev['status'] === 'cancelled'): ?><div class="alert alert-info"><span>Событие отменено организатором: продажа закрыта.</span></div><?php endif; ?>
        <form class="card form-card" method="post" enctype="multipart/form-data" novalidate data-validate action="/admin/event_form.php<?= $id ? '?id=' . (int)$id : '' ?>">
            <?= csrf_field() ?>
            <div class="field"><label for="title">Название</label><input id="title" name="title" value="<?= e($d['title']) ?>" required maxlength="160" data-rule="required"><?= $err('title') ?></div>
            <div class="field-row">
                <div class="field"><label for="category_id">Категория</label><select id="category_id" name="category_id" required data-rule="required">
                    <option value="">Выберите…</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $d['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= $err('category_id') ?></div>
                <div class="field"><label for="venue_id">Площадка (зал / схема)</label><select id="venue_id" name="venue_id" required data-rule="required"<?= $lockLayout ? ' disabled' : '' ?>>
                    <option value="">Выберите…</option>
                    <?php foreach ($venues as $v):
                        $vLayout = normalize_layout_type($v['layout_type'] ?? 'none');
                        $vCap = (int)$v['capacity'];
                        $vRows = (int)($v['seat_rows'] ?? 0);
                        $vPer = (int)($v['seats_per_row'] ?? 0);
                        $vVip = (int)($v['vip_rows'] ?? 0);
                    ?>
                        <option value="<?= (int)$v['id'] ?>"
                                data-layout="<?= e($vLayout) ?>"
                                data-capacity="<?= $vCap ?>"
                                data-rows="<?= $vRows ?>"
                                data-per-row="<?= $vPer ?>"
                                data-vip-rows="<?= $vVip ?>"
                                <?= $d['venue_id'] === (int)$v['id'] ? ' selected' : '' ?>>
                            <?= e($v['name']) ?> — <?= e($layoutLabels[$vLayout]) ?> (до <?= $vCap ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($lockLayout): ?><input type="hidden" name="venue_id" value="<?= (int)$d['venue_id'] ?>"><?php endif; ?>
                <?= $err('venue_id') ?></div>
            </div>
            <p class="muted small" id="venue-layout-info"></p>
            <div class="field-row">
                <div class="field"><label for="date">Дата</label><input id="date" type="date" name="date" value="<?= e($d['date']) ?>" required data-rule="required"><?= $err('date') ?></div>
                <div class="field"><label for="time">Время</label><input id="time" type="time" name="time" value="<?= e($d['time']) ?>" required data-rule="required"><?= $err('time') ?></div>
                <div class="field"><label for="age_limit">Возраст, от</label><input id="age_limit" type="number" name="age_limit" min="0" max="21" value="<?= e($d['age_limit']) ?>" required><?= $err('age_limit') ?></div>
            </div>
            <div class="field"><label for="description">Описание</label><textarea id="description" name="description" rows="4" required data-rule="required"><?= e($d['description']) ?></textarea><?= $err('description') ?></div>
            <div class="field"><label for="features">Особенности <span class="muted">(по одной в строке, до 6)</span></label><textarea id="features" name="features" rows="3"><?= e(implode("\n", $d['features'])) ?></textarea></div>
            <fieldset class="field"><legend>Цены билетов</legend>
                <div class="field-row">
                    <div class="field"><label for="std_price">«Стандарт», ₸</label><input id="std_price" type="number" name="std_price" min="0" value="<?= e($d['std_price']) ?>" required><?= $err('std_price') ?></div>
                    <div class="field"><label for="vip_price">«VIP», ₸</label><input id="vip_price" type="number" name="vip_price" min="0" value="<?= e($d['vip_price']) ?>" required><?= $err('vip_price') ?></div>
                </div>
            </fieldset>

            <fieldset class="field" id="grp-seating"<?= $hasSeats ? '' : ' hidden' ?> data-group="seating">
                <legend>Схема площадки (задаётся шаблоном зала)</legend>
                <p class="muted small">Количество рядов/столиков/колец и мест берётся из выбранной площадки и не превышает её вместимость.</p>
                <div class="field-row">
                    <div class="field"><label for="seat_rows">Секций / рядов / столов</label><input id="seat_rows" type="number" value="<?= (int)$d['seat_rows'] ?>" readonly></div>
                    <div class="field"><label for="seats_per_row">Мест в секции</label><input id="seats_per_row" type="number" value="<?= (int)$d['seats_per_row'] ?>" readonly></div>
                    <div class="field"><label for="vip_rows">VIP-секций</label><input id="vip_rows" type="number" value="<?= (int)$d['vip_rows'] ?>" readonly></div>
                </div>
                <p class="muted small" id="seat-total">Мест по схеме площадки: <?= (int)$d['seat_rows'] * (int)$d['seats_per_row'] ?></p>
                <?php if ($lockLayout): ?><p class="muted small">Площадку и схему менять нельзя: уже проданы билеты.</p><?php endif; ?>
            </fieldset>

            <fieldset class="field" id="grp-qty"<?= $hasSeats ? ' hidden' : '' ?> data-group="qty">
                <legend>Количество билетов</legend>
                <p class="muted small">Для площадки без нумерованных мест. Сумма билетов не может превышать вместимость площадки (<span id="venue-cap-label"><?= $activeCap ?></span>).</p>
                <div class="field-row">
                    <div class="field"><label for="std_qty">«Стандарт»</label><input id="std_qty" type="number" name="std_qty" min="0" max="<?= max(0, $activeCap) ?>" value="<?= e($d['std_qty']) ?>"><?= $err('std_qty') ?></div>
                    <div class="field"><label for="vip_qty">«VIP»</label><input id="vip_qty" type="number" name="vip_qty" min="0" max="<?= max(0, $activeCap) ?>" value="<?= e($d['vip_qty']) ?>"><?= $err('vip_qty') ?></div>
                </div>
                <p class="muted small">Количество нельзя сделать меньше уже проданного.</p>
            </fieldset>
            <div class="field-row">
                <div class="field"><label for="status">Статус</label><select id="status" name="status">
                    <option value="draft"<?= $d['status'] === 'draft' ? ' selected' : '' ?>>Черновик (скрыто)</option>
                    <option value="published"<?= $d['status'] === 'published' ? ' selected' : '' ?>>Опубликовано</option></select><?= $err('status') ?></div>
                <div class="field"><label for="image">Афиша (JPG/PNG/WebP, до 2 МБ)</label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
            </div>
            <?php if ($ev && $ev['image']): ?><p class="muted small">Текущая афиша: <img class="thumb" src="<?= e(image_url($ev['image'], $ev['category_slug'])) ?>" alt="" width="40" height="56"></p><?php endif; ?>
            <div class="actions"><button class="btn" type="submit">Сохранить</button> <a class="btn btn-outline" href="/admin/events.php">Отмена</a></div>
        </form>
    </div>
</section>
<?php
render_footer(['validate.js', 'admin.js']);
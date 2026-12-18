<?php
require_once __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$eventId = int_param($_SERVER['REQUEST_METHOD'] === 'POST' ? post('event_id') : get('event_id'), 0);
$ev = $eventId > 0 ? event_find($eventId, false, (int)$user['id']) : null;
if (!$ev) {
    http_response_code(404);
    render_error_page(404, 'Событие не найдено', 'Проверьте ссылку или выберите событие в афише.');
    exit;
}
if ($ev['is_past']) {
    flash('error', 'Это событие уже прошло — продажа билетов закрыта.');
    redirect('/event.php?id=' . $eventId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $qty = [];
    $raw = $_POST['qty'] ?? [];
    if (is_array($raw)) {
        foreach ($raw as $typeId => $n) {
            if (filter_var($typeId, FILTER_VALIDATE_INT) === false || filter_var($n, FILTER_VALIDATE_INT) === false) { continue; }
            $qty[(int)$typeId] = (int)$n;
        }
    }
    if (post('terms') !== '1') {
        flash('error', 'Подтвердите согласие с правилами покупки и возврата.');
        keep_old(['phone' => post('phone'), 'method' => post('method')]);
        redirect('/booking.php?event_id=' . $eventId);
    }
    $seatIds = [];
    if (isset($_POST['seats']) && is_array($_POST['seats'])) {
        foreach ($_POST['seats'] as $sid) { $seatIds[] = $sid; }
    }
    try {
        $bookingId = create_booking((int)$user['id'], $eventId, $qty, post('phone'), post('method'), $seatIds);
    } catch (BookingException $ex) {
        flash('error', $ex->getMessage());
        keep_old(['phone' => post('phone'), 'method' => post('method')]);
        redirect('/booking.php?event_id=' . $eventId);
    }
    clear_old();
    flash('success', 'Заказ оформлен! Билеты доступны в разделе «Мои билеты».');
    redirect('/confirmation.php?id=' . $bookingId);
}

$types = ticket_types_for($eventId);
$layoutType = normalize_layout_type($ev['venue_layout_type'] ?? 'none');
$seated = $ev['seat_rows'] !== null;   // то же условие, что в create_booking()
if ($seated && $layoutType === 'none') { $layoutType = 'hall'; }
$typeById = [];
foreach ($types as $t) { $typeById[(int)$t['id']] = $t; }
$rows = [];
if ($seated) {
    foreach (event_seat_map($eventId) as $seat) { $rows[(int)$seat['row_no']][] = $seat; }
}
$phoneDefault =$_SESSION['old']['phone'] ?? ($user['phone'] ?? '');$methodDefault = $_SESSION['old']['method'] ?? 'card';$cannotBuy = !$types || array_sum(array_map(fn($t) => (int)$t['available'],$types)) <= 0;
$soldTotal = array_sum(array_map(fn($t) => (int)$t['sold'],$types));
$availTotal = array_sum(array_map(fn($t) => (int)$t['available'],$types));
clear_old();

render_header('Покупка билетов: ' . $ev['title'], 'events');
?>
<section class="section">
    <div class="container booking-container">
        <?= back_link('/event.php?id=' . (int)$eventId, 'Назад к событию') ?>
        <ol class="stepper" aria-label="Шаги оформления">
            <li class="done">Событие</li><li class="current" aria-current="step">Билеты и оплата</li><li>Готово</li>
        </ol>
        <h1>Покупка билетов</h1>
        <div class="checkout">
            <form id="booking-form" class="checkout-main" action="/booking.php" method="post" novalidate data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= (int)$eventId ?>">

                <?php if ($seated): ?>
                <fieldset class="card form-card" id="tickets" data-event-id="<?= (int)$eventId ?>" data-max="<?= MAX_TICKETS_PER_ORDER ?>" data-mode="seats">
                    <legend>1. Выберите места</legend>
                    <ul class="seat-legend" aria-label="Обозначения">
                        <?php foreach ($types as$t): ?>
                            <li><span class="seat-sample <?= $t['name'] === 'VIP' ? 'vip' : 'std' ?>"></span><?= e($t['name']) ?> — <?= e(money($t['price'])) ?></li>
                        <?php endforeach; ?>
                        <li><span class="seat-sample selected"></span>Ваш выбор</li>
                        <li><span class="seat-sample taken"></span>Занято</li>
                    </ul>
                    <div class="seatmap-wrap" id="seatmap" data-layout="<?= e($layoutType) ?>" role="group" aria-label="Схема зала">
                        <div class="seatmap seatmap-<?= e($layoutType) ?>">
                            <?php if ($layoutType === 'hall'): ?>
                                <div class="stage">Сцена</div>
                                <?php foreach ($rows as $rowNo =>$rowSeats): ?>
                                    <div class="seat-row">
                                        <span class="row-label" aria-hidden="true"><?= (int)$rowNo ?></span>
                                        <?php foreach ($rowSeats as $seat):$tp = $typeById[(int)$seat['ticket_type_id']] ?? null;
                                            $zone = $tp ? $tp['name'] : '';
                                            $cls =$zone === 'VIP' ? 'vip' : 'std';
                                            $label = format_seat_label($layoutType, (int)$rowNo, (int)$seat['seat_no']);
                                            if ($seat['taken']): ?>
                                                <span class="seat taken" title="<?= e($label) ?> — занято" data-seat-id="<?= (int)$seat['id'] ?>"><span><?= (int)$seat['seat_no'] ?></span></span>
                                            <?php else: ?>
                                                <label class="seat <?= $cls ?>" title="<?= e($label . ', ' .$zone . ', ' . money($tp['price'] ?? 0)) ?>" data-seat-id="<?= (int)$seat['id'] ?>">
                                                    <input type="checkbox" name="seats[]" value="<?= (int)$seat['id'] ?>" data-type-id="<?= (int)$seat['ticket_type_id'] ?>" data-price="<?= e($tp['price'] ?? 0) ?>" data-zone="<?= e($zone) ?>" data-label="<?= e($label) ?>" aria-label="<?= e($label . ', ' . $zone . ', ' . money($tp['price'] ?? 0)) ?>">
                                                    <span><?= (int)$seat['seat_no'] ?></span>
                                                </label>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>

                            <?php elseif ($layoutType === 'tables'): ?>
                                <?php
                                $allTableSeats = [];
                                foreach ($rows as $tableNo => $tableSeats) {
                                    foreach (array_values($tableSeats) as $s) {
                                        $s['_group_no'] = (int)$tableNo;
                                        $allTableSeats[] = $s;
                                    }
                                }

                                $counterSeatsCount = min(6, max(0, (int)floor(count($allTableSeats) * 0.12)));
                                $barSeatsCount = min(6, max(0, (int)floor(count($allTableSeats) * 0.12)));
                                $extraCount = $counterSeatsCount + $barSeatsCount;

                                $extraSeats = $extraCount > 0 ? array_slice($allTableSeats, -$extraCount) : [];
                                $counterSeats = array_slice($extraSeats, 0, $counterSeatsCount);
                                $barSeats = array_slice($extraSeats, $counterSeatsCount, $barSeatsCount);

                                $extraIds = [];
                                foreach ($extraSeats as $es) {
                                    $extraIds[(int)$es['id']] = true;
                                }

                                $renderSeatNode = function (array $seat, string $extraClass, string $styleAttr, string $customLabel, int $displayNum) use ($typeById) {
                                    $tp = $typeById[(int)$seat['ticket_type_id']] ?? null;
                                    $zone = $tp ? (string)$tp['name'] : '';
                                    $cls = mb_strtolower($zone) === 'vip' ? 'vip' : 'std';
                                    $stylePart = $styleAttr !== '' ? ' style="' . e($styleAttr) . '"' : '';

                                    if (!empty($seat['taken'])) {
                                        return '<span class="seat taken ' . e($extraClass) . '"' . $stylePart
                                            . ' title="' . e($customLabel) . ' — занято" data-seat-id="' . (int)$seat['id'] . '">'
                                            . '<span>' . (int)$displayNum . '</span></span>';
                                    }
                                    $fullTitle = e($customLabel . ', ' . $zone . ', ' . money($tp['price'] ?? 0));
                                    return '<label class="seat ' . $cls . ' ' . e($extraClass) . '"' . $stylePart
                                        . ' title="' . $fullTitle . '" data-seat-id="' . (int)$seat['id'] . '">'
                                        . '<input type="checkbox" name="seats[]" value="' . (int)$seat['id'] . '"'
                                        . ' data-type-id="' . (int)$seat['ticket_type_id'] . '"'
                                        . ' data-price="' . e($tp['price'] ?? 0) . '"'
                                        . ' data-zone="' . e($zone) . '"'
                                        . ' data-label="' . e($customLabel) . '"'
                                        . ' aria-label="' . $fullTitle . '">'
                                        . '<span>' . (int)$displayNum . '</span></label>';
                                };
                                ?>
                                <div class="lounge-hall">
                                    <div class="lounge-stage">Сцена</div>

                                    <div class="lounge-tables-grid">
                                        <?php foreach ($rows as $tableNo => $tableSeats):
                                            $cleanSeats = [];
                                            foreach (array_values($tableSeats) as $s) {
                                                if (!isset($extraIds[(int)$s['id']])) {
                                                    $cleanSeats[] = $s;
                                                }
                                            }
                                            if (!$cleanSeats) {
                                                continue;
                                            }
                                            $cnt = count($cleanSeats);
                                            // Радиус в пикселях внутри контейнера 180x180px
                                            $radiusPx = $cnt <= 4 ? 54 : ($cnt <= 6 ? 60 : 66);
                                        ?>
                                            <div class="lounge-table-unit">
                                                <div class="lounge-table-ring">
                                                    <div class="lounge-table-disc">Стол <?= (int)$tableNo ?></div>
                                                    <?php foreach ($cleanSeats as $idx => $seat):
                                                        $seatNum = $idx + 1;
                                                        $label = 'Стол ' . (int)$tableNo . ', место ' . $seatNum;
                                                        $extraCls = 'lounge-orbit-seat table-count-' . (int)$cnt . ' seat-pos-' . (int)$idx;
                                                        echo $renderSeatNode($seat, $extraCls, '', $label, $seatNum);
                                                    endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="lounge-extras">
                                        <div class="lounge-counter-group">
                                            <div class="lounge-counter" aria-hidden="true">Стойка</div>
                                            <div class="lounge-counter-seats">
                                                <?php foreach ($counterSeats as $i => $seat):
                                                    $num = $i + 1;
                                                    echo $renderSeatNode($seat, 'lounge-bar-seat', '', 'Стойка, место ' . $num, $num);
                                                endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="lounge-bar-group">
                                            <div class="lounge-bar-seats">
                                                <?php foreach ($barSeats as $i => $seat):
                                                    $num = $i + 1;
                                                    echo $renderSeatNode($seat, 'lounge-bar-seat', '', 'Бар, место ' . $num, $num);
                                                endforeach; ?>
                                            </div>
                                            <div class="lounge-bar" aria-hidden="true">Бар</div>
                                        </div>
                                    </div>
                                </div>

                            <?php elseif ($layoutType === 'arena'): ?>
                                <?php
                                $vipType = null;
                                $stdType = null;
                                foreach ($typeById as $tt) {
                                    $lowerName = mb_strtolower((string)($tt['name'] ?? ''));
                                    if ($lowerName === 'vip' && !$vipType) {
                                        $vipType = $tt;
                                    }
                                    if ($lowerName !== 'vip' && !$stdType) {
                                        $stdType = $tt;
                                    }
                                }

                                $flatSeats = [];
                                foreach ($rows as $ringNo => $ringSeats) {
                                    foreach ($ringSeats as $s) {
                                        $s['_ring'] = (int)$ringNo;
                                        $flatSeats[] = $s;
                                    }
                                }
                                $totalSeats = count($flatSeats);
                                $topCount = (int)ceil($totalSeats * 0.25);
                                $bottomCount = (int)ceil($totalSeats * 0.25);
                                $leftCount = (int)floor(($totalSeats - $topCount - $bottomCount) / 2);

                                $topSeats = array_slice($flatSeats, 0, $topCount);
                                $rightSeats = array_slice($flatSeats, $topCount, max(0, $totalSeats - $topCount - $bottomCount - $leftCount));
                                $bottomSeats = array_slice($flatSeats, $topCount + count($rightSeats), $bottomCount);
                                $leftSeats = array_slice($flatSeats, $topCount + count($rightSeats) + count($bottomSeats));

                                $renderArenaSeat = function ($seat, string $mode) use ($typeById, $layoutType, $vipType, $stdType) {
                                    $origType = $typeById[(int)$seat['ticket_type_id']] ?? null;
                                    $isOrigVip = $origType && mb_strtolower((string)($origType['name'] ?? '')) === 'vip';

                                    if ($mode === 'force_vip') {
                                        $tp = $vipType ?: $origType;
                                    } elseif ($mode === 'downgrade_vip') {
                                        $tp = $isOrigVip ? ($stdType ?: $origType) : $origType;
                                    } else {
                                        $tp = $origType;
                                    }

                                    $zone = $tp ? (string)$tp['name'] : '';
                                    $cls = (mb_strtolower($zone) === 'vip') ? 'vip' : 'std';
                                    $typeId = $tp ? (int)$tp['id'] : (int)$seat['ticket_type_id'];
                                    $price = $tp ? ($tp['price'] ?? 0) : 0;
                                    $label = format_seat_label($layoutType, (int)$seat['_ring'], (int)$seat['seat_no']);

                                    if ($seat['taken']) {
                                        return '<span class="seat taken rink-seat" title="' . e($label) . ' — занято" data-seat-id="' . (int)$seat['id'] . '"><span>' . (int)$seat['seat_no'] . '</span></span>';
                                    }
                                    $fullTitle = e($label . ', ' . $zone . ', ' . money($price));
                                    return '<label class="seat ' . $cls . ' rink-seat" title="' . $fullTitle . '" data-seat-id="' . (int)$seat['id'] . '">'
                                        . '<input type="checkbox" name="seats[]" value="' . (int)$seat['id'] . '"'
                                        . ' data-type-id="' . $typeId . '"'
                                        . ' data-price="' . e($price) . '"'
                                        . ' data-zone="' . e($zone) . '"'
                                        . ' data-label="' . e($label) . '"'
                                        . ' aria-label="' . $fullTitle . '">'
                                        . '<span>' . (int)$seat['seat_no'] . '</span></label>';
                                };
                                ?>
                                <div class="rink-arena">
                                    <div class="rink-stand rink-top">
                                        <?php foreach ($topSeats as $st) { echo $renderArenaSeat($st, 'downgrade_vip'); } ?>
                                    </div>
                                    <div class="rink-middle">
                                        <div class="rink-stand rink-side">
                                            <?php foreach ($leftSeats as $st) { echo $renderArenaSeat($st, 'force_vip'); } ?>
                                        </div>
                                        <div class="rink-ice" aria-hidden="true"></div>
                                        <div class="rink-stand rink-side">
                                            <?php foreach ($rightSeats as $st) { echo $renderArenaSeat($st, 'force_vip'); } ?>
                                        </div>
                                    </div>
                                    <div class="rink-stand rink-bottom">
                                        <?php foreach ($bottomSeats as $st) { echo $renderArenaSeat($st, 'normal'); } ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="muted small">Выберите до <?= MAX_TICKETS_PER_ORDER ?> мест. Занятость обновляется автоматически <span id="avail-status" class="loader" hidden>обновляем…</span></p>
                    <p class="field-error" id="err-tickets" role="alert" hidden></p>
                </fieldset>
                <?php else: ?>
                <fieldset class="card form-card" id="tickets" data-event-id="<?= (int)$eventId ?>" data-max="<?= MAX_TICKETS_PER_ORDER ?>" data-mode="qty">
                    <legend>1. Выберите билеты</legend>
                    <?php foreach ($types as$t): $left = (int)$t['available']; ?>
                        <div class="ticket-row" data-type-id="<?= (int)$t['id'] ?>" data-price="<?= e($t['price']) ?>" data-available="<?= $left ?>">
                            <div class="ticket-name">
                                <strong><?= e($t['name']) ?></strong>
                                <span class="muted small avail-label"><?= $left > 0 ? 'Осталось: ' . $left : 'Билеты закончились' ?></span>
                            </div>
                            <div class="ticket-price"><?= e(money($t['price'])) ?></div>
                            <div class="qty" role="group" aria-label="Количество билетов «<?= e($t['name']) ?>»">
                                <button type="button" class="qty-btn" data-step="-1" aria-label="Уменьшить"<?= $left <= 0 ? ' disabled' : '' ?>>−</button>
                                <input type="number" name="qty[<?= (int)$t['id'] ?>]" value="0" min="0" max="<?= min($left, MAX_TICKETS_PER_ORDER) ?>" inputmode="numeric" aria-label="Количество «<?= e($t['name']) ?>»"<?= $left <= 0 ? ' disabled' : '' ?>>
                                <button type="button" class="qty-btn" data-step="1" aria-label="Увеличить"<?= $left <= 0 ? ' disabled' : '' ?>>+</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <p class="muted small">В одном заказе — до <?= MAX_TICKETS_PER_ORDER ?> билетов. Наличие обновляется автоматически <span id="avail-status" class="loader" hidden>обновляем…</span></p>
                    <p class="field-error" id="err-tickets" role="alert" hidden></p>
                </fieldset>
                <?php endif; ?>

                <fieldset class="card form-card">
                    <legend>2. Контакты и оплата</legend>
                    <div class="field">
                        <label for="phone">Телефон для связи</label>
                        <input id="phone" type="tel" name="phone" value="<?= e($phoneDefault) ?>" placeholder="+7 700 123 45 67" required autocomplete="tel" data-rule="phone">
                        <p class="field-error" hidden></p>
                    </div>
                    <fieldset class="field pay-methods">
                        <legend>Способ оплаты</legend>
                        <label class="radio"><input type="radio" name="method" value="card"<?= $methodDefault === 'card' ? ' checked' : '' ?>> Банковская карта</label>
                        <label class="radio"><input type="radio" name="method" value="kaspi"<?= $methodDefault === 'kaspi' ? ' checked' : '' ?>> Kaspi</label>
                        <label class="radio"><input type="radio" name="method" value="cash"<?= $methodDefault === 'cash' ? ' checked' : '' ?>> Наличными при получении</label>
                        <p class="muted small">Демонстрационный режим: реальные платежи не списываются.</p>
                    </fieldset>
                    <label class="check"><input type="checkbox" name="terms" value="1" required> Я согласен с <a href="/about.php#refund" target="_blank" rel="noopener">правилами покупки и возврата</a></label>
                    <p class="field-error" hidden></p>
                </fieldset>
            </form>

            <aside class="checkout-summary card" aria-label="Ваш заказ">
                <img src="<?= e(image_url($ev['image'],$ev['category_slug'])) ?>" alt="" width="120" height="170">
                <h2 class="h3"><?= e($ev['title']) ?></h2>
                <p class="muted small"><?= e(fmt_datetime($ev['starts_at'])) ?><br><?= e($ev['venue_name']) ?></p>
                <?php render_meter($soldTotal,$availTotal, false); ?>
                <div class="summary-lines" id="summary-lines" aria-live="polite"><p class="muted small" id="summary-empty">Билеты пока не выбраны</p></div>
                <p class="summary-total">Итого: <strong id="total">0 ₸</strong></p>
                <button type="submit" form="booking-form" class="btn btn-lg btn-block" id="pay-btn"<?= $cannotBuy ? ' disabled' : '' ?>>Подтвердить заказ</button>
                <a href="/event.php?id=<?= (int)$eventId ?>" class="btn btn-outline btn-block">Назад к событию</a>
            </aside>
        </div>
    </div>
</section>
<?php
render_footer(['validate.js', 'booking.js']);
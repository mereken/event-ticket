<?php
declare(strict_types=1);

/* =====================================================================
 * Работа с данными: каталог, события, заказы, отзывы, избранное.
 * Все запросы — подготовленные (PDO), пользовательский ввод никогда
 * не подставляется в SQL напрямую; для сортировки используется белый список.
 * ===================================================================*/

function categories_all(): array
{
    return q_all('SELECT id, slug, name, has_seating FROM categories ORDER BY id');
}

function sort_options(): array
{
    return [
        'date_asc'   => 'Сначала ближайшие',
        'date_desc'  => 'Сначала поздние',
        'price_asc'  => 'Сначала дешёвые',
        'price_desc' => 'Сначала дорогие',
        'popular'    => 'По популярности',
        'rating'     => 'По рейтингу',
        'name'       => 'По названию',
    ];
}

function event_order_sql(string $sort): string
{
    switch ($sort) {
        case 'date_desc':  return 'e.starts_at DESC';
        case 'price_asc':  return 'min_price ASC NULLS LAST, e.starts_at ASC';
        case 'price_desc': return 'min_price DESC NULLS LAST, e.starts_at ASC';
        case 'popular':    return 'sold_total DESC, e.starts_at ASC';
        case 'rating':     return 'rating DESC NULLS LAST, e.starts_at ASC';
        case 'name':       return 'e.title ASC';
        default:           return 'e.starts_at ASC';
    }
}

/**
 * Каталог событий: JOIN трёх таблиц + LEFT JOIN билетов, агрегаты, подзапрос рейтинга,
 * фильтры, сортировка и пагинация. Используется и страницей «Афиша», и JSON-эндпоинтом.
 */
function events_search(array $f, int $userId = 0): array
{
    $where = ["e.status = 'published'"];
    $having = [];
    $p = [];

    $when = $f['when'] ?? 'upcoming';
    if ($when === 'upcoming') { $where[] = 'e.starts_at > LOCALTIMESTAMP'; }
    elseif ($when === 'past') { $where[] = 'e.starts_at <= LOCALTIMESTAMP'; }

    $term = trim((string)($f['q'] ?? ''));
    if ($term !== '') {
        $like = '%' . addcslashes(mb_substr($term, 0, 80), '%_\\') . '%';
        $where[] = '(e.title ILIKE :q1 OR v.name ILIKE :q2 OR e.description ILIKE :q3)';
        $p['q1'] = $p['q2'] = $p['q3'] = $like;
    }
    if (!empty($f['category']) && preg_match('/^[a-z]+$/', (string)$f['category'])) {
        $where[] = 'c.slug = :cat';
        $p['cat'] = $f['category'];
    }
    if (!empty($f['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$f['date_from'])) {
        $where[] = 'e.starts_at >= CAST(:df AS date)';
        $p['df'] = $f['date_from'];
    }
    if (!empty($f['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$f['date_to'])) {
        $where[] = 'e.starts_at < CAST(:dt AS date) + 1';
        $p['dt'] = $f['date_to'];
    }
    if (isset($f['price_min']) && $f['price_min'] !== '' && is_numeric($f['price_min'])) {
        $having[] = 'MIN(t.price) >= :pmin';
        $p['pmin'] = max(0, (int)$f['price_min']);
    }
    if (isset($f['price_max']) && $f['price_max'] !== '' && is_numeric($f['price_max'])) {
        $having[] = 'MIN(t.price) <= :pmax';
        $p['pmax'] = max(0, (int)$f['price_max']);
    }
    if (!empty($f['available'])) {
        $having[] = 'COALESCE(SUM(t.quantity - t.sold), 0) > 0';
    }
    $favExpr = 'FALSE';
    if ($userId > 0) {
        $favExpr = 'EXISTS (SELECT 1 FROM favorites fv WHERE fv.event_id = e.id AND fv.user_id = :fuid)';
        $p['fuid'] = $userId;
        if (!empty($f['fav'])) {
            $where[] = 'EXISTS (SELECT 1 FROM favorites fw WHERE fw.event_id = e.id AND fw.user_id = :fuid2)';
            $p['fuid2'] = $userId;
        }
    }

    $inner = "SELECT e.id, e.title, e.starts_at, e.age_limit, e.image,
                     c.slug AS category_slug, c.name AS category_name, v.name AS venue_name,
                     MIN(t.price) AS min_price,
                     COALESCE(SUM(t.quantity - t.sold), 0) AS available,
                     COALESCE(SUM(t.sold), 0) AS sold_total,
                     (e.starts_at <= LOCALTIMESTAMP) AS is_past,
                     (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.event_id = e.id) AS rating,
                     $favExpr AS is_fav
              FROM events e
              JOIN categories c ON c.id = e.category_id
              JOIN venues v ON v.id = e.venue_id
              LEFT JOIN ticket_types t ON t.event_id = e.id
              WHERE " . implode(' AND ', $where) . "
              GROUP BY e.id, c.slug, c.name, v.name"
        . ($having ? ' HAVING ' . implode(' AND ', $having) : '');

    $total = (int)q_val("SELECT COUNT(*) FROM ($inner) x", $p);
    $per = max(1, min(30, (int)($f['per_page'] ?? PER_PAGE)));
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, (int)($f['page'] ?? 1)), $pages);

    $sort = $f['sort'] ?? '';
    if ($sort === '' || !isset(sort_options()[$sort])) {
        $sort = $when === 'past' ? 'date_desc' : 'date_asc';
    }
    $items = q_all($inner . ' ORDER BY ' . event_order_sql($sort) . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p);
    foreach ($items as &$it) {
        $it['available'] = (int)$it['available'];
        $it['sold_total'] = (int)$it['sold_total'];
        $it['min_price'] = $it['min_price'] !== null ? (float)$it['min_price'] : null;
        $it['rating'] = $it['rating'] !== null ? (float)$it['rating'] : null;
    }
    unset($it);
    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $per, 'sort' => $sort];
}

function event_find(int $id, bool $includeHidden = false, int $userId = 0): ?array
{
    $sql = "SELECT e.*, to_json(e.features) AS features_json,
                   c.slug AS category_slug, c.name AS category_name,
                   v.name AS venue_name, v.address AS venue_address,
                   v.layout_type AS venue_layout_type, v.capacity AS venue_capacity,
                   (e.starts_at <= LOCALTIMESTAMP) AS is_past,
                   (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.event_id = e.id) AS rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.event_id = e.id) AS reviews_count,
                   " . ($userId > 0 ? 'EXISTS (SELECT 1 FROM favorites f WHERE f.event_id = e.id AND f.user_id = :uid)' : 'FALSE') . " AS is_fav
            FROM events e
            JOIN categories c ON c.id = e.category_id
            JOIN venues v ON v.id = e.venue_id
            WHERE e.id = :id" . ($includeHidden ? '' : " AND e.status = 'published'");
    $params = ['id' => $id];
    if ($userId > 0) { $params['uid'] = $userId; }
    $ev = q_one($sql, $params);
    if ($ev) {
        $ev['features'] = json_decode((string)$ev['features_json'], true) ?: [];
        $ev['venue_layout_type'] = normalize_layout_type($ev['venue_layout_type'] ?? null);
    }
    return $ev;
}

function ticket_types_for(int $eventId): array
{
    return q_all('SELECT id, name, price, quantity, sold, (quantity - sold) AS available
                  FROM ticket_types WHERE event_id = :e ORDER BY price', ['e' => $eventId]);
}

/** Места зала события: ряд/стол/кольцо, номер, тип билета (зона) и признак «занято». */
function event_seat_map(int $eventId): array
{
    return q_all('SELECT s.id, s.row_no, s.seat_no, s.ticket_type_id, (s.booking_id IS NOT NULL) AS taken
                  FROM event_seats s WHERE s.event_id = :e ORDER BY s.row_no, s.seat_no', ['e' => $eventId]);
}

function reviews_for(int $eventId): array
{
    return q_all('SELECT r.id, r.user_id, r.rating, r.comment, r.created_at, u.full_name
                  FROM reviews r JOIN users u ON u.id = r.user_id
                  WHERE r.event_id = :e ORDER BY r.created_at DESC LIMIT 30', ['e' => $eventId]);
}

/** Отзыв можно оставить, если событие прошло, у пользователя был неотменённый заказ и ещё нет отзыва. */
function can_review(int $userId, int $eventId): bool
{
    return (bool)q_val("SELECT 1 FROM events e
                        WHERE e.id = :e AND e.starts_at <= LOCALTIMESTAMP
                          AND EXISTS (SELECT 1 FROM bookings b WHERE b.event_id = e.id AND b.user_id = :u AND b.status = 'confirmed')
                          AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.event_id = e.id AND r.user_id = :u2)",
        ['e' => $eventId, 'u' => $userId, 'u2' => $userId]);
}

function related_events(int $eventId, int $categoryId, int $limit = 3): array
{
    return q_all("SELECT e.id, e.title, e.starts_at, e.image, c.slug AS category_slug, c.name AS category_name, v.name AS venue_name,
                         (SELECT MIN(price) FROM ticket_types WHERE event_id = e.id) AS min_price,
                         (SELECT COALESCE(SUM(sold), 0) FROM ticket_types WHERE event_id = e.id) AS sold_total,
                         (SELECT COALESCE(SUM(quantity - sold), 0) FROM ticket_types WHERE event_id = e.id) AS available
                  FROM events e JOIN categories c ON c.id = e.category_id JOIN venues v ON v.id = e.venue_id
                  WHERE e.category_id = :c AND e.id <> :e AND e.status = 'published' AND e.starts_at > LOCALTIMESTAMP
                  ORDER BY e.starts_at LIMIT $limit", ['c' => $categoryId, 'e' => $eventId]);
}

function toggle_favorite(int $userId, int $eventId): bool
{
    if (!q_val("SELECT 1 FROM events WHERE id = :e AND status = 'published'", ['e' => $eventId])) {
        throw new BookingException('Событие не найдено.', 404);
    }
    $deleted = q('DELETE FROM favorites WHERE user_id = :u AND event_id = :e', ['u' => $userId, 'e' => $eventId])->rowCount();
    if ($deleted > 0) { return false; }
    q('INSERT INTO favorites (user_id, event_id) VALUES (:u, :e) ON CONFLICT DO NOTHING', ['u' => $userId, 'e' => $eventId]);
    return true;
}

// ------------------------- заказы -------------------------

function user_bookings(int $userId, string $filter = 'all'): array
{
    $cond = '';
    if ($filter === 'upcoming') { $cond = " AND b.status = 'confirmed' AND e.starts_at > LOCALTIMESTAMP"; }
    elseif ($filter === 'past') { $cond = ' AND e.starts_at <= LOCALTIMESTAMP'; }
    elseif ($filter === 'cancelled') { $cond = " AND b.status = 'cancelled'"; }
    $rows = q_all("SELECT b.id, b.code, b.status, b.total, b.created_at, e.id AS event_id, e.title, e.starts_at, e.image,
                         c.slug AS category_slug, v.name AS venue_name, v.layout_type AS venue_layout_type,
                         (b.status = 'confirmed' AND (e.starts_at - LOCALTIMESTAMP) > make_interval(hours => :h)) AS can_cancel,
                         STRING_AGG(tt.name || ' × ' || bi.quantity, ', ' ORDER BY tt.price) AS items,
                         COALESCE(SUM(bi.quantity), 0) AS tickets
                  FROM bookings b
                  JOIN events e ON e.id = b.event_id
                  JOIN categories c ON c.id = e.category_id
                  JOIN venues v ON v.id = e.venue_id
                  LEFT JOIN booking_items bi ON bi.booking_id = b.id
                  LEFT JOIN ticket_types tt ON tt.id = bi.ticket_type_id
                  WHERE b.user_id = :u $cond
                  GROUP BY b.id, e.id, c.slug, v.name, v.layout_type
                  ORDER BY e.starts_at DESC", ['u' => $userId, 'h' => CANCEL_DEADLINE_HOURS]);
    foreach ($rows as &$r) {
        $seatRows = q_all('SELECT row_no, seat_no FROM event_seats WHERE booking_id = :b ORDER BY row_no, seat_no', ['b' => (int)$r['id']]);
        $r['seats'] = $seatRows
            ? implode('; ', array_map(fn($s) => format_seat_label((string)($r['venue_layout_type'] ?? 'hall'), (int)$s['row_no'], (int)$s['seat_no']), $seatRows))
            : null;
    }
    unset($r);
    return $rows;
}

/** Заказ виден только владельцу (или администратору) — защита от IDOR. */
function booking_for_user(int $bookingId, int $userId, bool $admin = false): ?array
{
    $b = q_one("SELECT b.*, e.title, e.starts_at, e.image, e.age_limit,
                       v.name AS venue_name, v.address AS venue_address, v.layout_type AS venue_layout_type,
                       c.slug AS category_slug, u.full_name, u.email, p.method AS pay_method, p.status AS pay_status,
                       (b.status = 'confirmed' AND (e.starts_at - LOCALTIMESTAMP) > make_interval(hours => :h)) AS can_cancel
                FROM bookings b
                JOIN events e ON e.id = b.event_id
                JOIN categories c ON c.id = e.category_id
                JOIN venues v ON v.id = e.venue_id
                JOIN users u ON u.id = b.user_id
                LEFT JOIN payments p ON p.booking_id = b.id
                WHERE b.id = :id" . ($admin ? '' : ' AND b.user_id = :u'),
        $admin ? ['id' => $bookingId, 'h' => CANCEL_DEADLINE_HOURS] : ['id' => $bookingId, 'u' => $userId, 'h' => CANCEL_DEADLINE_HOURS]);
    if ($b) {
        $b['items'] = q_all('SELECT tt.name, bi.quantity, bi.unit_price FROM booking_items bi
                             JOIN ticket_types tt ON tt.id = bi.ticket_type_id WHERE bi.booking_id = :b ORDER BY tt.price', ['b' => $bookingId]);
        $rawSeats = q_all('SELECT s.row_no, s.seat_no, tt.name AS zone FROM event_seats s
                           JOIN ticket_types tt ON tt.id = s.ticket_type_id WHERE s.booking_id = :b ORDER BY s.row_no, s.seat_no', ['b' => $bookingId]);
        $layout = normalize_layout_type($b['venue_layout_type'] ?? 'hall');
        foreach ($rawSeats as &$rs) {
            $rs['label'] = format_seat_label($layout, (int)$rs['row_no'], (int)$rs['seat_no']);
        }
        unset($rs);
        $b['seats'] = $rawSeats;
    }
    return $b;
}

function user_favorites(int $userId): array
{
    return events_search(['when' => 'all', 'fav' => 1, 'per_page' => 30, 'sort' => 'date_asc'], $userId)['items'];
}

// ------------------------- админ: события -------------------------

function admin_events_list(array $f, int $page = 1, int $per = 15): array
{
    $where = ['TRUE']; $p = [];
    $term = trim((string)($f['q'] ?? ''));
    if ($term !== '') {
        $where[] = '(e.title ILIKE :q1 OR v.name ILIKE :q2)';
        $p['q1'] = $p['q2'] = '%' . addcslashes($term, '%_\\') . '%';
    }
    if (in_array($f['status'] ?? '', ['draft', 'published', 'cancelled'], true)) {
        $where[] = 'e.status = :st'; $p['st'] = $f['status'];
    }
    if (($f['when'] ?? '') === 'past') { $where[] = 'e.starts_at <= LOCALTIMESTAMP'; }
    if (($f['when'] ?? '') === 'upcoming') { $where[] = 'e.starts_at > LOCALTIMESTAMP'; }
    $w = implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) FROM events e JOIN venues v ON v.id = e.venue_id WHERE $w", $p);
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    $rows = q_all("SELECT e.id, e.title, e.starts_at, e.status, c.name AS category_name, v.name AS venue_name,
                          (e.starts_at <= LOCALTIMESTAMP) AS is_past,
                          COALESCE(SUM(t.sold), 0) AS sold, COALESCE(SUM(t.quantity), 0) AS quantity
                   FROM events e JOIN categories c ON c.id = e.category_id JOIN venues v ON v.id = e.venue_id
                   LEFT JOIN ticket_types t ON t.event_id = e.id
                   WHERE $w GROUP BY e.id, c.name, v.name
                   ORDER BY e.starts_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
    return ['items' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/** Валидация формы события с учётом выбранной площадки и её вместимости. */
function validate_event_input(array $d): array
{
    $err = [];
    $len = mb_strlen($d['title']);
    if ($len < 3 || $len > 160) { $err['title'] = 'Название: от 3 до 160 символов.'; }
    if (mb_strlen($d['description']) < 10) { $err['description'] = 'Описание: не короче 10 символов.'; }
    $cat = $d['category_id'] > 0 ? q_one('SELECT has_seating FROM categories WHERE id = :i', ['i' => $d['category_id']]) : null;
    if (!$cat) { $err['category_id'] = 'Выберите категорию.'; }

    $venue = $d['venue_id'] > 0 ? venue_find((int)$d['venue_id']) : null;
    if (!$venue) { $err['venue_id'] = 'Выберите площадку.'; }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date']) || !checkdate((int)substr($d['date'], 5, 2), (int)substr($d['date'], 8, 2), (int)substr($d['date'], 0, 4))) {
        $err['date'] = 'Укажите корректную дату.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d['time'])) {
        $err['time'] = 'Время в формате ЧЧ:ММ.';
    }
    if ($d['age_limit'] < 0 || $d['age_limit'] > 21) { $err['age_limit'] = 'Возраст от 0 до 21.'; }
    if (!in_array($d['status'], ['draft', 'published'], true)) { $err['status'] = 'Недопустимый статус.'; }
    foreach (['std' => 'Стандарт', 'vip' => 'VIP'] as $k => $label) {
        if ($d[$k . '_price'] < 0 || $d[$k . '_price'] > 10000000) {
            $err[$k . '_price'] = "Цена «$label»: от 0 до 10 000 000.";
        }
    }

    if ($venue) {
        $cap = (int)$venue['capacity'];
        $layout = normalize_layout_type($venue['layout_type']);
        if ($layout === 'none') {
            $qtySum = max(0, (int)$d['std_qty']) + max(0, (int)$d['vip_qty']);
            foreach (['std' => 'Стандарт', 'vip' => 'VIP'] as $k => $label) {
                if ($d[$k . '_qty'] < 0 || $d[$k . '_qty'] > $cap) {
                    $err[$k . '_qty'] = "Количество «$label»: от 0 до $cap.";
                }
            }
            if ($qtySum < 1) {
                $err['std_qty'] = 'Укажите хотя бы один билет.';
            } elseif ($qtySum > $cap) {
                $err['std_qty'] = "Суммарно билетов ($qtySum) больше вместимости площадки ($cap).";
            }
        } else {
            $totalSeats = (int)$venue['seat_rows'] * (int)$venue['seats_per_row'];
            if ($totalSeats <= 0 || $totalSeats > $cap) {
                $err['venue_id'] = 'Некорректная схема выбранной площадки.';
            }
        }
    }
    return $err;
}

/** Создаёт места зала по схеме: первые $vipRows рядов/столов/колец — VIP, остальные — Стандарт. */
function generate_event_seats(int $eventId, int $rows, int $perRow, int $vipRows): void
{
    q('DELETE FROM event_seats WHERE event_id = :e', ['e' => $eventId]);
    $std = (int)q_val("SELECT id FROM ticket_types WHERE event_id = :e AND name = 'Стандарт'", ['e' => $eventId]);
    $vip = (int)q_val("SELECT id FROM ticket_types WHERE event_id = :e AND name = 'VIP'", ['e' => $eventId]);
    q('INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
       SELECT :e, CASE WHEN r <= :v THEN :vt ELSE :st END, r, n
       FROM generate_series(1, :r) AS r, generate_series(1, :n) AS n',
        ['e' => $eventId, 'v' => $vipRows, 'vt' => $vip, 'st' => $std, 'r' => $rows, 'n' => $perRow]);
}

function event_save(?int $id, array $d): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $venue = venue_find((int)$d['venue_id']);
        if (!$venue) { throw new BookingException('Площадка не найдена.'); }
        $layout = normalize_layout_type($venue['layout_type']);
        $hasSeats = $layout !== 'none';
        $cap = (int)$venue['capacity'];

        $soldTotal = $id ? (int)q_val('SELECT COALESCE(SUM(sold), 0) FROM ticket_types WHERE event_id = :e', ['e' => $id]) : 0;
        $old = $id ? q_one('SELECT venue_id, seat_rows, seats_per_row, vip_rows FROM events WHERE id = :e', ['e' => $id]) : null;
        $wasSeated = $old && $old['seat_rows'] !== null;

        $rows = $hasSeats ? (int)$venue['seat_rows'] : null;
        $perRow = $hasSeats ? (int)$venue['seats_per_row'] : null;
        $vipRows = $hasSeats ? (int)$venue['vip_rows'] : null;

        if ($id && $soldTotal > 0) {
            if ($hasSeats !== $wasSeated) {
                throw new BookingException('Нельзя менять тип продажи (с местами / без мест): уже проданы билеты.');
            }
            if ((int)$old['venue_id'] !== (int)$venue['id']
                || (int)$old['seat_rows'] !== (int)$rows
                || (int)$old['seats_per_row'] !== (int)$perRow
                || (int)$old['vip_rows'] !== (int)$vipRows) {
                throw new BookingException('Площадку и схему зала нельзя менять после начала продаж.');
            }
        }

        if ($hasSeats) {
            $vipCount = min($rows * $perRow, $vipRows * $perRow);
            $stdCount = max(0, ($rows * $perRow) - $vipCount);
            if ($stdCount + $vipCount > $cap) {
                throw new BookingException("Количество мест превышает вместимость площадки ($cap).");
            }
            $d['std_qty'] = $stdCount;
            $d['vip_qty'] = $vipCount;
        } else {
            $qtySum = (int)$d['std_qty'] + (int)$d['vip_qty'];
            if ($qtySum > $cap) {
                throw new BookingException("Суммарное количество билетов ($qtySum) превышает вместимость площадки ($cap).");
            }
        }

        $startsAt = $d['date'] . ' ' . $d['time'] . ':00';
        $features = '{' . implode(',', array_map(fn($f) => '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $f) . '"', $d['features'])) . '}';
        $params = [
            'c'  => $d['category_id'],
            'v'  => $venue['id'],
            't'  => $d['title'],
            'd'  => $d['description'],
            'f'  => $features,
            's'  => $startsAt,
            'a'  => $d['age_limit'],
            'st' => $d['status'],
            'sr' => $rows,
            'sp' => $perRow,
            'vr' => $vipRows,
        ];
        if ($id === null) {
            $params['img'] = $d['image'];
            $id = (int)q_val('INSERT INTO events (category_id, venue_id, title, description, features, starts_at, age_limit, status, image, seat_rows, seats_per_row, vip_rows)
                              VALUES (:c, :v, :t, :d, CAST(:f AS text[]), CAST(:s AS timestamp), :a, :st, :img, :sr, :sp, :vr) RETURNING id', $params);
        } else {
            $img = '';
            if ($d['image'] !== null) { $img = ', image = :img'; $params['img'] = $d['image']; }
            $params['id'] = $id;
            q("UPDATE events SET category_id = :c, venue_id = :v, title = :t, description = :d, features = CAST(:f AS text[]),
                      starts_at = CAST(:s AS timestamp), age_limit = :a, status = :st, seat_rows = :sr, seats_per_row = :sp, vip_rows = :vr $img WHERE id = :id", $params);
        }
        foreach (['std' => 'Стандарт', 'vip' => 'VIP'] as $k => $name) {
            $n = q('INSERT INTO ticket_types (event_id, name, price, quantity) VALUES (:e, :n, :p, :q)
                    ON CONFLICT (event_id, name) DO UPDATE SET price = EXCLUDED.price, quantity = EXCLUDED.quantity
                    WHERE ticket_types.sold <= EXCLUDED.quantity',
                ['e' => $id, 'n' => $name, 'p' => $d[$k . '_price'], 'q' => $d[$k . '_qty']])->rowCount();
            if ($n === 0) {
                throw new BookingException("Нельзя установить количество «$name» меньше уже проданного.");
            }
        }
        if ($hasSeats && $soldTotal === 0) {
            generate_event_seats($id, (int)$rows, (int)$perRow, (int)$vipRows);
        } elseif (!$hasSeats && $wasSeated) {
            q('DELETE FROM event_seats WHERE event_id = :e', ['e' => $id]);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

/** Удаление возможно только для события без заказов; иначе событие нужно отменить. */
function event_delete(int $id): void
{
    if (q_val('SELECT 1 FROM bookings WHERE event_id = :e LIMIT 1', ['e' => $id])) {
        throw new BookingException('У события есть заказы — удалить его нельзя. Отмените событие: заказы будут возвращены.');
    }
    q('DELETE FROM events WHERE id = :id', ['id' => $id]);
}

/** Отмена события: статус «cancelled» и возврат всех подтверждённых заказов. */
function event_cancel(int $id): int
{
    q("UPDATE events SET status = 'cancelled' WHERE id = :id", ['id' => $id]);
    $ids = q_all("SELECT id FROM bookings WHERE event_id = :e AND status = 'confirmed'", ['e' => $id]);
    foreach ($ids as $row) {
        cancel_booking((int)$row['id'], 0, true);
    }
    return count($ids);
}

// ------------------------- админ: площадки, пользователи, заказы -------------------------

function sync_venue_presets(): void
{
    foreach (venue_seed_catalog() as $v) {
        q('INSERT INTO venues (name, city, address, layout_type, capacity, seat_rows, seats_per_row, vip_rows)
           VALUES (:n, :c, :a, :lt, :cap, :r, :pr, :vr)
           ON CONFLICT (name) DO UPDATE SET
               city = EXCLUDED.city,
               address = EXCLUDED.address,
               layout_type = EXCLUDED.layout_type,
               capacity = EXCLUDED.capacity,
               seat_rows = EXCLUDED.seat_rows,
               seats_per_row = EXCLUDED.seats_per_row,
               vip_rows = EXCLUDED.vip_rows', [
            'n'   => $v['name'],
            'c'   => $v['city'],
            'a'   => $v['address'],
            'lt'  => $v['layout_type'],
            'cap' => $v['capacity'],
            'r'   => $v['rows'],
            'pr'  => $v['per_row'],
            'vr'  => $v['vip_rows'],
        ]);
    }
}

function venues_all(): array
{
    sync_venue_presets();
    return q_all('SELECT v.id, v.name, v.city, v.address, v.layout_type, v.capacity,
                         v.seat_rows, v.seats_per_row, v.vip_rows, COUNT(e.id) AS events_count
                  FROM venues v LEFT JOIN events e ON e.venue_id = v.id
                  GROUP BY v.id ORDER BY v.name');
}

function venue_find(int $id): ?array
{
    return q_one('SELECT id, name, city, address, layout_type, capacity, seat_rows, seats_per_row, vip_rows
                  FROM venues WHERE id = :id', ['id' => $id]);
}

function users_list(string $term, int $page, int $per = 20): array
{
    $p = []; $w = 'TRUE';
    if ($term !== '') { $w = '(u.full_name ILIKE :q1 OR u.email ILIKE :q2)'; $p['q1'] = $p['q2'] = '%' . addcslashes($term, '%_\\') . '%'; }
    $total = (int)q_val("SELECT COUNT(*) FROM users u WHERE $w", $p);
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    $rows = q_all("SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at, r.name AS role,
                          COUNT(b.id) FILTER (WHERE b.status = 'confirmed') AS bookings_count,
                          COALESCE(SUM(b.total) FILTER (WHERE b.status = 'confirmed'), 0) AS spent
                   FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN bookings b ON b.user_id = u.id
                   WHERE $w GROUP BY u.id, r.name ORDER BY u.id LIMIT $per OFFSET " . (($page - 1) * $per), $p);
    return ['items' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function admin_bookings_list(array $f, int $page, int $per = 20): array
{
    $p = []; $w = ['TRUE'];
    if (in_array($f['status'] ?? '', ['confirmed', 'cancelled'], true)) { $w[] = 'b.status = :st'; $p['st'] = $f['status']; }
    $term = trim((string)($f['q'] ?? ''));
    if ($term !== '') {
        $w[] = '(b.code ILIKE :q1 OR u.email ILIKE :q2 OR e.title ILIKE :q3)';
        $p['q1'] = $p['q2'] = $p['q3'] = '%' . addcslashes($term, '%_\\') . '%';
    }
    $ws = implode(' AND ', $w);
    $total = (int)q_val("SELECT COUNT(*) FROM bookings b JOIN users u ON u.id = b.user_id JOIN events e ON e.id = b.event_id WHERE $ws", $p);
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    $rows = q_all("SELECT b.id, b.code, b.status, b.total, b.created_at, u.full_name, u.email, e.title, e.starts_at,
                          COALESCE(SUM(bi.quantity), 0) AS tickets
                   FROM bookings b JOIN users u ON u.id = b.user_id JOIN events e ON e.id = b.event_id
                   LEFT JOIN booking_items bi ON bi.booking_id = b.id
                   WHERE $ws GROUP BY b.id, u.id, e.id ORDER BY b.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
    return ['items' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}
<?php
declare(strict_types=1);

/* =====================================================================
 * Аналитические SQL-запросы (раздел «Database and Advanced SQL»).
 * Каждый запрос используется в приложении: админ-панель, главная, профиль.
 * Текст запросов продублирован в docs/queries.sql (генерируется скриптом).
 * ===================================================================*/

function report_range(?string $from, ?string $to): array
{
    $ok = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
    return [
        'from' => $ok($from) ? $from : date('Y-m-d', strtotime('-120 days')),
        'to'   => $ok($to) ? $to : date('Y-m-d', strtotime('+120 days')),
    ];
}

// Q1 — KPI дашборда: несколько скалярных подзапросов + агрегаты (SUM, COUNT)
function report_kpis(): array
{
    return q_one(<<<'SQL'
SELECT
  (SELECT COALESCE(SUM(total), 0) FROM bookings WHERE status = 'confirmed')                     AS revenue,
  (SELECT COUNT(*)                FROM bookings WHERE status = 'confirmed')                     AS bookings,
  (SELECT COALESCE(SUM(bi.quantity), 0) FROM booking_items bi
     JOIN bookings b ON b.id = bi.booking_id AND b.status = 'confirmed')                        AS tickets,
  (SELECT COUNT(*) FROM users WHERE is_active)                                                  AS users,
  (SELECT COUNT(*) FROM events WHERE status = 'published' AND starts_at > LOCALTIMESTAMP)       AS upcoming_events
SQL);
}

// Q2 — выручка и средний чек по категориям: JOIN 4 таблиц + SUM/COUNT(DISTINCT)/MAX + GROUP BY + диапазон дат
function report_revenue_by_category(string $from, string $to): array
{
    return q_all(<<<'SQL'
SELECT c.name AS category,
       COUNT(DISTINCT b.id)          AS orders,
       SUM(bi.quantity)              AS tickets,
       SUM(bi.quantity * bi.unit_price) AS revenue,
       ROUND(SUM(bi.quantity * bi.unit_price) / COUNT(DISTINCT b.id), 0) AS avg_order,
       MAX(b.total)                  AS max_order
FROM categories c
JOIN events e         ON e.category_id = c.id
JOIN bookings b       ON b.event_id = e.id AND b.status = 'confirmed'
JOIN booking_items bi ON bi.booking_id = b.id
WHERE b.created_at >= CAST(:df AS date) AND b.created_at < CAST(:dt AS date) + 1
GROUP BY c.id, c.name
ORDER BY revenue DESC
SQL, ['df' => $from, 'dt' => $to]);
}

// Q3 — заполняемость событий: JOIN + агрегаты + GROUP BY + HAVING + сортировка по нескольким условиям
function report_event_occupancy(int $minPercent = 30): array
{
    return q_all(<<<'SQL'
SELECT e.id, e.title, v.name AS venue, e.starts_at,
       SUM(t.sold) AS sold, SUM(t.quantity) AS quantity,
       ROUND(100.0 * SUM(t.sold) / NULLIF(SUM(t.quantity), 0), 1) AS occupancy,
       SUM(t.sold * t.price) AS revenue
FROM events e
JOIN venues v        ON v.id = e.venue_id
JOIN ticket_types t  ON t.event_id = e.id
WHERE e.status = 'published'
GROUP BY e.id, v.name
HAVING 100.0 * SUM(t.sold) / NULLIF(SUM(t.quantity), 0) >= :p
ORDER BY occupancy DESC, revenue DESC
LIMIT 10
SQL, ['p' => $minPercent]);
}

// Q4 — события без единой продажи: LEFT JOIN + проверка IS NULL (будущие события)
function report_events_without_sales(): array
{
    return q_all(<<<'SQL'
SELECT e.id, e.title, e.starts_at, c.name AS category, v.name AS venue
FROM events e
JOIN categories c ON c.id = e.category_id
JOIN venues v     ON v.id = e.venue_id
LEFT JOIN bookings b ON b.event_id = e.id AND b.status = 'confirmed'
WHERE b.id IS NULL AND e.status = 'published' AND e.starts_at > LOCALTIMESTAMP
ORDER BY e.starts_at
LIMIT 10
SQL);
}

// Q5 — лучшие клиенты: подзапрос в HAVING (тратят больше среднего) + JOIN + SUM/COUNT/MAX
function report_top_customers(): array
{
    return q_all(<<<'SQL'
SELECT u.id, u.full_name, u.email,
       COUNT(b.id)  AS orders,
       SUM(b.total) AS spent,
       MAX(b.created_at) AS last_order
FROM users u
JOIN bookings b ON b.user_id = u.id AND b.status = 'confirmed'
GROUP BY u.id
HAVING SUM(b.total) > (
    SELECT AVG(per_user.total_spent)
    FROM (SELECT SUM(total) AS total_spent FROM bookings WHERE status = 'confirmed' GROUP BY user_id) per_user
)
ORDER BY spent DESC
LIMIT 10
SQL);
}

// Q6 — выручка по месяцам: date_trunc + GROUP BY (отчёт по датам)
function report_revenue_by_month(string $from, string $to): array
{
    return q_all(<<<'SQL'
SELECT to_char(date_trunc('month', b.created_at), 'YYYY-MM') AS month,
       COUNT(*)      AS orders,
       SUM(b.total)  AS revenue
FROM bookings b
WHERE b.status = 'confirmed'
  AND b.created_at >= CAST(:df AS date) AND b.created_at < CAST(:dt AS date) + 1
GROUP BY date_trunc('month', b.created_at)
ORDER BY date_trunc('month', b.created_at)
SQL, ['df' => $from, 'dt' => $to]);
}

// Q7 — лучшие по отзывам: JOIN + AVG/COUNT + GROUP BY + HAVING (минимум 2 отзыва)
function report_best_rated(): array
{
    return q_all(<<<'SQL'
SELECT e.id, e.title, c.name AS category,
       ROUND(AVG(r.rating), 2) AS avg_rating,
       COUNT(r.id)             AS reviews
FROM events e
JOIN categories c ON c.id = e.category_id
JOIN reviews r    ON r.event_id = e.id
GROUP BY e.id, c.name
HAVING COUNT(r.id) >= 2
ORDER BY avg_rating DESC, reviews DESC
LIMIT 5
SQL);
}

// Q8 — доля отмен по категориям: LEFT JOIN + условные агрегаты FILTER
function report_cancellations(): array
{
    return q_all(<<<'SQL'
SELECT c.name AS category,
       COUNT(b.id) AS total_orders,
       COUNT(b.id) FILTER (WHERE b.status = 'cancelled') AS cancelled,
       ROUND(100.0 * COUNT(b.id) FILTER (WHERE b.status = 'cancelled') / NULLIF(COUNT(b.id), 0), 1) AS cancel_rate
FROM categories c
LEFT JOIN events e   ON e.category_id = c.id
LEFT JOIN bookings b ON b.event_id = e.id
GROUP BY c.id, c.name
ORDER BY cancel_rate DESC NULLS LAST, c.name
SQL);
}

// Q9 — нагрузка площадок: 3 таблицы + SUM/AVG + HAVING
function report_venue_load(): array
{
    return q_all(<<<'SQL'
SELECT v.name AS venue,
       COUNT(DISTINCT e.id) AS events,
       SUM(t.sold)          AS sold,
       ROUND(AVG(t.price), 0) AS avg_price,
       SUM(t.sold * t.price)  AS revenue
FROM venues v
JOIN events e       ON e.venue_id = v.id AND e.status = 'published'
JOIN ticket_types t ON t.event_id = e.id
GROUP BY v.id
HAVING SUM(t.sold) > 0
ORDER BY revenue DESC
LIMIT 8
SQL);
}

// Q10 — события ближайших дней с фильтром по нескольким условиям и сортировкой (админ-панель → Обзор)
function report_upcoming_soon(int $days = 7, int $limit = 4): array
{
    return q_all(<<<'SQL'
SELECT e.id, e.title, e.starts_at, e.image, c.slug AS category_slug, c.name AS category_name, v.name AS venue_name,
       MIN(t.price) AS min_price, SUM(t.quantity - t.sold) AS available
FROM events e
JOIN categories c   ON c.id = e.category_id
JOIN venues v       ON v.id = e.venue_id
JOIN ticket_types t ON t.event_id = e.id
WHERE e.status = 'published'
  AND e.starts_at > LOCALTIMESTAMP
  AND e.starts_at < LOCALTIMESTAMP + make_interval(days => :d)
GROUP BY e.id, c.slug, c.name, v.name
HAVING SUM(t.quantity - t.sold) > 0
ORDER BY e.starts_at, min_price
LIMIT :l
SQL, ['d' => $days, 'l' => $limit]);
}

// Q11 — личная статистика в профиле: агрегаты + подзапрос «любимая категория»
function report_user_stats(int $userId): array
{
    return q_one(<<<'SQL'
SELECT
  COUNT(b.id) FILTER (WHERE b.status = 'confirmed')                      AS orders,
  COALESCE(SUM(b.total) FILTER (WHERE b.status = 'confirmed'), 0)        AS spent,
  COUNT(b.id) FILTER (WHERE b.status = 'cancelled')                      AS cancelled,
  (SELECT c.name
     FROM bookings b2 JOIN events e2 ON e2.id = b2.event_id JOIN categories c ON c.id = e2.category_id
    WHERE b2.user_id = :u1 AND b2.status = 'confirmed'
    GROUP BY c.name ORDER BY COUNT(*) DESC, c.name LIMIT 1)             AS favorite_category,
  (SELECT COUNT(*) FROM favorites f WHERE f.user_id = :u2)               AS favorites
FROM bookings b
WHERE b.user_id = :u3
SQL, ['u1' => $userId, 'u2' => $userId, 'u3' => $userId]) ?? ['orders' => 0, 'spent' => 0, 'cancelled' => 0, 'favorite_category' => null, 'favorites' => 0];
}

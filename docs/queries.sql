-- Аналитические SQL-запросы EventTix (PostgreSQL). Текст извлечён из src/reports.php,
-- где каждый запрос используется в приложении (раздел указан в комментарии).
-- Именованные параметры :name подставляются приложением через PDO (prepared statements).

-- Q1. KPI дашборда: несколько скалярных подзапросов + агрегаты (SUM, COUNT)
-- Используется: админ-панель → Обзор
SELECT
  (SELECT COALESCE(SUM(total), 0) FROM bookings WHERE status = 'confirmed')                     AS revenue,
  (SELECT COUNT(*)                FROM bookings WHERE status = 'confirmed')                     AS bookings,
  (SELECT COALESCE(SUM(bi.quantity), 0) FROM booking_items bi
     JOIN bookings b ON b.id = bi.booking_id AND b.status = 'confirmed')                        AS tickets,
  (SELECT COUNT(*) FROM users WHERE is_active)                                                  AS users,
  (SELECT COUNT(*) FROM events WHERE status = 'published' AND starts_at > LOCALTIMESTAMP)       AS upcoming_events;

-- Q2. выручка и средний чек по категориям: JOIN 4 таблиц + SUM/COUNT(DISTINCT)/MAX + GROUP BY + диапазон дат
-- Используется: админ-панель → Отчёты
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
ORDER BY revenue DESC;

-- Q3. заполняемость событий: JOIN + агрегаты + GROUP BY + HAVING + сортировка по нескольким условиям
-- Используется: Обзор и Отчёты (заполняемость)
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
LIMIT 10;

-- Q4. события без единой продажи: LEFT JOIN + проверка IS NULL (будущие события)
-- Используется: Обзор и Отчёты (события без продаж)
SELECT e.id, e.title, e.starts_at, c.name AS category, v.name AS venue
FROM events e
JOIN categories c ON c.id = e.category_id
JOIN venues v     ON v.id = e.venue_id
LEFT JOIN bookings b ON b.event_id = e.id AND b.status = 'confirmed'
WHERE b.id IS NULL AND e.status = 'published' AND e.starts_at > LOCALTIMESTAMP
ORDER BY e.starts_at
LIMIT 10;

-- Q5. лучшие клиенты: подзапрос в HAVING (тратят больше среднего) + JOIN + SUM/COUNT/MAX
-- Используется: Отчёты (лучшие клиенты)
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
LIMIT 10;

-- Q6. выручка по месяцам: date_trunc + GROUP BY (отчёт по датам)
-- Используется: Обзор (график, JSON /api/stats.php) и Отчёты
SELECT to_char(date_trunc('month', b.created_at), 'YYYY-MM') AS month,
       COUNT(*)      AS orders,
       SUM(b.total)  AS revenue
FROM bookings b
WHERE b.status = 'confirmed'
  AND b.created_at >= CAST(:df AS date) AND b.created_at < CAST(:dt AS date) + 1
GROUP BY date_trunc('month', b.created_at)
ORDER BY date_trunc('month', b.created_at);

-- Q7. лучшие по отзывам: JOIN + AVG/COUNT + GROUP BY + HAVING (минимум 2 отзыва)
-- Используется: главная («Выбор зрителей») и Отчёты
SELECT e.id, e.title, c.name AS category,
       ROUND(AVG(r.rating), 2) AS avg_rating,
       COUNT(r.id)             AS reviews
FROM events e
JOIN categories c ON c.id = e.category_id
JOIN reviews r    ON r.event_id = e.id
GROUP BY e.id, c.name
HAVING COUNT(r.id) >= 2
ORDER BY avg_rating DESC, reviews DESC
LIMIT 5;

-- Q8. доля отмен по категориям: LEFT JOIN + условные агрегаты FILTER
-- Используется: Отчёты (отмены)
SELECT c.name AS category,
       COUNT(b.id) AS total_orders,
       COUNT(b.id) FILTER (WHERE b.status = 'cancelled') AS cancelled,
       ROUND(100.0 * COUNT(b.id) FILTER (WHERE b.status = 'cancelled') / NULLIF(COUNT(b.id), 0), 1) AS cancel_rate
FROM categories c
LEFT JOIN events e   ON e.category_id = c.id
LEFT JOIN bookings b ON b.event_id = e.id
GROUP BY c.id, c.name
ORDER BY cancel_rate DESC NULLS LAST, c.name;

-- Q9. нагрузка площадок: 3 таблицы + SUM/AVG + HAVING
-- Используется: Отчёты (площадки)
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
LIMIT 8;

-- Q10. «Скоро»: события ближайших дней с фильтром по нескольким условиям и сортировкой (главная страница)
-- Используется: админ-панель → Обзор («Ближайшие 7 дней»)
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
LIMIT :l;

-- Q11. личная статистика в профиле: агрегаты + подзапрос «любимая категория»
-- Используется: профиль пользователя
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
WHERE b.user_id = :u3;

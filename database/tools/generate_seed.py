#!/usr/bin/env python3
"""Генератор database/seed.sql. Все даты событий считаются от CURRENT_DATE,
поэтому после каждого запуска seed.sql афиша снова «свежая».
Запуск: python3 database/tools/generate_seed.py   (нужен Python < 3.13 из-за модуля crypt)
Исходные данные событий лежат рядом: seed_events.json."""
import json, random, crypt, os

HERE = os.path.dirname(os.path.abspath(__file__))
random.seed(2026)

def q(s):
    return "'" + str(s).replace("'", "''") + "'"

def bcrypt_hash(pw):
    h = crypt.crypt(pw, crypt.mksalt(crypt.METHOD_BLOWFISH, rounds=2**10))
    return h.replace('$2b$', '$2y$', 1)        # формат, который понимает PHP password_verify

CATS = [('concert', 'Концерты', True), ('theatre', 'Театр', True), ('standup', 'StandUp', False), ('family', 'Семья', True),
        ('tours', 'Туры', False), ('sport', 'Спорт', True), ('art', 'Искусство', False), ('entertainment', 'Развлечения', False)]
cat_id = {c[0]: i + 1 for i, c in enumerate(CATS)}
SEATED = {c[0] for c in CATS if c[2]}


def layout(cap):
    """Схема зала по вместимости: (рядов, мест в ряду, рядов VIP). VIP — первые ряды у сцены."""
    per_row = 10 if cap <= 100 else 14 if cap <= 200 else 18 if cap <= 350 else 24
    rows = max(4, round(cap / per_row))
    return rows, per_row, max(1, round(rows * 0.25))

raw = json.load(open(os.path.join(HERE, 'seed_events.json'), encoding='utf-8'))
# [title, cat, description, features, venue, day_offset, time, age, price, vip, capacity]
PAST = [
    ['Рок-фестиваль «Алатау Рок. Прелюдия»', 'concert', 'Разогревающий вечер перед главным фестивалем сезона.', ['Три группы', 'Открытая сцена', 'Фуд-корт'], 'Almaty Arena', -30, '19:00', 12, 12000, 28000, 300, 1],
    ['Джазовый вечер: осенняя сессия', 'concert', 'Камерный джаз и импровизации в тёплой атмосфере.', ['Живой квартет', 'Авторские коктейли', 'Столики'], 'Джаз-клуб «Алатау»', -21, '20:00', 18, 4500, 8000, 70, 2],
    ['Тур на Медеу и Шымбулак', 'tours', 'Однодневная поездка на каток и канатную дорогу.', ['Трансфер', 'Гид', 'Подъём на канатке'], 'пл. Республики', -18, '09:00', 0, 14000, 22000, 40, 24],
    ['Гамлет. Премьера сезона', 'theatre', 'Трагедия Шекспира в современной интерпретации.', ['Премьера', 'Антракт', 'Живая музыка'], 'Театр им. Ауэзова', -14, '18:30', 16, 6500, 14000, 180, 9],
    ['Стендап: осенний бенефис', 'standup', 'Бенефис резидентов клуба с новым материалом.', ['Пять комиков', 'Бар', '18+'], 'Comedy Club Almaty', -10, '21:00', 18, 5000, 10000, 90, 14],
    ['Футбол: Кубок Казахстана', 'sport', 'Матч 1/4 финала Кубка Казахстана по футболу.', ['Фан-зона', 'Трибуны', 'Дерби'], 'Центральный стадион', -7, '18:00', 6, 2000, 6000, 500, 27],
]
events = []   # dict
for n, e in enumerate(raw, 1):
    events.append(dict(id=n, title=e[0], cat=e[1], desc=e[2], feats=e[3], venue=e[4], off=e[5], time=e[6],
                       age=e[7], price=e[8], vip=e[9], cap=e[10], img='event-%d.webp' % n))
for k, e in enumerate(PAST, 31):
    events.append(dict(id=k, title=e[0], cat=e[1], desc=e[2], feats=e[3], venue=e[4], off=e[5], time=e[6],
                       age=e[7], price=e[8], vip=e[9], cap=e[10], img='event-%d.webp' % e[11]))

# площадки
venue_names = []
for e in events:
    if e['venue'] not in venue_names:
        venue_names.append(e['venue'])
venue_id = {v: i + 1 for i, v in enumerate(venue_names)}

USERS = [  # id, role, name, email, phone, password
    (1, 2, 'Администратор Билетона', 'admin@example.kz', '+77000000001', 'Admin123!'),
    (2, 1, 'Тестовый Пользователь', 'user@example.kz', '+77000000002', 'User12345'),
    (3, 1, 'Айгерим Сейтказиева', 'aigerim@example.kz', '+77011112233', 'User12345'),
    (4, 1, 'Данияр Ахметов', 'daniyar@example.kz', '+77022223344', 'User12345'),
    (5, 1, 'Мадина Нурланова', 'madina@example.kz', '+77033334455', 'User12345'),
    (6, 1, 'Ерлан Жумабаев', 'yerlan@example.kz', '+77044445566', 'User12345'),
    (7, 1, 'Алина Ким', 'alina@example.kz', '+77055556677', 'User12345'),
    (8, 1, 'Тимур Беков', 'timur@example.kz', '+77066667788', 'User12345'),
    (9, 1, 'Сания Оспанова', 'saniya@example.kz', '+77077778899', 'User12345'),
    (10, 1, 'Артём Иванов', 'artem@example.kz', '+77088889900', 'User12345'),
]

out = []
w = out.append
w("-- Тестовые данные EventTix. Файл сгенерирован database/tools/generate_seed.py")
w("-- Все даты событий заданы относительно CURRENT_DATE, поэтому данные не «протухают».")
w("-- Для повторного обновления дат без потери заказов: php database/refresh_dates.php")
w("SET client_encoding = 'UTF8';\nSET TIME ZONE 'Asia/Almaty';\n")
w("INSERT INTO roles (id, name) VALUES (1, 'user'), (2, 'admin');")
w("INSERT INTO categories (id, slug, name, has_seating) VALUES\n" + ",\n".join("  (%d, %s, %s, %s)" % (cat_id[c[0]], q(c[0]), q(c[1]), 'TRUE' if c[2] else 'FALSE') for c in CATS) + ";")
cap_by_venue = {}
for e in events:
    cap_by_venue[e['venue']] = max(cap_by_venue.get(e['venue'], 0), e['cap'])
w("INSERT INTO venues (id, name, city, address, capacity) VALUES\n" + ",\n".join(
    "  (%d, %s, 'Алматы', %s, %d)" % (venue_id[v], q(v), q('г. Алматы, ' + v), cap_by_venue[v]) for v in venue_names) + ";")
w("INSERT INTO users (id, role_id, full_name, email, password_hash, phone, created_at) VALUES\n" + ",\n".join(
    "  (%d, %d, %s, %s, %s, %s, now() - interval '%d days')" % (u[0], u[1], q(u[2]), q(u[3]), q(bcrypt_hash(u[5])), q(u[4]), 60 - u[0] * 3) for u in USERS) + ";")

for e in events:
    e['seated'] = e['cat'] in SEATED
    if e['seated']:
        e['rows'], e['per_row'], e['vip_rows'] = layout(e['cap'])
w("INSERT INTO events (id, category_id, venue_id, title, description, features, starts_at, age_limit, image, status, seat_rows, seats_per_row, vip_rows) VALUES\n" + ",\n".join(
    "  (%d, %d, %d, %s, %s, ARRAY[%s]::text[], (CURRENT_DATE + %d) + TIME '%s', %d, %s, 'published', %s, %s, %s)" % (
        e['id'], cat_id[e['cat']], venue_id[e['venue']], q(e['title']), q(e['desc']),
        ",".join(q(f) for f in e['feats']), e['off'], e['time'], e['age'], q('assets/img/events/' + e['img']),
        *((e['rows'], e['per_row'], e['vip_rows']) if e['seated'] else ('NULL', 'NULL', 'NULL'))) for e in events) + ";")

tt = []   # ticket types
for e in events:
    if e['seated']:
        vip_q = e['vip_rows'] * e['per_row']
        std_q = (e['rows'] - e['vip_rows']) * e['per_row']
    else:
        vip_q = max(5, round(e['cap'] * 0.3))
        std_q = e['cap'] - vip_q
    e['std_tt'] = len(tt) + 1; tt.append((len(tt) + 1, e['id'], 'Стандарт', e['price'], std_q))
    e['vip_tt'] = len(tt) + 1; tt.append((len(tt) + 1, e['id'], 'VIP', e['vip'], vip_q))
w("INSERT INTO ticket_types (id, event_id, name, price, quantity, sold) VALUES\n" + ",\n".join(
    "  (%d, %d, %s, %d, %d, 0)" % (t[0], t[1], q(t[2]), t[3], t[4]) for t in tt) + ";")
price_of = {t[0]: t[3] for t in tt}
for e in events:
    if e['seated']:
        w("-- места зала: «%s» (%d рядов × %d мест, первые %d — VIP)\n"
          "INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)\n"
          "SELECT %d, CASE WHEN r <= %d THEN %d ELSE %d END, r, n\n"
          "FROM generate_series(1, %d) AS r, generate_series(1, %d) AS n;" % (
              e['title'].replace("'", ''), e['rows'], e['per_row'], e['vip_rows'], e['id'], e['vip_rows'], e['vip_tt'], e['std_tt'], e['rows'], e['per_row']))
free_seats = {}
for e in events:
    if e['seated']:
        free_seats[e['id']] = {(r, n) for r in range(1, e['rows'] + 1) for n in range(1, e['per_row'] + 1)}
seat_assign = []      # (event_id, row, seat, booking_id)

# заказы
bookings, items, payments, reviews = [], [], [], []
alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'
used_codes = set()
def code():
    while True:
        c = 'BT' + ''.join(random.choice(alphabet) for _ in range(8))
        if c not in used_codes:
            used_codes.add(c); return c
COMMENTS = ['Отличная организация, всё понравилось!', 'Было здорово, обязательно приду ещё.', 'Хорошее событие, но на входе была очередь.',
            'Звук и атмосфера на высоте.', 'Неплохо, ожидал немного большего.', 'Рекомендую друзьям!', 'Очень душевно и профессионально.']
bid = 0
def pick_seats(e, vip, n, take):
    """Подбирает n соседних свободных мест в одном ряду (иначе — случайные)."""
    rows = range(1, e['vip_rows'] + 1) if vip else range(e['vip_rows'] + 1, e['rows'] + 1)
    pool = free_seats[e['id']]
    for _ in range(40):
        r = random.choice(list(rows)); start = random.randint(1, e['per_row'] - n + 1)
        run = [(r, start + k) for k in range(n)]
        if all(x in pool for x in run):
            if take: pool.difference_update(run)
            return run
    cand = [x for x in pool if (x[0] <= e['vip_rows']) == vip]
    if len(cand) < n: return []
    run = random.sample(cand, n)
    if take: pool.difference_update(run)
    return run

def add_booking(uid, ev, status, created_off):
    global bid
    n_std = random.randint(1, 3)
    n_vip = random.randint(1, 2) if random.random() < 0.3 else 0
    seats = []
    if ev['seated']:
        std = pick_seats(ev, False, n_std, status == 'confirmed')
        vip = pick_seats(ev, True, n_vip, status == 'confirmed') if n_vip else []
        if not std:
            return None
        seats = std + vip
        n_std, n_vip = len(std), len(vip)
    bid += 1
    lines = [(ev['std_tt'], n_std)]
    if n_vip:
        lines.append((ev['vip_tt'], n_vip))
    total = sum(price_of[t] * qn for t, qn in lines)
    user = USERS[uid - 1]
    bookings.append((bid, code(), uid, ev['id'], status, total, user[4], created_off))
    for t, qn in lines:
        items.append((bid, t, qn, price_of[t]))
    payments.append((bid, random.choice(['card', 'kaspi', 'card', 'cash']), total, 'refunded' if status == 'cancelled' else 'paid', created_off))
    if status == 'confirmed':
        for (r, n) in seats:
            seat_assign.append((ev['id'], r, n, bid))
    return bid

ordinary = [u[0] for u in USERS if u[1] == 1]
past_events = [e for e in events if e['off'] < 0]
future_events = [e for e in events if e['off'] >= 0]
seen = set()
for e in past_events:                       # 4-6 покупателей на каждое прошедшее событие + отзывы
    for uid in random.sample(ordinary, random.randint(4, 6)):
        made = add_booking(uid, e, 'confirmed', e['off'] - random.randint(3, 15))
        if not made:
            continue
        seen.add((uid, e['id']))
        if random.random() < 0.85:
            reviews.append((uid, e['id'], random.choice([3, 4, 4, 5, 5]), random.choice(COMMENTS), e['off'] + 1))
for uid in ordinary:                        # будущие заказы
    for e in random.sample(future_events, random.randint(3, 5)):
        if (uid, e['id']) in seen: continue
        seen.add((uid, e['id']))
        st = 'cancelled' if random.random() < 0.15 else 'confirmed'
        add_booking(uid, e, st, -random.randint(1, 20))

# защита от нарушения CHECK (sold <= quantity): проверяем до записи файла
_sold = {}
_qty = {t[0]: t[4] for t in tt}
_status = {b[0]: b[4] for b in bookings}
for (b_id, t_id, qn, _p) in items:
    if _status[b_id] == 'confirmed':
        _sold[t_id] = _sold.get(t_id, 0) + qn
for t_id, v in _sold.items():
    assert v <= _qty[t_id], 'перепродажа в сид-данных: тип билета %d (%d > %d)' % (t_id, v, _qty[t_id])

# у событий с местами число занятых мест должно совпадать с проданными билетами
_seat_cnt = {}
for (ev_id, _r, _n, _b) in seat_assign:
    _seat_cnt[ev_id] = _seat_cnt.get(ev_id, 0) + 1
_conf = {}
_ev_of_tt = {t[0]: t[1] for t in tt}
for (b_id, t_id, qn, _p) in items:
    if _status[b_id] == 'confirmed':
        _conf[_ev_of_tt[t_id]] = _conf.get(_ev_of_tt[t_id], 0) + qn
for e in events:
    if e['seated']:
        assert _seat_cnt.get(e['id'], 0) == _conf.get(e['id'], 0), 'места и билеты не совпадают: событие %d' % e['id']

def ts(off):   # метка времени «сегодня + off дней, дневное время»
    return "(CURRENT_DATE + %d) + TIME '%02d:%02d'" % (off, random.randint(9, 21), random.randint(0, 59))

w("INSERT INTO bookings (id, code, user_id, event_id, status, total, phone, created_at, cancelled_at) VALUES\n" + ",\n".join(
    "  (%d, %s, %d, %d, %s, %d, %s, %s, %s)" % (b[0], q(b[1]), b[2], b[3], q(b[4]), b[5], q(b[6]), ts(b[7]),
        ("(CURRENT_DATE + %d) + TIME '12:00'" % (b[7] + 1)) if b[4] == 'cancelled' else 'NULL') for b in bookings) + ";")
if seat_assign:
    w("-- занятые места проданных билетов\nUPDATE event_seats s SET booking_id = v.b\nFROM (VALUES\n" + ",\n".join("  (%d, %d, %d, %d)" % a for a in seat_assign) +
      "\n) AS v(e, r, n, b)\nWHERE s.event_id = v.e AND s.row_no = v.r AND s.seat_no = v.n;")
w("INSERT INTO booking_items (booking_id, ticket_type_id, quantity, unit_price) VALUES\n" + ",\n".join(
    "  (%d, %d, %d, %d)" % i for i in items) + ";")
w("INSERT INTO payments (booking_id, method, amount, status, paid_at) VALUES\n" + ",\n".join(
    "  (%d, %s, %d, %s, %s)" % (p[0], q(p[1]), p[2], q(p[3]), ts(p[4])) for p in payments) + ";")
w("INSERT INTO reviews (user_id, event_id, rating, comment, created_at) VALUES\n" + ",\n".join(
    "  (%d, %d, %d, %s, %s)" % (r[0], r[1], r[2], q(r[3]), ts(r[4])) for r in reviews) + ";")
favs = sorted({(random.choice(ordinary), random.choice(future_events)['id']) for _ in range(25)})
w("INSERT INTO favorites (user_id, event_id) VALUES\n" + ",\n".join("  (%d, %d)" % f for f in favs) + ";")

w("""
-- проданные билеты считаются по подтверждённым заказам (единый источник правды)
UPDATE ticket_types tt SET sold = COALESCE((
    SELECT SUM(bi.quantity) FROM booking_items bi
    JOIN bookings b ON b.id = bi.booking_id AND b.status = 'confirmed'
    WHERE bi.ticket_type_id = tt.id), 0);

-- синхронизация последовательностей после вставки с явными id
SELECT setval(pg_get_serial_sequence('roles', 'id'),        (SELECT max(id) FROM roles));
SELECT setval(pg_get_serial_sequence('categories', 'id'),   (SELECT max(id) FROM categories));
SELECT setval(pg_get_serial_sequence('venues', 'id'),       (SELECT max(id) FROM venues));
SELECT setval(pg_get_serial_sequence('users', 'id'),        (SELECT max(id) FROM users));
SELECT setval(pg_get_serial_sequence('events', 'id'),       (SELECT max(id) FROM events));
SELECT setval(pg_get_serial_sequence('ticket_types', 'id'), (SELECT max(id) FROM ticket_types));
SELECT setval(pg_get_serial_sequence('bookings', 'id'),     (SELECT max(id) FROM bookings));
""")
open(os.path.join(HERE, '..', 'seed.sql'), 'w', encoding='utf-8').write("\n".join(out))
print('events', len(events), 'bookings', len(bookings), 'reviews', len(reviews), 'seats', sum(e['rows']*e['per_row'] for e in events if e['seated']), 'taken', len(seat_assign))

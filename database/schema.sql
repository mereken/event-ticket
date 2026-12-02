-- EventTix / Билетон — схема PostgreSQL 14+
-- Применение: psql "$DATABASE_URL" -f database/schema.sql   (или php database/migrate.php)
SET client_encoding = 'UTF8';

DROP TABLE IF EXISTS password_resets, favorites, reviews, payments, booking_items, event_seats, bookings,
                     ticket_types, events, venues, categories, users, roles CASCADE;

CREATE TABLE roles (
    id   SMALLSERIAL PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE CHECK (name IN ('user', 'admin'))
);

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    role_id       SMALLINT     NOT NULL REFERENCES roles(id),
    full_name     VARCHAR(100) NOT NULL CHECK (char_length(trim(full_name)) >= 2),
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone         VARCHAR(20),
    is_active     BOOLEAN      NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMP    NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX users_email_lower_uq ON users (lower(email));

CREATE TABLE categories (
    id   SMALLSERIAL PRIMARY KEY,
    slug VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(50) NOT NULL UNIQUE,
    has_seating BOOLEAN NOT NULL DEFAULT FALSE      -- в категории бывают нумерованные места (концерты, театр, спорт)
);

CREATE TABLE venues (
    id          SERIAL PRIMARY KEY,
    name        VARCHAR(120) NOT NULL UNIQUE,
    city        VARCHAR(60)  NOT NULL DEFAULT 'Алматы',
    address     VARCHAR(200),
    layout_type VARCHAR(16)  NOT NULL DEFAULT 'none' CHECK (layout_type IN ('none', 'hall', 'tables', 'arena')),
    capacity    INTEGER      NOT NULL DEFAULT 100 CHECK (capacity > 0 AND capacity <= 1000000),
    seat_rows   SMALLINT     CHECK (seat_rows > 0),
    seats_per_row SMALLINT   CHECK (seats_per_row > 0),
    vip_rows    SMALLINT     CHECK (vip_rows >= 0),
    CHECK (
        (layout_type = 'none' AND seat_rows IS NULL AND seats_per_row IS NULL AND vip_rows IS NULL)
        OR (
            layout_type IN ('hall', 'tables', 'arena')
            AND seat_rows IS NOT NULL AND seats_per_row IS NOT NULL AND vip_rows IS NOT NULL
            AND vip_rows < seat_rows
        )
    )
);

CREATE TABLE events (
    id          SERIAL PRIMARY KEY,
    category_id SMALLINT     NOT NULL REFERENCES categories(id),
    venue_id    INTEGER      NOT NULL REFERENCES venues(id),
    title       VARCHAR(160) NOT NULL,
    description TEXT         NOT NULL,
    features    TEXT[]       NOT NULL DEFAULT '{}',
    starts_at   TIMESTAMP    NOT NULL,            -- локальное время Алматы (Asia/Almaty)
    age_limit   SMALLINT     NOT NULL DEFAULT 0 CHECK (age_limit BETWEEN 0 AND 21),
    image       VARCHAR(200),
    status      VARCHAR(12)  NOT NULL DEFAULT 'published' CHECK (status IN ('draft', 'published', 'cancelled')),
    -- схема зала: заполнена только у событий с выбором мест (иначе билеты продаются без привязки к месту)
    seat_rows      SMALLINT CHECK (seat_rows > 0),
    seats_per_row  SMALLINT CHECK (seats_per_row > 0),
    vip_rows       SMALLINT CHECK (vip_rows >= 0),
    created_at  TIMESTAMP    NOT NULL DEFAULT now(),
    CHECK ((seat_rows IS NULL) = (seats_per_row IS NULL) AND (seat_rows IS NULL) = (vip_rows IS NULL))
);
CREATE INDEX events_starts_at_idx ON events (starts_at);
CREATE INDEX events_category_idx  ON events (category_id);
CREATE INDEX events_venue_idx     ON events (venue_id);

CREATE TABLE ticket_types (
    id       SERIAL PRIMARY KEY,
    event_id INTEGER       NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    name     VARCHAR(40)   NOT NULL,
    price    NUMERIC(10,2) NOT NULL CHECK (price >= 0),
    quantity INTEGER       NOT NULL CHECK (quantity >= 0),
    sold     INTEGER       NOT NULL DEFAULT 0 CHECK (sold >= 0),
    UNIQUE (event_id, name),
    CHECK (sold <= quantity)                    -- защита от перепродажи на уровне БД
);

CREATE TABLE bookings (
    id           SERIAL PRIMARY KEY,
    code         CHAR(10)      NOT NULL UNIQUE,
    user_id      INTEGER       NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    event_id     INTEGER       NOT NULL REFERENCES events(id),
    status       VARCHAR(12)   NOT NULL DEFAULT 'confirmed' CHECK (status IN ('confirmed', 'cancelled')),
    total        NUMERIC(12,2) NOT NULL CHECK (total >= 0),
    phone        VARCHAR(20)   NOT NULL,
    created_at   TIMESTAMP     NOT NULL DEFAULT now(),
    cancelled_at TIMESTAMP,
    CHECK ((status = 'cancelled') = (cancelled_at IS NOT NULL))
);
CREATE INDEX bookings_user_idx  ON bookings (user_id);
CREATE INDEX bookings_event_idx ON bookings (event_id);

-- Места в зале. Место продано, если booking_id не NULL; при отмене заказа место освобождается.
CREATE TABLE event_seats (
    id             SERIAL PRIMARY KEY,
    event_id       INTEGER  NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    ticket_type_id INTEGER  NOT NULL REFERENCES ticket_types(id) ON DELETE CASCADE,
    row_no         SMALLINT NOT NULL CHECK (row_no > 0),
    seat_no        SMALLINT NOT NULL CHECK (seat_no > 0),
    booking_id     INTEGER  REFERENCES bookings(id) ON DELETE SET NULL,
    UNIQUE (event_id, row_no, seat_no)               -- одно физическое место — одна запись
);
CREATE INDEX event_seats_event_idx   ON event_seats (event_id);
CREATE INDEX event_seats_booking_idx ON event_seats (booking_id);

CREATE TABLE booking_items (
    id             SERIAL PRIMARY KEY,
    booking_id     INTEGER       NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    ticket_type_id INTEGER       NOT NULL REFERENCES ticket_types(id),
    quantity       INTEGER       NOT NULL CHECK (quantity BETWEEN 1 AND 10),
    unit_price     NUMERIC(10,2) NOT NULL CHECK (unit_price >= 0),
    UNIQUE (booking_id, ticket_type_id)
);

CREATE TABLE payments (
    id         SERIAL PRIMARY KEY,
    booking_id INTEGER       NOT NULL UNIQUE REFERENCES bookings(id) ON DELETE CASCADE,
    method     VARCHAR(12)   NOT NULL CHECK (method IN ('card', 'kaspi', 'cash')),
    amount     NUMERIC(12,2) NOT NULL CHECK (amount >= 0),
    status     VARCHAR(12)   NOT NULL DEFAULT 'paid' CHECK (status IN ('paid', 'refunded')),
    paid_at    TIMESTAMP     NOT NULL DEFAULT now()
);

CREATE TABLE reviews (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER   NOT NULL REFERENCES users(id)  ON DELETE CASCADE,
    event_id   INTEGER   NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    rating     SMALLINT  NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment    TEXT      CHECK (comment IS NULL OR char_length(comment) <= 1000),
    created_at TIMESTAMP NOT NULL DEFAULT now(),
    UNIQUE (user_id, event_id)
);

CREATE TABLE favorites (
    user_id  INTEGER NOT NULL REFERENCES users(id)  ON DELETE CASCADE,
    event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    PRIMARY KEY (user_id, event_id)
);

CREATE TABLE password_resets (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER   NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash CHAR(64)  NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    used       BOOLEAN   NOT NULL DEFAULT FALSE
);

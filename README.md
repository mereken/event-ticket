# Билетон (EventTix) — сайт бронирования билетов

Афиша событий Алматы с онлайн-покупкой билетов. Итоговый проект (end-term): **PHP 8 + PostgreSQL + HTML/CSS + JavaScript (fetch/JSON)**, развёртывание в Docker.

## Быстрый старт

### Вариант 1 — Docker (рекомендуется)
```bash
docker compose up --build
```
Сайт: <http://localhost:8080> · PostgreSQL с вашего компьютера: `localhost:5433` (пользователь/пароль/база: `eventtix`).
Схема и тестовые данные загружаются автоматически при первом старте базы.

Если даты событий «устарели» (контейнер долго стоял или база создана давно):
```bash
docker compose exec web php database/refresh_dates.php
```

### Вариант 2 — без Docker
Нужны PHP ≥ 8.1 с расширением `pdo_pgsql` и PostgreSQL ≥ 14.
```bash
createdb eventtix
cp .env.example .env                 # впишите параметры подключения
php database/migrate.php             # схема + тестовые данные
php -S localhost:8080 -t public      # встроенный сервер
```
> Для встроенного сервера `.htaccess` не работает — это нормально для разработки (защита `uploads/` и страницы ошибок настроены для Apache в Docker).

## Тестовые аккаунты
| Роль | Email | Пароль |
|---|---|---|
| Администратор | `admin@example.kz` | `Admin123!` |
| Пользователь | `user@example.kz` | `User12345` |
| Ещё 8 пользователей с заказами и отзывами | `aigerim@`, `daniyar@`, `madina@`, `yerlan@`, `alina@`, `timur@`, `saniya@`, `artem@example.kz` | `User12345` |

## Что реализовано (соответствие критериям)
| Раздел критериев | Реализация |
|---|---|
| 1. Структура сайта | 13 страниц для посетителей + 7 разделов админ-панели; **выбор мест на схеме зала** для концертов, театра, семейных шоу и спорта (для стендапа, туров, квестов и выставок места не выбираются), единые шапка/меню/подвал (`src/layout.php`), поиск, фильтры, сортировка и пагинация в афише, роли *user* / *admin* |
| 2. HTML/CSS | Семантическая вёрстка (`header/nav/main/section/article/figure/footer`), skip-link, подписи `label`, `aria-*`, таблицы с `caption`/`scope`, единый `style.css` на CSS-переменных, адаптив (3 брейкпоинта), печатная версия билета |
| 3. PHP | Регистрация, вход, выход, профиль, смена и восстановление пароля; CRUD: события, площадки, пользователи, заказы, отзывы, избранное; сессии, роли; бизнес-логика (лимиты, дедлайн отмены, отзывы только после посещения); обработка ошибок БД и неверных запросов (404/403/419/500) |
| 4. БД и SQL | **13 таблиц** (`roles, users, categories, venues, events, ticket_types, event_seats, bookings, booking_items, payments, reviews, favorites, password_resets`), PK/FK/UNIQUE/CHECK/индексы, **11 аналитических запросов** (`docs/queries.sql`, `src/reports.php`), все показываются на сайте; **транзакции** с `SELECT … FOR UPDATE` при покупке и отмене |
| 5. JavaScript | Живой поиск/фильтры, интерактивная схема зала и счётчики билетов с пересчётом суммы, индикатор заполненности под каждым событием, клиентская валидация форм, индикатор надёжности пароля, диалоги подтверждения, уведомления (toast), мобильное меню, график в админке |
| 6. AJAX/JSON | `fetch` → `/api/events.php`, `/api/favorite.php`, `/api/booking_cancel.php`, `/api/availability.php`, `/api/stats.php`; индикаторы загрузки, пустые результаты, ошибки и повтор |
| 7. Безопасность | PDO prepared statements (`EMULATE_PREPARES=false`), `password_hash`, экранирование вывода (XSS), CSRF-токены, CSP и другие заголовки, проверка прав на сервере, защита от IDOR (чужие заказы → 404), `session_regenerate_id`, таймаут сессии, блокировка перебора пароля, безопасная загрузка файлов |
| 8. Тестирование | `docs/TEST_CASES.md` (32 автотеста + 17 HTTP-проверок + 13 ручных сценариев + 6 разобранных граничных ситуаций), автотесты `tests/run_tests.php`, HTTP-проверки `tests/smoke_http.php` |
| 9. Сдача | Исходный код, `database/schema.sql`, `database/seed.sql`, `database/migrate.php`, Docker/Render-конфиг, `docs/DEPLOY.md` |

## Структура проекта
```
public/            ← корень сайта (DocumentRoot)
  *.php            страницы для посетителей
  admin/           админ-панель (события, заказы, пользователи, площадки, отчёты)
  api/             JSON-эндпоинты
  assets/          css, js, img (афиши)
  uploads/         загруженные афиши (скрипты здесь не исполняются)
src/               ← код приложения (из интернета недоступен)
  bootstrap.php, config.php, db.php, helpers.php, auth.php
  repository.php   запросы каталога/заказов/админки
  booking_service.php   транзакционные покупка и отмена
  reports.php      аналитические SQL-запросы
  layout.php, admin_ui.php   общие шаблоны
database/          schema.sql, seed.sql, migrate.php, refresh_dates.php, tools/generate_seed.py
docs/              TEST_CASES.md, DEPLOY.md, CHANGES.md, queries.sql
tests/             run_tests.php, smoke_http.php
```

## Схема базы данных
```mermaid
erDiagram
    roles ||--o{ users : "role_id"
    users ||--o{ bookings : "user_id"
    users ||--o{ reviews : ""
    users ||--o{ favorites : ""
    users ||--o{ password_resets : ""
    categories ||--o{ events : ""
    venues ||--o{ events : ""
    events ||--o{ ticket_types : ""
    events ||--o{ event_seats : ""
    ticket_types ||--o{ event_seats : "зона"
    bookings ||--o{ event_seats : "занятые места"
    events ||--o{ bookings : ""
    events ||--o{ reviews : ""
    events ||--o{ favorites : ""
    bookings ||--|{ booking_items : ""
    ticket_types ||--o{ booking_items : ""
    bookings ||--o| payments : ""
```
Выбор мест: у категорий признак `categories.has_seating`; у события со схемой зала заполнены `seat_rows / seats_per_row / vip_rows`, а места лежат в `event_seats` (`UNIQUE (event_id, row_no, seat_no)`, место занято, если `booking_id` не NULL, при отмене заказа освобождается). Покупка блокирует выбранные места `FOR UPDATE` — два человека не смогут занять одно место.

Ключевые ограничения: `CHECK (sold <= quantity)` (нельзя перепродать билеты даже при ошибке в коде), `UNIQUE (user_id, event_id)` для отзывов, `CHECK` статуса заказа и даты отмены, уникальный email без учёта регистра.

## Даты событий
В `seed.sql` все даты заданы как `CURRENT_DATE + N`, поэтому при каждой новой инициализации афиша актуальна (30 предстоящих событий + 6 прошедших с отзывами, ~6 000 мест в залах). Афиша по умолчанию показывает только будущие события, прошедшие доступны фильтром «Прошедшие», покупка билетов на прошедшее событие блокируется **на сервере**. Для давно созданной демо-базы — `php database/refresh_dates.php`.

## Деплой
См. `docs/DEPLOY.md` (PostgreSQL в Neon/Supabase + PHP-контейнер на Render).

## История разработки
Репозиторий нужно вести вашими коммитами (критерий 9). Рекомендуемая нарезка: `schema + seed` → `core/auth` → `каталог и событие` → `покупка (транзакции)` → `личный кабинет` → `админ-панель` → `AJAX/JS` → `тесты и документация` → `деплой`.

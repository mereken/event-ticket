# Развёртывание: PostgreSQL (Neon) + PHP в Docker (Render)

Приложение читает подключение к БД из переменной окружения `DATABASE_URL`, поэтому код менять не нужно. Контейнер при первом запуске сам создаёт таблицы и тестовые данные, если база пустая (`AUTO_MIGRATE=1`).

> Условия бесплатных тарифов меняются. Перед выбором проверьте актуальные лимиты на сайтах провайдеров. Для защиты проекта важно, чтобы **база не удалялась** (у некоторых бесплатных баз есть срок жизни) — поэтому здесь база и приложение разнесены.

## 1. База данных (Neon — серверный PostgreSQL)
1. Зарегистрируйтесь на neon.tech, создайте проект и базу (регион — ближайший к хостингу приложения).
2. Скопируйте строку подключения (Connection string), вида  
   `postgresql://USER:PASSWORD@ep-xxxx.region.aws.neon.tech/DBNAME?sslmode=require`
3. (Необязательно) загрузить данные вручную с вашего компьютера:
   ```bash
   DATABASE_URL="postgresql://…?sslmode=require" php database/migrate.php
   # либо через psql:
   psql "postgresql://…?sslmode=require" -f database/schema.sql -f database/seed.sql
   ```
4. Для комиссии: «доступная среда базы» — дайте ссылку на Neon-проект/доступ только на чтение или приложите `schema.sql` + `seed.sql` и скриншоты таблиц.

Аналоги: Supabase (Project Settings → Database → Connection string), Render Postgres, Railway.

## 2. Приложение (Render)
1. Залейте проект на GitHub (в корне — `Dockerfile`, `render.yaml`).
2. Render → *New* → *Blueprint* (или *Web Service* → Docker) → выберите репозиторий.
3. В переменных окружения укажите:
   | Переменная | Значение |
   |---|---|
   | `DATABASE_URL` | строка подключения из Neon |
   | `AUTO_MIGRATE` | `1` (создаст таблицы при первом запуске; повторно ничего не затрёт) |
   | `APP_DEBUG` | `0` |
   | `DEMO_SHOW_RESET_LINK` | `1` для демо (почта не подключена) |
4. Дождитесь сборки и откройте URL вида `https://eventtix.onrender.com`. Проверьте вход под тестовыми аккаунтами.

Особенности бесплатного тарифа: первый запрос после простоя может идти ~30–60 секунд (сервис «просыпается») — откройте сайт заранее перед показом. Файловая система эфемерная: **афиши, загруженные через админку, пропадают при перезапуске** (картинки из `assets/img/events/` в репозитории остаются).

## 3. Локальная проверка контейнера
```bash
docker compose up --build        # http://localhost:8080
docker compose exec web php tests/run_tests.php --yes
php tests/smoke_http.php http://localhost:8080
```

## 4. Обновление дат демо-данных
```bash
# локально
docker compose exec web php database/refresh_dates.php
# на Render: Shell → 
php database/refresh_dates.php
# или полный сброс демо-базы (ВНИМАНИЕ: удалит все данные!)
php database/migrate.php
```

## 5. Чек-лист перед показом
- [ ] Открыть сайт и убедиться, что в афише есть предстоящие события (иначе `refresh_dates.php`).
- [ ] Войти как `admin@example.kz` и как `user@example.kz`.
- [ ] Купить билет, отменить заказ, проверить, что остаток вернулся.
- [ ] Прогнать `tests/run_tests.php --yes` — все тесты зелёные.

#!/bin/sh
set -e

# Render и другие хостинги передают порт через переменную PORT
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Автоматическая инициализация пустой базы (безопасно: если таблицы уже есть — ничего не делает)
if [ "${AUTO_MIGRATE:-1}" = "1" ] && { [ -n "${DATABASE_URL}" ] || [ -n "${DB_HOST}" ]; }; then
    php /var/www/html/database/migrate.php --if-empty || echo "[entrypoint] миграция не выполнена — проверьте DATABASE_URL"
fi

exec apache2-foreground

#!/bin/sh
set -e

# --- 1. Обязательные директории Laravel ---
mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache \
    storage/logs \
    bootstrap/cache

# --- 2. Права на writable-директории ---
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# --- 3. composer install с защитой от гонки (app, horizon, scheduler стартуют одновременно) ---
# --- Фикс прав на vendor / node_modules (named volumes создаются от root) ---
if [ -d /var/www/html/vendor ]; then
    chown -R www-data:www-data /var/www/html/vendor || true
fi
if [ -d /var/www/html/node_modules ]; then
    chown -R www-data:www-data /var/www/html/node_modules || true
fi
if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] vendor not found, installing dependencies..."
    if mkdir .entrypoint-lock 2>/dev/null; then
        # мы выиграли гонку
        composer install --no-interaction --prefer-dist
        rmdir .entrypoint-lock
    else
        # другой контейнер уже ставит — ждём
        echo "[entrypoint] another container is installing, waiting..."
        while [ -d .entrypoint-lock ]; do
            sleep 1
        done
    fi
fi

# --- 4. Drop privileges ---
# php-fpm сам управляет правами (мастер root → воркеры www-data),
# поэтому для него оставляем root.
# Все artisan-команды (horizon, scheduler) — от www-data.
if [ "$1" = "php-fpm" ]; then
    exec "$@"
else
    exec gosu www-data "$@"
fi
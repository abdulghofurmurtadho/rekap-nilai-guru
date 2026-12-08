#!/bin/sh
set -e

cd /var/www/html

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

php artisan storage:link || true

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force

if [ -n "${ADMIN_EMAIL}" ] && [ -n "${ADMIN_PASSWORD}" ]; then
    php artisan db:seed --class=AdminSeeder --force
fi

if [ "${APP_SEED_DEMO}" = "true" ]; then
    php artisan db:seed --class=DemoTutorialSeeder --force
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"

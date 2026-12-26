#!/bin/sh
set -e

mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /var/www/html/public

if [ -d /opt/app-public ]; then
    cp -a /opt/app-public/. /var/www/html/public/
fi

chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache \
    /var/www/html/public

if [ -n "${APP_KEY}" ]; then
    gosu www-data php artisan config:cache --no-interaction
    gosu www-data php artisan route:cache --no-interaction
    gosu www-data php artisan view:cache --no-interaction
fi

if [ "$1" = "php-fpm" ]; then
    exec "$@"
fi

exec gosu www-data "$@"

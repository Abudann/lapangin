#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-80}"

echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed "s/__PORT__/${PORT}/g" /etc/apache2/sites-available/vhost.template.conf > /etc/apache2/sites-available/000-default.conf

mkdir -p \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/public \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

if [ -n "${APP_KEY:-}" ]; then
    php /var/www/html/artisan config:cache --no-interaction
    php /var/www/html/artisan route:cache --no-interaction
    php /var/www/html/artisan view:cache --no-interaction
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ] && { [ -n "${DB_URL:-}" ] || [ -n "${POSTGRES_URL:-}" ] || [ "${DB_HOST:-127.0.0.1}" != "127.0.0.1" ]; }; then
    php /var/www/html/artisan migrate --force --no-interaction
    php /var/www/html/artisan lapangin:bootstrap-prod --no-interaction
fi

exec apache2-foreground

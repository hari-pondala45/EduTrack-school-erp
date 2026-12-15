#!/bin/sh
set -e

if [ ! -f .env ]; then
    cp .env.example .env
fi

export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
export SESSION_DRIVER="${SESSION_DRIVER:-file}"
export CACHE_STORE="${CACHE_STORE:-file}"

if [ "${DB_CONNECTION}" = "sqlite" ]; then
    export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    touch "${DB_DATABASE}"
fi

if [ -z "${APP_KEY}" ]; then
    php artisan key:generate --force
fi

php artisan migrate --force
php artisan db:seed --force

exec php -S "0.0.0.0:${PORT:-8080}" -t public

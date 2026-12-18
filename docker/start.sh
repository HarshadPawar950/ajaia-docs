#!/bin/sh
set -e

# Generate an app key if the host didn't provide one (sessions reset on restart in that case).
if [ -z "$APP_KEY" ]; then
  export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
fi

touch "$DB_DATABASE"
php artisan migrate --force
php artisan db:seed --force          # idempotent: demo users + sample docs
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"

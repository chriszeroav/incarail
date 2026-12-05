#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env

grep -q '^APP_KEY=base64' .env || php artisan key:generate --force --no-interaction
[ -f storage/oauth-private.key ] || php artisan passport:keys --no-interaction

php artisan config:clear
php artisan migrate --force --seed

exec "$@"
#!/bin/sh
# Prepares the local development container: dependencies, .env, app key and
# the SQLite database. Seeding only happens when the database file is new, so
# restarting the container never wipes data.
set -e

if [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi

if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
  php artisan migrate --force --seed
else
  php artisan migrate --force
fi

exec "$@"

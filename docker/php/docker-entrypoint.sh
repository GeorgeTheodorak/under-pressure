#!/bin/sh
set -e
cd /var/www/html 2>/dev/null || {
  exec docker-php-entrypoint "$@"
}

# Αν λείπει το APP_KEY, δημιουργία αυτόματα (αποφεύγει 500 MissingAppKeyException).
if [ -f .env ] && [ -f artisan ] && [ -f vendor/autoload.php ]; then
  key_val=$(grep -E '^APP_KEY=' .env 2>/dev/null | cut -d= -f2- | tr -d '\r' | sed "s/^[\"']//;s/[\"']$//")
  if [ -z "$key_val" ]; then
    php artisan key:generate --force --no-interaction || true
  fi
fi

exec docker-php-entrypoint "$@"

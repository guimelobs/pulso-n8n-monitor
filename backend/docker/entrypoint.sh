#!/bin/sh
set -e

# Only the web container (CMD frankenphp) runs migrations; the scheduler just boots.
if [ "$1" = "frankenphp" ]; then
  php artisan migrate --force

  if [ "${SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --class=DemoSeeder --force
  fi
fi

php artisan optimize

exec "$@"

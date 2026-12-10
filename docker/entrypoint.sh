#!/bin/sh
set -eu

APP_ENV="${APP_ENV:-prod}"

if [ "$APP_ENV" = "prod" ]; then
    if [ -z "${APP_SECRET:-}" ] || [ "$APP_SECRET" = "change-me-in-production" ]; then
        echo "ERROR: APP_SECRET must be set to a unique value. It signs sessions and encrypts HMAC secrets." >&2
        echo "Generate one with: openssl rand -hex 32" >&2
        exit 1
    fi

    echo "Running Doctrine migrations..."
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

    echo "Clearing and warming up the Symfony cache..."
    php bin/console cache:clear --no-warmup
    php bin/console cache:warmup
fi

# Apache workers run as www-data and need to write cache, logs and sessions.
chown -R www-data:www-data var

exec "$@"

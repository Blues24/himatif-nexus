#!/bin/sh
set -e

# Ensure storage directories exist and are writable
mkdir -p storage/app/public
mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/logs
mkdir -p bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Create storage symlink if not already linked
php artisan storage:link --no-interaction || true

# Warn if APP_KEY is missing
if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY is empty. Migrations may fail until APP_KEY is set." >&2
fi

# Run migrations if enabled (with retry for Railway/PostgreSQL boot race)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    for i in $(seq 1 10); do
        if php artisan migrate --force --no-interaction; then
            break
        fi
        if [ "$i" -eq 10 ]; then
            echo "ERROR: Migrations failed after 10 attempts" >&2
            exit 1
        fi
        echo "Migration attempt $i failed, retrying in 2 seconds..." >&2
        sleep 2
    done
fi

# Cache configuration, routes, and views in production
if [ "${APP_ENV:-production}" = "production" ] && [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
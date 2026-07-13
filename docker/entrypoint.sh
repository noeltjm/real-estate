#!/bin/sh
set -e

cd /var/www/html

# Ensure runtime dirs exist & are writable (mounted volumes can reset perms).
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

# In production APP_KEY must be injected (e.g. from Secrets Manager).
# For local/dev convenience, generate an ephemeral key into the environment
# (never written to disk) so the encrypter can boot.
if [ -z "${APP_KEY}" ]; then
    echo "APP_KEY not set — generating an ephemeral key for this container."
    APP_KEY="$(php artisan key:generate --show)"
    export APP_KEY
fi

# Rebuild the package manifest (skipped during --no-dev/--no-scripts build).
php artisan package:discover --ansi

# Symlink storage/app/public -> public/storage so uploaded images are served.
php artisan storage:link --force || true

# Cache config/routes/views for performance (safe to re-run each boot).
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Optionally run migrations on boot. Keep this OFF for multi-task ECS services
# (run migrations as a one-off task in CI instead) — enable for single-instance.
if [ "${RUN_MIGRATIONS}" = "true" ]; then
    echo "Running database migrations…"
    php artisan migrate --force
fi

exec "$@"

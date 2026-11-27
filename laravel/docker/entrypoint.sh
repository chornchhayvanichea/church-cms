#!/bin/sh
# Container entrypoint: prepare Laravel for the current environment, then hand
# over to supervisor as PID 1 so signals from Render reach the child processes.
set -eu

PORT="${PORT:-8080}"

case "$PORT" in
    ''|*[!0-9]*)
        echo "entrypoint: PORT must be a number, got '$PORT'" >&2
        exit 1
        ;;
esac

# Nginx is configured from a template because the listen port is runtime data.
sed "s/__PORT__/${PORT}/g" \
    /etc/nginx/default.conf.template > /etc/nginx/conf.d/default.conf

# Storage and cache are writable by php-fpm's user. Done at runtime so a mounted
# volume or a rebuilt image with different ownership still works.
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/app/purifier \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# The public disk needs its symlink at runtime too (it is not committed).
if [ ! -e public/storage ]; then
    ln -s ../storage/app/public public/storage
fi

# Cache configuration and routes from the live environment. This must happen
# here rather than at build time: Render's env vars only exist now, and a baked
# cache would freeze build-time values.
#
# Note: migrations are deliberately NOT run here. Schema changes stay a manual,
# explicit step against Neon.
if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
else
    # Booting without APP_KEY fails at the first encrypted value; say so plainly
    # instead of serving 500s that look like an application bug.
    echo "entrypoint: APP_KEY is not set; skipping config cache and starting anyway." >&2
fi

exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf

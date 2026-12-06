#!/bin/sh
set -e
cd /var/www/html

# Wait for the database (Coolify may start MySQL at the same time), then migrate.
tries=0
until php artisan migrate --force --no-interaction; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "Database not reachable after 30 attempts" >&2
        exit 1
    fi
    echo "Waiting for the database..."
    sleep 2
done

php artisan optimize

chown -R www-data:www-data storage bootstrap/cache

exec "$@"

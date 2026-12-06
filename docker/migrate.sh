#!/bin/sh
# Runs once per container start, retrying until the database accepts the
# migrations. Each failure is logged, so a wrong DB_HOST or password shows up
# in the container logs while the site itself is already answering.
cd /var/www/html

attempt=1
until php artisan migrate --force --no-interaction; do
    echo "Migrations failed (attempt $attempt). Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD. Retrying in 5 seconds..." >&2
    attempt=$((attempt + 1))
    sleep 5
done

echo "Migrations finished."

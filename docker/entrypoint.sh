#!/bin/sh
set -e
cd /var/www/html

# Without a usable APP_KEY every page except /up fails with a 500, so ask
# Laravel to build its encrypter and stop here with a clear message if it can't.
if ! php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    try {
        app("encrypter");
    } catch (Throwable $e) {
        fwrite(STDERR, "ERROR: APP_KEY is not usable: ".$e->getMessage()."\n");
        fwrite(STDERR, "The container sees an APP_KEY of ".strlen((string) getenv("APP_KEY"))." characters. Make sure it is available at runtime (not only as a build variable).\n");
        exit(1);
    }
'; then
    echo "Generate a key with: echo \"base64:\$(openssl rand -base64 32)\"" >&2
    exit 1
fi

php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

# Migrations run from supervisord (docker/migrate.sh), so the web server and
# health check come up without waiting for the database.
exec "$@"

#!/usr/bin/env bash
set -e

cd /var/www/html

# Ensure writable Laravel storage & cache directories
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Configure Apache to listen on the cloud platform's assigned $PORT (default 80)
PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Auto-map DATABASE_URL or Railway MYSQL* variables if DB_URL / DB_HOST are not set
if [ -z "${DB_URL}" ] && [ -n "${DATABASE_URL}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

if [ -z "${DB_URL}" ] && [ -n "${MYSQL_URL}" ]; then
    export DB_URL="${MYSQL_URL}"
fi

if [ -z "${DB_CONNECTION}" ]; then
    if [[ "${DB_URL}" == postgres* ]]; then
        export DB_CONNECTION="pgsql"
    elif [[ "${DB_URL}" == mysql* ]] || [ -n "${MYSQLHOST}" ]; then
        export DB_CONNECTION="mysql"
    fi
fi

if [ -z "${DB_HOST}" ] && [ -n "${MYSQLHOST}" ]; then
    export DB_HOST="${MYSQLHOST}"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

# Ensure a valid 32-byte Laravel APP_KEY exists (normalizes Render generateValue secrets too)
if [ -z "${APP_KEY}" ]; then
    echo "WARNING: APP_KEY is not set in environment variables. Generating a temporary key for this boot."
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Clear any cached config from build time
php artisan config:clear || true

# Run migrations with brief retry in case the managed DB is still starting up
echo "Running database migrations..."
MAX_RETRIES=10
RETRY_COUNT=0
until php artisan migrate --force; do
    RETRY_COUNT=$((RETRY_COUNT + 1))
    if [ "${RETRY_COUNT}" -ge "${MAX_RETRIES}" ]; then
        echo "ERROR: Could not connect to database after ${MAX_RETRIES} attempts."
        exit 1
    fi
    echo "Database not ready yet (${RETRY_COUNT}/${MAX_RETRIES}). Retrying in 3s..."
    sleep 3
done

# Seed initial demo data only if the users table is empty
USER_COUNT=$(php -r '
    require "vendor/autoload.php";
    $app = require_once "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    try {
        echo App\Models\User::count();
    } catch (Throwable $e) {
        echo "0";
    }
')

if [ "${USER_COUNT}" = "0" ]; then
    echo "Empty database detected. Running initial Demo Seeder..."
    php artisan db:seed --force
else
    echo "Existing users found (${USER_COUNT}). Skipping automatic seed."
fi

# Cache configuration, routes, and Blade views for faster production performance
php artisan optimize

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground

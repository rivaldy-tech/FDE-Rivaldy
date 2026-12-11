#!/usr/bin/env bash
set -euo pipefail

MODE="${1:-web}"

ensure_writable_dirs() {
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
}

if [ "$MODE" = "worker" ]; then
    if [ -f "artisan" ] && [ -f "vendor/autoload.php" ]; then
        ensure_writable_dirs
        echo "[entrypoint] Starting Laravel Queue Worker (redis)..."
        exec php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --verbose
    else
        echo "[entrypoint] Laravel skeleton/vendor not initialized yet. Worker standing by..."
        exec tail -f /dev/null
    fi
fi

# Web mode
if [ -f "artisan" ] && [ -f "vendor/autoload.php" ]; then
    ensure_writable_dirs
    mkdir -p storage/app/public
    if [ ! -e public/storage ] && [ ! -L public/storage ]; then
        ln -s ../storage/app/public public/storage
    fi

    # Install composer dependencies automatically in dev if vendor missing? (handled above)
    # Check if Laravel Octane + RoadRunner is available
    if php artisan list --raw 2>/dev/null | grep -q "^octane:start"; then
        echo "[entrypoint] Starting Laravel Octane (RoadRunner) on 0.0.0.0:8080..."
        exec php artisan octane:start --server=roadrunner --host=0.0.0.0 --port=8080 --rpc-port=6001
    fi

    echo "[entrypoint] Octane not installed; falling back to php artisan serve on 0.0.0.0:8080..."
    exec php artisan serve --host=0.0.0.0 --port=8080
fi

# Fallback placeholder server before Backend Engineer initializes Laravel 13
echo "[entrypoint] Laravel skeleton not found yet. Starting placeholder health server on 0.0.0.0:8080..."
exec php -S 0.0.0.0:8080 -t /var/www/html/docker/fallback

#!/bin/bash
# Do NOT use set -e here — migration errors (duplicate columns on restart) would kill the container

cd /var/www/html

# Fix permissions on volume-mounted directories (vendor is a named volume, owned by root)
chown -R www:www /var/www/html/vendor /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# Always start with clean bootstrap cache to avoid stale config on restart
rm -f /var/www/html/bootstrap/cache/*.php 2>/dev/null || true

echo "========================================"
echo "  Carteira Digital - Startup"
echo "========================================"

# ── .env ──────────────────────────────────
if [ ! -f ".env" ]; then
    echo "[INFO] Copying .env.example → .env"
    su-exec www cp .env.example .env
fi

# ── Install / update dependencies ─────────
if [ ! -f "vendor/autoload.php" ]; then
    echo "[INFO] Installing Composer dependencies..."
    su-exec www composer install --optimize-autoloader --no-interaction
else
    echo "[INFO] Composer dependencies already installed."
fi

# ── App key ───────────────────────────────
# Clear any stale bootstrap cache before bootstrapping artisan
su-exec www php artisan config:clear 2>/dev/null || true

# Only generate key if .env exists but has no valid key yet
APP_KEY_VALUE=$(grep '^APP_KEY=' .env | cut -d= -f2-)
if [ -z "$APP_KEY_VALUE" ] || [ "$APP_KEY_VALUE" = '""' ]; then
    echo "[INFO] Generating application key..."
    su-exec www php artisan key:generate --force --no-interaction
fi

# ── Clear & cache config ──────────────────
su-exec www php artisan config:clear
su-exec www php artisan config:cache
su-exec www php artisan route:cache

# ── Publish Spatie Activitylog migrations ─
su-exec www php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations" --no-interaction 2>/dev/null || true

# ── Migrate ───────────────────────────────
echo "[INFO] Running migrations..."
su-exec www php artisan migrate --force --no-interaction

# ── Seed (only on fresh DB) ───────────────
USER_COUNT=$(su-exec www php artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null | tail -1 | tr -d '\r\n' || echo "0")
if [ "$USER_COUNT" = "0" ]; then
    echo "[INFO] Seeding database..."
    su-exec www php artisan db:seed --force --no-interaction
fi

# ── Storage link ──────────────────────────
su-exec www php artisan storage:link --force 2>/dev/null || true

echo "[INFO] Application ready!"
echo "========================================"

# php-fpm must run as root (it spawns workers as www via pool config)
# artisan/composer above ran as www to keep file ownership correct
exec "$@"

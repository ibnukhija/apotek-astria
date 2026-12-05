#!/usr/bin/env sh
set -eu

PORT="${PORT:-8080}"

# Sesuaikan port Apache dengan variabel PORT dari Railway
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori writable runtime tersedia
mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Jalankan migrasi (tunggu sebentar bila MySQL container masih warming up)
php artisan config:clear --no-interaction || true
percobaan=0
until php artisan migrate --force --no-interaction; do
    percobaan=$((percobaan + 1))
    if [ "${percobaan}" -ge 6 ]; then
        echo "Gagal menjalankan migrasi database setelah ${percobaan} percobaan." >&2
        exit 1
    fi
    echo "Menunggu database siap (${percobaan}/6)..."
    sleep 3
done

# Seed otomatis hanya satu kali saat database masih kosong
php artisan app:seed-jika-kosong --no-interaction

# Cache konfigurasi, route, dan view untuk performa produksi
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

if [ "${ENABLE_SCHEDULER:-false}" = "true" ]; then
    (
        while true; do
            php artisan schedule:run --no-interaction >/dev/null 2>&1 || true
            sleep 60
        done
    ) &
fi

exec apache2-foreground

#!/bin/sh
set -e

cd /var/www/html

# Folder runtime Laravel (volume storage bisa kosong saat pertama kali dibuat).
mkdir -p \
    storage/app/private/attachments \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Vendor di-seed dari image; pasang ulang bila volume kosong.
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

# Migrasi otomatis dapat dimatikan lewat RUN_MIGRATIONS=false.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force || echo "Migrasi gagal/ditunda; periksa koneksi database."
fi

chown -R www-data:www-data storage bootstrap/cache

exec php-fpm

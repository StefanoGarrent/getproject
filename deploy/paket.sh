#!/bin/sh
# Susun paket untuk server: sh deploy/paket.sh <folder keluaran> <versi>
# Dijalankan dari akar proyek setelah "composer install --no-dev" dan "npm run build".
set -e
KELUAR="$1"
mkdir -p "$KELUAR"
echo "$2" > public/versi.txt
rm -f "$KELUAR/rilis.zip" bootstrap/cache/*.php
zip -qr "$KELUAR/rilis.zip" app bootstrap config database/migrations database/seeders deploy lang public resources routes storage vendor artisan composer.json composer.lock \
    -x 'public/hot' 'storage/app/private/*' 'storage/logs/*' 'storage/backups/*' 'storage/framework/views/*' 'storage/framework/sessions/*'
sha256sum "$KELUAR/rilis.zip" | cut -d' ' -f1 > "$KELUAR/rilis.sha256"

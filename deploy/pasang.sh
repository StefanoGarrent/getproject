#!/bin/sh
# Dijalankan di server setelah .env diisi, dan setiap kali versi baru diunggah.
# Pemakaian: sh pasang.sh /lokasi/php
cd "$(dirname "$0")/.." || exit 1
PHP="${1:-php}"
{
    date
    "$PHP" -v | head -1
    "$PHP" artisan config:clear &&
    "$PHP" artisan migrate --force &&
    "$PHP" artisan db:seed --force &&
    "$PHP" artisan config:cache &&
    "$PHP" artisan route:cache &&
    "$PHP" artisan view:cache &&
    echo "SELESAI" || echo "GAGAL"
} > storage/logs/pasang.log 2>&1

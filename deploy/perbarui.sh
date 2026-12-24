#!/bin/sh
# Memasang paket yang dikirim GitHub ke folder "masuk". Dijalankan cron setiap menit.
# File ini berada di luar folder aplikasi: <BASE>/perbarui.sh
#
# <BASE>/masuk/rilis.zip      paket
# <BASE>/masuk/rilis.sha256   sidik paket, dikirim terakhir sebagai tanda siap
# <BASE>/app                  versi yang live (.env dan storage selalu dipertahankan)
# <BASE>/app-lama             versi sebelumnya
BASE="${1:-$(cd "$(dirname "$0")" && pwd)}"
PHP="${2:-/usr/local/php85/bin/php}"
IN="$BASE/masuk"
LOG="$BASE/perbarui.log"
KUNCI="$BASE/perbarui.kunci"

# Berjalan jika ada paket siap, atau jika pembaruan sebelumnya terputus di tengah jalan.
[ -f "$IN/rilis.sha256" ] || [ ! -d "$BASE/app/storage" ] || exit 0
cd "$BASE" || exit 1

# Jangan berjalan ganda. Kunci yang tertinggal lebih dari 30 menit dianggap basi.
find "$KUNCI" -maxdepth 0 -mmin +30 -exec rmdir {} \; 2>/dev/null
mkdir "$KUNCI" 2>/dev/null || exit 0
trap 'rmdir "$KUNCI" 2>/dev/null' EXIT

catat() { echo "$(date '+%Y-%m-%d %H:%M:%S') $*" >> "$LOG"; }

# Hapus folder kerja, kecuali storage pengguna sedang berada di dalamnya.
buang() { [ -d "$BASE/app/storage" ] && rm -rf "$1"; }
batal() { catat "GAGAL: $*"; buang "$BASE/app-baru"; exit 1; }

# Pastikan app dan storage kembali ke tempatnya, di mana pun pembaruan terputus.
pulihkan() {
    [ -d "$BASE/app" ] || mv "$BASE/app-lama" "$BASE/app" || return 1
    for d in "$BASE/app-gagal" "$BASE/app-baru"; do
        [ -d "$BASE/app/storage" ] || [ ! -d "$d/storage" ] || mv "$d/storage" "$BASE/app/storage"
    done
    [ -d "$BASE/app/storage" ]
}

if [ ! -d "$BASE/app/storage" ]; then
    catat "Pembaruan sebelumnya terputus, memulihkan"
    pulihkan || { catat "GAGAL: tidak bisa dipulihkan otomatis, tidak ada yang dihapus"; exit 1; }
    "$PHP" "$BASE/app/artisan" up >> "$LOG" 2>&1
fi
[ -f "$IN/rilis.sha256" ] || exit 0

SIDIK=$(tr -cd '0-9a-f' < "$IN/rilis.sha256")
rm -f "$IN/rilis.sha256"
buang "$BASE/app-baru"
mv "$IN/rilis.zip" "$BASE/rilis.zip" 2>/dev/null || batal "paket tidak ada"
[ "$("$PHP" -r 'echo hash_file("sha256", $argv[1]);' "$BASE/rilis.zip")" = "$SIDIK" ] || { rm -f "$BASE/rilis.zip"; batal "paket rusak atau belum lengkap"; }

"$PHP" -r '$z = new ZipArchive; exit($z->open($argv[1]) === true && $z->extractTo($argv[2]) ? 0 : 1);' "$BASE/rilis.zip" "$BASE/app-baru" \
    || { rm -f "$BASE/rilis.zip"; batal "paket tidak bisa dibuka"; }
rm -f "$BASE/rilis.zip"
[ -f "$BASE/app-baru/artisan" ] && [ -f "$BASE/app-baru/vendor/autoload.php" ] && [ -f "$BASE/app-baru/public/build/manifest.json" ] || batal "isi paket tidak lengkap"

VERSI=$(cut -c1-12 "$BASE/app-baru/public/versi.txt" 2>/dev/null)
catat "Memasang versi $VERSI"

(umask 077 && cp "$BASE/app/.env" "$BASE/app-baru/.env") || batal ".env tidak bisa disalin"
rm -rf "$BASE/app-baru/storage"
"$PHP" "$BASE/app/artisan" app:backup >> "$LOG" 2>&1 || batal "backup gagal, versi lama tetap dipakai"

"$PHP" "$BASE/app/artisan" down --retry=15 >> "$LOG" 2>&1
rm -rf "$BASE/app-lama"
mv "$BASE/app/storage" "$BASE/app-baru/storage" && mv "$BASE/app" "$BASE/app-lama" && mv "$BASE/app-baru" "$BASE/app"

if cd "$BASE/app" \
    && "$PHP" artisan migrate --force >> "$LOG" 2>&1 \
    && "$PHP" artisan config:cache >> "$LOG" 2>&1 \
    && "$PHP" artisan route:cache >> "$LOG" 2>&1 \
    && "$PHP" artisan view:cache >> "$LOG" 2>&1; then
    "$PHP" artisan up >> "$LOG" 2>&1
    catat "SELESAI: versi $VERSI live"
else
    # Kembalikan kode lama. Database sudah di-backup tepat sebelum pembaruan ini.
    cd "$BASE" || exit 1
    buang "$BASE/app-gagal"
    [ ! -d "$BASE/app-lama" ] || [ ! -d "$BASE/app" ] || mv "$BASE/app" "$BASE/app-gagal"
    pulihkan || { catat "GAGAL: tidak bisa dipulihkan otomatis, tidak ada yang dihapus"; exit 1; }
    "$PHP" "$BASE/app/artisan" view:clear >> "$LOG" 2>&1
    "$PHP" "$BASE/app/artisan" up >> "$LOG" 2>&1
    buang "$BASE/app-gagal"
    buang "$BASE/app-baru"
    catat "GAGAL: versi $VERSI dibatalkan, versi sebelumnya dipakai kembali"
    exit 1
fi

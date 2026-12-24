#!/bin/sh
# Uji perbarui.sh dengan aplikasi tiruan: sh deploy/uji-perbarui.sh [php]
PHP="${1:-php}"
SKRIP="$(cd "$(dirname "$0")" && pwd)/perbarui.sh"
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
gagal=0
cek() { if [ "$2" = "$3" ]; then echo "ok    $1"; else echo "GAGAL $1: '$2' seharusnya '$3'"; gagal=1; fi; }

tiruan() { # folder, versi, perintah artisan yang dibuat gagal
    mkdir -p "$1/vendor" "$1/public/build" "$1/storage/app"
    echo "<?php file_put_contents(__DIR__.'/../artisan.log', '$2 '.\$argv[1].PHP_EOL, FILE_APPEND); exit(\$argv[1] === '$3' ? 1 : 0);" > "$1/artisan"
    touch "$1/vendor/autoload.php" "$1/public/build/manifest.json"; echo "$2" > "$1/public/versi.txt"
}
siapkan() {
    rm -rf "$T/b"; mkdir -p "$T/b/masuk"; tiruan "$T/b/app" v1 "$1"
    echo rahasia > "$T/b/app/.env"; echo foto > "$T/b/app/storage/app/foto"
}
kirim() {
    rm -rf "$T/p"; tiruan "$T/p" v2 "$1"
    "$PHP" -r '$z = new ZipArchive; $z->open($argv[1], 9); $r = $argv[2]; foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($r, 4096)) as $f) { $z->addFile($f, str_replace("\\", "/", substr($f, strlen($r) + 1))); } $z->close();' "$T/b/masuk/rilis.zip" "$T/p"
    sha256sum "$T/b/masuk/rilis.zip" | cut -d' ' -f1 > "$T/b/masuk/rilis.sha256"
}
jalan() { sh "$SKRIP" "$T/b" "$PHP"; }
versi() { cat "$T/b/app/public/versi.txt"; }
utuh() { cat "$T/b/app/.env" "$T/b/app/storage/app/foto" 2>/dev/null | tr '\n' ' '; }

siapkan; jalan; cek "tanpa paket tidak berbuat apa-apa" "$(versi) $(ls "$T/b")" "v1 app
masuk"
siapkan; kirim; jalan; cek "pembaruan berhasil" "$(versi) $(utuh)" "v2 rahasia foto "
cek "  urutan perintah" "$(tr '\n' ',' < "$T/b/artisan.log" | tr -d '\r')" "v1 app:backup,v1 down,v2 migrate,v2 config:cache,v2 route:cache,v2 view:cache,v2 up,"
cek "  versi lama disimpan" "$(cat "$T/b/app-lama/public/versi.txt")" "v1"
kirim; jalan; cek "pembaruan kedua" "$(versi) $(utuh)" "v2 rahasia foto "
for langkah in migrate config:cache view:cache; do
    siapkan; kirim "$langkah"; jalan; cek "gagal di $langkah kembali ke lama" "$(versi) $(utuh) $(tail -1 "$T/b/artisan.log" | tr -d '\r')" "v1 rahasia foto  v1 up"
done
siapkan app:backup; kirim; jalan; cek "backup gagal: batal" "$(versi) $(utuh)" "v1 rahasia foto "
siapkan; kirim; echo x >> "$T/b/masuk/rilis.zip"; jalan; cek "paket rusak ditolak" "$(versi) $(utuh)" "v1 rahasia foto "
siapkan; mkdir "$T/b/perbarui.kunci"; kirim; jalan; cek "tidak berjalan ganda" "$(versi)" "v1"
siapkan; tiruan "$T/b/app-baru" v2; rm -r "$T/b/app-baru/storage"; mv "$T/b/app/storage" "$T/b/app-baru/storage"
jalan; cek "terputus setelah storage pindah" "$(versi) $(utuh)" "v1 rahasia foto "
siapkan; tiruan "$T/b/app-baru" v2; rm -r "$T/b/app-baru/storage"; mv "$T/b/app/storage" "$T/b/app-baru/storage"; mv "$T/b/app" "$T/b/app-lama"
kirim; jalan; cek "terputus lalu ada paket baru" "$(versi) $(utuh)" "v2 rahasia foto "
cek "kunci dilepas" "$(ls "$T/b" | grep -c kunci)" "0"
[ $gagal = 0 ] && echo "SEMUA UJI LULUS"; exit $gagal

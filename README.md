# GetProject

Administrasi project: manager mendaftarkan project dan menunjuk penanggung jawab, teknisi mengajukan kas bon dan mencatat pemakaiannya, dashboard menampilkan rekapnya.

Dibuat dengan Laravel 13, PHP 8.3 atau lebih baru, MySQL 8, Blade, Tailwind CSS, dan Alpine.js.

## Menjalankan di komputer sendiri

1. Nyalakan MySQL (Laragon), lalu buat database `getproject` dan `getproject_test`.
2. Siapkan aplikasi:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm run build
php artisan serve --port=8010
```

3. Buka http://localhost:8010.

`php artisan db:seed` membuat akun `manager` dan `joko` jika belum ada akun. Passwordnya diambil dari `MANAGER_PASSWORD` dan `TEKNISI_PASSWORD` di `.env`. Jika kosong, password acak ditampilkan sekali di terminal. Ganti keduanya lewat halaman Profil.

Data contoh untuk percobaan: `php artisan db:seed --class=DemoSeeder` (ditolak di server production).

## Hak akses

| | Manager | Teknisi |
|---|---|---|
| Project | Semua | Yang ia pegang, tanpa nilai project |
| Kas bon, pembelian, operasional | Semua | Pada project yang ia pegang; edit hanya buatannya |
| Pengembalian sisa kas bon | Catat dan hapus | Lihat pada project yang ia pegang |
| Jasa, laporan, faktur, CSV, pengguna, pengaturan, hapus data | Ya | Tidak |

Sisa kas bon = diminta - dipakai - dikembalikan (`App\Models\Kasbon`). Uang yang dikembalikan bukan pengeluaran project, dan membuat batas kas bon project lega lagi (`Project::kasbonHeld()`).

Aturan lengkap ada di `../docs/superpowers/specs/2026-12-23-getproject-laravel-design.md`.

## Berkas dan backup

Berkas penawaran dan foto bukti ada di `storage/app/private`. Backup harus mencakup folder itu dan database `getproject`.

## Pembaruan server

Setiap push ke `main` dites di GitHub Actions. Jika lulus, paketnya dikirim ke hosting dan dipasang otomatis oleh `perbarui.sh` di sana. `.env`, database, dan berkas unggahan dipertahankan, dan database di-backup sebelum pembaruan. Jika pemasangan gagal, kode versi sebelumnya dipakai kembali. Catatannya ada di `perbarui.log`, satu tingkat di atas folder aplikasi.

Jangan mengedit file langsung di hosting, karena akan tertimpa pembaruan berikutnya. `perbarui.sh` di hosting adalah salinan dari `deploy/perbarui.sh` dan tidak ikut diperbarui otomatis.

## Tes

```bash
php artisan test
```

Tes mengosongkan database `getproject_test` dan menolak berjalan pada database lain.

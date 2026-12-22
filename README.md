# SantriQ

Aplikasi administrasi pesantren: rayon dan kamar, santri, tahun akademik, absensi Diniyah dan Pengajian, pelanggaran, serta izin santri.

Dibuat dengan Laravel 13 (Blade). Membutuhkan **PHP 8.3 ke atas** dan Composer. Aset tampilan sudah jadi di `public/build`, sehingga tidak perlu Node.js.

## Pemasangan baru

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # password admin@admin.com ditampilkan sekali
php artisan serve
```

Database bawaannya SQLite. Untuk MySQL/MariaDB, sesuaikan `DB_*` di `.env`.

## Memperbarui pemasangan lama

1. Backup database dan file `.env`.
2. Pastikan server memakai PHP 8.3 ke atas.
3. Ambil kode terbaru, lalu:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan optimize:clear
   php artisan migrate --force
   ```

4. Semua pengguna perlu login ulang.
5. Jika password `admin@admin.com` masih `password`, segera ganti lewat menu Pengguna.

## Hak akses

| Role | Akses (selain dashboard) |
|---|---|
| `pusat` | Semua menu |
| `diniyah` | Absensi Diniyah |
| `pengajian` | Absensi Pengajian |
| `kamtib` | Absensi Diniyah dan Pengajian, pelanggaran santri, izin santri |

## Tes

```bash
php artisan test
```

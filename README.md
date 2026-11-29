# Aplikasi Catatan Pribadi - Belajar Laravel 30 Hari

Aplikasi manajemen catatan pribadi dibuat sebagai latihan Laravel selama 30 hari.

## Fitur
- Login & register pengguna (Laravel Breeze)
- Tambah, edit, hapus catatan dengan validasi dan upload lampiran
- Catatan pribadi per pengguna
- Arsipkan & pulihkan catatan
- Pencarian, pengurutan, dan pagination
- Ekspor ke CSV dan impor dari CSV

## Cara Menjalankan
1. Clone repositori ini
2. Jalankan: `composer install`
3. Salin `.env.example` jadi `.env`, lalu sesuaikan konfigurasi database
4. Jalankan: `php artisan key:generate`
5. Jalankan migrasi: `php artisan migrate`
6. Jalankan: `php artisan storage:link`
7. Jalankan server: `php artisan serve`

## Dibuat dengan
- Laravel 13
- PHP 8.3
- MySQL
- Bootstrap 5

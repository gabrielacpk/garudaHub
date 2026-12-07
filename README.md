# Garuda-Hub (Laravel MVC)

Aplikasi web lelang proyek IT berbasis **Laravel MVC** yang direfaktor dari repositori referensi `https://github.com/diksy/garudaHub`. Klien dapat memasang proyek, developer dapat mengajukan penawaran, klien dapat memilih pemenang (yang otomatis menutup proyek), dan admin dapat mengelola status proyek serta pengguna.

## Peringatan

- Proyek ini ditujukan untuk **pembelajaran lokal** dengan data dummy (`example.com`). Jangan dipasang di server publik tanpa penyesuaian keamanan produksi.

## Fitur Utama

- **Daftar & Pencarian Proyek**: Menampilkan seluruh proyek lengkap dengan judul, status (`terbuka`/`ditutup`), kategori, nama klien, rentang budget (format Rupiah), batas lelang, jumlah penawaran, dan deskripsi singkat, serta kolom pencarian berdasarkan judul atau kategori.
- **Autentikasi & Sesi Database**: Halaman Daftar (`/register`) untuk peran `klien` atau `developer` dan Masuk (`/login`) menggunakan tabel `users` dan `sessions`.
- **Pasang Proyek & Penawaran (Bid)**: Klien dapat membuat proyek baru (`/projects/create`), developer dapat mengirim maksimal 1 penawaran per proyek saat lelang terbuka, dan pemilik proyek dapat memilih pemenang yang menutup proyek (`ditutup`).
- **Dasbor per Peran & Panel Admin**: Dasbor klien menampilkan daftar proyek milik sendiri; dasbor developer menampilkan status penawaran yang diajukan; panel admin (`/admin`) menyediakan pengelolaan status proyek (`terbuka`/`ditutup`), hapus proyek, serta pengelolaan peran dan akun pengguna.

## Struktur Arsitektur MVC

- `app/Models/`: `User`, `Project`, `Bid` dengan relasi Eloquent (`hasMany`, `belongsTo`, `hasOne`), scope pencarian, dan accessor format Rupiah.
- `app/Http/Controllers/`: `AuthController`, `ProjectController`, `BidController`.
- `database/migrations/` & `database/seeders/`: Skema relasional `users`, `sessions`, `projects`, `bids`, serta `DatabaseSeeder` berisi data dummy (8 pengguna, 8 proyek, 15 penawaran).
- `resources/views/`: Blade template berbahasa Indonesia dengan layout utama (`layouts/app.blade.php`) beraksen header `#7a1020`.
- `routes/web.php`: Pemetaan rute berbasis middleware `auth`.

## Cara Menjalankan Lokal

1. Pastikan PHP 8.3+ dan Composer terpasang, lalu jalankan instalasi dependensi:
   ```sh
   composer install
   ```
2. Salin `.env.example` ke `.env` (jika belum ada) dan buat app key:
   ```sh
   php artisan key:generate
   ```
3. Jalankan migrasi dan seeder data dummy:
   ```sh
   php artisan migrate:fresh --seed
   ```
4. Jalankan server pengembangan dan pengujian:
   ```sh
   php artisan serve
   php artisan test
   ```

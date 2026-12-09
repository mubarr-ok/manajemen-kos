# KosKita

Aplikasi web untuk mengelola kamar kos, penghuni, dan pembayaran sewa. Dibuat dengan Laravel 12, Blade, dan Tailwind CSS.

## Fitur

- Ringkasan pemasukan, status kamar, pembayaran yang belum tercatat, dan jatuh tempo.
- Kelola kamar dan penghuni, termasuk catatan pindah penghuni.
- Catat dan cari riwayat pembayaran, dengan filter dan pengurutan.
- Tampilan responsif dengan tema terang dan gelap.

## Persyaratan

- PHP 8.2+
- Composer
- Node.js dan npm
- MySQL (misalnya dari XAMPP) atau SQLite

## Menjalankan secara lokal

1. Pasang dependensi PHP dan salin konfigurasi:

   ```sh
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Untuk MySQL, buat database bernama `koskita`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`. Untuk SQLite, ubah `DB_CONNECTION=sqlite` dan buat file database:

   ```sh
   touch database/database.sqlite
   ```

3. Siapkan database dan aset:

   ```sh
   php artisan migrate --seed
   npm install
   npm run build
   ```

4. Jalankan aplikasi:

   ```sh
   php artisan serve
   ```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Selama mengembangkan UI, jalankan `npm run dev` di terminal lain sebagai pengganti `npm run build`.

## Desain

Panduan token, layout, komponen, dan perilaku UI tersedia di [DESIGN.md](DESIGN.md).

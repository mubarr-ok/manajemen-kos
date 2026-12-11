<div align="center">

# KosKita

**Kelola kamar, penghuni, dan pembayaran kos dalam satu tempat.**

Aplikasi manajemen kos berbasis Laravel dengan tampilan responsif berbahasa Indonesia.

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![UI](https://img.shields.io/badge/UI-responsive-C8F135?labelColor=493628)](DESIGN.md)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-493628)](#menjalankan-di-lokal)

[Mulai menggunakan](#menjalankan-di-lokal) · [Panduan UI](DESIGN.md) · [Fitur](#fitur)

</div>

---

<p align="center">
  <img src="docs/assets/koskita-overview.svg" alt="Pratinjau dashboard KosKita: kartu ringkasan, status kamar, dan pembayaran yang perlu ditindaklanjuti" width="100%">
</p>
<p align="center"><sub>Ilustrasi UI desktop KosKita. Angka dan nama pada gambar hanya contoh.</sub></p>

## Ringkasan

KosKita membantu pemilik kos melihat kondisi operasional harian tanpa berpindah-pindah catatan. Dashboard menyorot pemasukan dan pembayaran yang perlu ditindaklanjuti, sementara data kamar, penghuni, dan riwayat pembayaran dikelola dari halaman masing-masing.

## Fitur

| Bagian | Yang bisa dilakukan |
|---|---|
| **Ringkasan** | Pantau pemasukan, okupansi, kamar kosong, pembayaran belum tercatat, dan tanggal penting. |
| **Data kamar** | Tambah, ubah, dan hapus kamar kosong; lihat harga, catatan, serta status tiap kamar. |
| **Penghuni kos** | Kelola data penghuni, alihkan kamar, dan simpan riwayat saat penghuni pindah. |
| **Pembayaran** | Catat nominal secara manual, cari dan filter riwayat, lalu urutkan sesuai kebutuhan. |

Tampilan mendukung tema terang dan gelap. Pada ponsel, navigasi dibuka melalui menu samping.

## Teknologi

- Laravel 12 dan PHP 8.2+
- Blade
- Tailwind CSS 4 dan Vite
- MySQL atau SQLite

## Menjalankan di lokal

### Persiapan

Pastikan PHP, Composer, Node.js, npm, dan MySQL (atau SQLite) sudah tersedia.

### Instalasi

1. Ambil kode dan pasang dependensi:

   ```sh
   git clone https://github.com/mubarr-ok/manajemen-kos.git
   cd manajemen-kos
   composer install
   npm install
   ```

2. Siapkan konfigurasi aplikasi:

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

3. Siapkan database:

   - **MySQL:** buat database `koskita`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada file `.env`.
   - **SQLite:** ubah `DB_CONNECTION=sqlite`, lalu buat file database:

     ```sh
     touch database/database.sqlite
     ```

4. Jalankan migrasi, data contoh, dan build aset:

   ```sh
   php artisan migrate --seed
   npm run build
   ```

5. Mulai server Laravel:

   ```sh
   php artisan serve
   ```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000).

> **Pengembangan UI:** jalankan `npm run dev` di terminal kedua agar perubahan CSS dimuat langsung. Perintah ini menggantikan `npm run build` selama proses pengembangan.

> **Keamanan:** jangan unggah file `.env` atau membagikan kredensial database. Gunakan `.env.example` sebagai template.

## Struktur proyek

```text
app/                 Controller, model, dan middleware
database/migrations/ Skema tabel
database/seeders/    Data contoh
resources/views/     Halaman Blade
resources/css/       Entry stylesheet Vite
public/css/          Gaya komponen aplikasi
docs/assets/         Ilustrasi UI untuk dokumentasi
routes/web.php       Rute halaman
DESIGN.md            Panduan UI dan token desain
```

## Panduan desain

Lihat [DESIGN.md](DESIGN.md) untuk palet warna, tipografi, layout responsif, komponen, aksesibilitas, dan motion yang dipakai aplikasi.

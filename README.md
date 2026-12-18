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
| **Dashboard** | Filter periode dan kamar, pantau pemasukan, okupansi, sewa belum tercatat, tren enam bulan, ketepatan pembayaran, serta tindak lanjut. |
| **Data kamar** | Tambah, ubah, dan hapus kamar kosong; lihat harga, catatan, serta status tiap kamar. |
| **Penghuni kos** | Kelola data penghuni, alihkan kamar, dan simpan riwayat saat penghuni pindah. |
| **Pembayaran** | Catat nominal secara manual, cari dan filter riwayat, lalu urutkan sesuai kebutuhan. |
| **Simulasi** | Uji stress okupansi/biaya, kenaikan tarif, dan renovasi dari data operasional KosKita; simpan, bandingkan, dan ekspor skenario. |
| **Impor** | Unggah CSV/XLSX, tinjau setiap baris, lalu konfirmasi sebelum transaksi ditambahkan. |
| **Akses pemilik** | Login terlindungi; pembuatan akun melalui perintah Artisan, tanpa pendaftaran publik. |

Dashboard memakai data warehouse sederhana untuk tren dan KPI; ETL juga dapat dijalankan harian. Tampilan mendukung tema terang dan gelap. Pada ponsel, navigasi dibuka melalui menu samping.

## Teknologi

- Laravel 12 dan PHP 8.2+
- XLSX: pembaca OOXML memakai ekstensi PHP ZIP/XML bawaan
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

5. Buat akun pemilik melalui terminal. Perintah meminta nama, email, dan kata sandi:

   ```sh
   php artisan koskita:owner
   ```

6. Mulai server Laravel:

   ```sh
   php artisan serve
   ```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000).

Untuk memperbarui data warehouse secara manual, jalankan `php artisan dw:refresh`. Aplikasi juga menjadwalkan pembaruan harian; lingkungan produksi perlu menjalankan Laravel Scheduler (`php artisan schedule:work` untuk pengembangan, atau cron scheduler di server).

### Simulasi

Simulasi memakai kamar, penghuni, tarif kontrak, dan keputusan kontrak di aplikasi. Lengkapi tipe AC/kamar mandi pada Data kamar, catat tarif serta durasi di Data penghuni, lalu buka **Simulasi → Status data** untuk memasukkan profil biaya awal. Setiap perubahan biaya menyimpan versi baru agar skenario lama tetap dapat ditelusuri. Data sintetis di `tests/Fixtures` hanya dipakai untuk pengujian; workbook contoh tidak menjadi baseline produksi.

Lihat [model simulasi](docs/SIMULASI-MODEL.md) untuk sumber data, rumus, asumsi, dan batasan yang masih berlaku.

> **Pengembangan UI:** jalankan `npm run dev` di terminal kedua agar perubahan CSS dimuat langsung. Perintah ini menggantikan `npm run build` selama proses pengembangan.

> **Keamanan:** jangan unggah file `.env` atau membagikan kredensial database. Gunakan `.env.example` sebagai template.

## Struktur proyek

```text
app/                 Controller, model, layanan impor dan ETL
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

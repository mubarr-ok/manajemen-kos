<div align="center">

# KosKita

**Kelola kamar, penghuni, dan pembayaran kos dalam satu tempat.**

Aplikasi manajemen kos berbasis Laravel dengan tampilan responsif berbahasa Indonesia.

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![UI](https://img.shields.io/badge/UI-responsive-C8F135?labelColor=493628)](DESIGN.md)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-493628)](#menjalankan-di-lokal)

[Mulai menggunakan](#menjalankan-di-lokal) · [Panduan UI](DESIGN.md) · [Alur pengguna](docs/USERFLOW.md) · [Fitur](#fitur)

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
| **Dashboard** | Filter periode dan tipe kamar, pantau pemasukan, kontrak yang segera berakhir, sewa belum tercatat, kamar tersedia, tren enam bulan, serta tindak lanjut. Kartu dan grafik membuka rincian terkait. |
| **Data kamar** | Tambah dan ubah kamar, filter berdasarkan tipe/ketersediaan, buka detail penghuni dan pembayaran, serta hapus kamar kosong. |
| **Penghuni kos** | Kelola data penghuni dan kontrak. Menandai penghuni pindah mempertahankan riwayatnya. |
| **Pembayaran** | Catat nominal secara manual, cari dan filter riwayat, urutkan catatan, atau impor transaksi melalui tombol di halaman Pembayaran. |
| **Simulasi** | Simulasi kenaikan tarif menggunakan baseline kamar, kontrak, dan biaya. Hasil dapat disimpan, dibandingkan, dan diekspor. Respons penghuni adalah asumsi. |
| **Data kompetitor** | Unggah snapshot kompetitor CSV atau Excel pada halaman Simulasi. Tarif dan ketersediaan AC dipakai sebagai pembanding skenario kenaikan harga. |
| **Akses pemilik** | Login terlindungi; pembuatan akun melalui perintah Artisan, tanpa pendaftaran publik. |

Dashboard memakai data warehouse sederhana untuk tren dan KPI; ETL juga dapat dijalankan harian. Aksi hapus dan pindah memiliki snackbar **Urungkan** selama lima detik sebelum permintaan dikirim. Tampilan mendukung tema terang dan gelap. Pada ponsel, navigasi dibuka melalui menu samping.

## Teknologi

- Laravel 12 dengan PHP 8.4.1 atau lebih baru sesuai `composer.lock`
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

Spesifikasi kebutuhan produk saat ini ada di [PRD.md](PRD.md).

Lihat [User Flow](docs/USERFLOW.md) untuk alur login, pengelolaan kamar/penghuni/pembayaran, impor, dashboard, dan simulasi.

### Simulasi dan data baseline

Simulasi kenaikan tarif memakai kamar, kontrak, dan biaya dari aplikasi atau baseline workbook. Lengkapi tipe kamar dan data kontrak, lalu buka **Data dan asumsi simulasi** untuk meninjau cakupan baseline dan mengisi profil biaya. Perubahan profil biaya menyimpan versi baru agar skenario lama tetap dapat ditelusuri.

Untuk mengisi baseline yang belum ada dari workbook operasional, jalankan setelah migrasi:

```sh
php artisan kos:import-baseline /path/ke/dataset-kos.xlsx
```

Workbook perlu memiliki sheet `Kamar`, `Kontrak_Penghuni`, `Biaya_Tetap`, dan `Biaya_Variabel`. Impor menambahkan kamar yang belum terdaftar dan melengkapi atribut kamar yang kosong tanpa mengganti nilai yang sudah ada. Kontrak masa depan dan kontrak yang bertabrakan dengan masa tinggal penghuni aplikasi dilewati. Riwayat kontrak anonim disimpan memakai kode penghuni dari workbook. Profil biaya dari workbook hanya dimasukkan jika belum ada profil biaya tersimpan.

Pada halaman **Simulasi**, bagian **Data kompetitor** menyediakan template CSV dan unggah CSV/XLSX. CSV menggunakan kolom `nama_kos`, `harga_bulanan`, `ada_ac`, dan opsional `jarak_km`. Untuk Excel, gunakan sheet `Kompetitor_3km` dengan kolom wajib `nama_kos`, `harga_bulanan`, dan `ada_ac`. Setiap unggahan menjadi snapshot pembanding terbaru; unggahan yang sama tidak menggandakan data.

Impor pembayaran tersedia dari tombol **Impor pembayaran** di halaman Pembayaran. Unggah CSV/XLSX hingga 5 MB dan 2.000 baris data, periksa baris dan alasan validasinya, lalu konfirmasi untuk menambah transaksi. Maksimal 10 batch dapat menunggu pemeriksaan; batch yang belum diproses dapat dibatalkan. Endpoint impor dibatasi tiga permintaan per menit.

Lihat [model simulasi](docs/SIMULASI-MODEL.md) untuk sumber data, rumus, asumsi, dan batasan yang masih berlaku.

> **Pengembangan UI:** jalankan `npm run dev` di terminal kedua agar perubahan CSS dimuat langsung. Perintah ini menggantikan `npm run build` selama proses pengembangan.

> **Keamanan:** jangan unggah file `.env` atau membagikan kredensial database. Gunakan `.env.example` sebagai template.

### Konfigurasi produksi

Sebelum membuka aplikasi melalui internet, gunakan HTTPS dan pastikan `.env` produksi memuat `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` dengan alamat HTTPS, dan `SESSION_SECURE_COOKIE=true`. Jangan gunakan kredensial database bawaan atau kata sandi pemilik yang mudah ditebak. Atur reverse proxy tepercaya, backup database, serta izin tulis hanya untuk direktori `storage` dan `bootstrap/cache`.

Per 27 Desember 2026, `composer audit --locked --no-dev` masih melaporkan advisory keamanan pada beberapa dependensi produksi. Tinjau dan perbarui dependensi yang terdampak sebelum deployment internet-facing; pembaruan Carbon saja belum menyelesaikan seluruh advisory.

#### Deployment di Vercel

Gunakan root repositori sebagai **Root Directory**. [vercel.json](vercel.json) mengatur build Vite dan menjalankan [api/index.php](api/index.php) dengan PHP 8.5. Isi `APP_KEY` yang tetap, `APP_URL` berawalan HTTPS, serta konfigurasi MySQL di **Environment Variables** untuk lingkungan yang dituju. File `.env` lokal dikecualikan dari deployment.

Saat fungsi dimulai, KosKita menyiapkan cache Laravel dan Blade di `/tmp/koskita`. Setiap instance punya ruang sementara sendiri. Gunakan `SESSION_DRIVER=cookie` (bawaan di Vercel) atau penyimpanan sesi bersama yang sudah disiapkan. Jika log memuat `[KosKita bootstrap]`, periksa exception pertama pada request yang sama di **Runtime Logs**.

## Struktur proyek

```text
app/                 Controller, model, layanan impor dan ETL
database/migrations/ Skema tabel
database/seeders/    Data contoh
resources/views/     Halaman Blade
resources/css/       Entry stylesheet Vite
public/css/          Gaya komponen aplikasi
docs/assets/         Ilustrasi UI untuk dokumentasi
docs/USERFLOW.md     Diagram alur pengguna
routes/web.php       Rute halaman
DESIGN.md            Panduan UI dan token desain
```

## Panduan desain

Lihat [DESIGN.md](DESIGN.md) untuk palet warna, tipografi, layout responsif, komponen, aksesibilitas, dan motion yang dipakai aplikasi.

<div align="center">

# KosKita

**Kelola kamar, penghuni, dan pembayaran kos dalam satu tempat.**

Aplikasi manajemen kos berbasis Laravel dengan tampilan responsif berbahasa Indonesia.

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![UI](https://img.shields.io/badge/UI-responsive-C8F135?labelColor=493628)](DESIGN.md)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-493628)](#menjalankan-di-lokal)

[Mulai menggunakan](#menjalankan-di-lokal) · [Panduan simulasi](#simulasi-kenaikan-tarif) · [Vercel](#deployment-di-vercel) · [PRD](PRD.md) · [Panduan UI](DESIGN.md) · [Alur pengguna](docs/USERFLOW.md)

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
| **Simulasi** | Uji kenaikan tarif dengan data operasional dan asumsi sintetis untuk isian yang belum tersedia. Simpan rencana, bandingkan hingga tiga skenario, lalu ekspor CSV atau XLSX. |
| **Data kos pembanding** | Unggah CSV atau XLSX. Bandingkan tarif akhir dengan median harga kos di sumber data aktif. |
| **Akses pemilik** | Masuk melalui `/masuk`. Pengelola membuat akun lewat Artisan. Semua pemilik mengakses data kos yang sama. |

Dashboard memakai gudang data untuk tren dan indikator utama. Laravel menjadwalkan pembaruan setiap hari. Aksi hapus dan pindah memiliki snackbar **Urungkan** selama lima detik sebelum permintaan dikirim. Tampilan mendukung tema terang dan gelap. Pada ponsel, navigasi dibuka melalui menu samping.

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

1. Unduh kode dan pasang dependensi.

   ```sh
   git clone https://github.com/mubarr-ok/manajemen-kos.git
   cd manajemen-kos
   composer install
   npm ci
   ```

2. Siapkan konfigurasi dan kunci aplikasi lokal.

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

3. Pilih database di `.env`. Untuk MySQL, buat database `koskita`, gunakan `DB_CONNECTION=mysql`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Untuk SQLite, gunakan `DB_CONNECTION=sqlite`, hapus baris `DB_DATABASE=koskita` agar Laravel memakai jalur bawaan, lalu jalankan `touch database/database.sqlite`.

4. Buat tabel dan bangun aset tampilan.

   ```sh
   php artisan migrate
   npm run build
   ```

   Untuk mencoba aplikasi pada database lokal kosong, jalankan `php artisan db:seed`. [DatabaseSeeder](database/seeders/DatabaseSeeder.php) mengisi kamar, penghuni, kontrak, dan pembayaran, lalu memperbarui gudang data. Seeder dapat memperbarui catatan yang cocok. Lewati langkah opsional ini jika database sudah berisi data operasional.

5. Buat akun pemilik. Masukkan nama, email, dan kata sandi minimal 12 karakter. **Email yang sudah terdaftar akan memperbarui nama dan kata sandi akun tersebut.**

   ```sh
   php artisan koskita:owner
   ```

6. Jalankan server Laravel.

   ```sh
   php artisan serve
   ```

Buka [KosKita lokal](http://127.0.0.1:8000) dan pilih **Masuk**. Untuk mengembangkan tampilan, jalankan `npm run dev` di terminal kedua agar perubahan CSS dimuat langsung.

Untuk memperbarui data warehouse secara manual, jalankan `php artisan dw:refresh`. Aplikasi juga menjadwalkan pembaruan harian; lingkungan produksi perlu menjalankan Laravel Scheduler (`php artisan schedule:work` untuk pengembangan, atau cron scheduler di server).

## Simulasi kenaikan tarif

Buka **Dashboard → Simulasikan kenaikan tarif**. Periksa baris **Sumber** di bawah ringkasan pengaturan sebelum membandingkan dua hasil.

| Sumber yang muncul | Data yang dipakai untuk menghitung |
|---|---|
| **Data operasional KosKita** | Jumlah kamar, tarif, dan riwayat kontrak mengikuti aplikasi. Penghuni tanpa catatan kontrak terpisah tetap dihitung. |
| **Hunian dan tarif** | Proyeksi memakai penghuni aktif. Kontrak anonim dari impor yang sudah selesai hanya melengkapi riwayat sebelum catatan operasional pertama tiap kamar. Tarif mengikuti kontrak, lalu tarif penghuni, lalu harga kamar. |
| **Biaya** | Profil manual yang sudah berlaku diutamakan. Berikutnya, KosKita memakai pasangan biaya tetap dan variabel terbaru yang sudah berlaku dari Excel, lalu profil impor. Biaya variabel mengikuti jumlah kamar AC dan Non-AC yang terisi. |
| **Asumsi sintetis** | KosKita melengkapi isian yang kosong, termasuk jadwal perpanjangan, biaya dan respons kenaikan tarif. Nilai nol yang sengaja diisi tetap berlaku. |
| **Data sintetis untuk kamar dan kontrak** | Jika aplikasi belum punya kamar, simulasi menggunakan kamar dan kontrak dari berkas simulasi atau data sintetis bawaan. |

Buka **Data dan asumsi simulasi** untuk melihat sumber tiap kelompok data. Perhitungan tidak menambahkan kamar, penghuni, atau pembayaran ke database operasional. [Rincian asumsi](docs/SIMULASI-MODEL.md#sumber-data) menjelaskan nilai cadangan yang digunakan.

Pilih kenaikan dalam persen atau rupiah, lama proyeksi, waktu penerapan, dan reaksi penghuni. Gunakan **Perbarui hasil** setelah mengetik angka sendiri. **Simpan rencana** menampilkan ringkasan pilihan dan meminta nama sepanjang 1–120 karakter. Saat menyimpan, aplikasi menghitung ulang dengan data terbaru dan mempertahankan pengaturan pada halaman hasil. Tarif kamar dan tagihan penghuni tidak berubah. **Salin Pesan WhatsApp** hanya menyalin draf.

### Impor Excel untuk simulasi

Siapkan berkas secara terpisah dari repositori. Di terminal Mac, sesuaikan jalur berikut dengan lokasi berkas. Jalankan validasi terlebih dahulu.

```sh
FILE="$HOME/Downloads/simulasi_kenaikan_harga_kos.xlsx"
php artisan simulasi:import "$FILE" --source=whatif --dry-run
```

Jika validasi berhasil dan tujuan Anda adalah database lokal, jalankan perintah berikut.

```sh
php artisan simulasi:import "$FILE" --source=whatif
```

[Pengimpor](app/Services/Simulasi/ImportDataset.php) memerlukan tujuh lembar kerja dengan kolom yang sesuai. Gunakan `Kamar`, `Kontrak_Penghuni`, `Biaya_Tetap`, `Biaya_Variabel`, `Kompetitor_3km`, `Param_Skenario`, dan `Asumsi`. Perintah menyimpan salinan di `sim_datasets` dan `sim_records`. Impor berulang dengan sumber dan isi berkas identik dilewati secara bawaan. Berkas `whatif` menyediakan asumsi dan data pelengkap tanpa menimpa kamar atau kontrak operasional.

> **Jika hasil berbeda antara localhost dan Vercel**, cocokkan data operasional, profil biaya, berkas impor, bulan mulai, periode riwayat, dan pilihan simulasi. Isian kosong di tabel respons menggunakan kurva sintetis bawaan.

### Impor lain

| Tujuan | Cara dan dampak |
|---|---|
| Melengkapi data operasional | `php artisan kos:import-baseline "/lokasi/dataset-kos.xlsx"` dapat **menulis ke data operasional**. Perintah ini menambah kamar dan melengkapi atribut kosong, melewati kontrak masa depan atau yang bertabrakan, serta mengisi biaya jika belum ada profil. |
| Mengunggah pembanding harga | Di **Simulasi → Data, pengaturan lanjutan, dan rincian hitung → Data kos pembanding**, gunakan CSV atau lembar `Kompetitor_3km` dalam XLSX. Kolom wajib meliputi `nama_kos`, `harga_bulanan`, dan `ada_ac`. Kolom `jarak_km` opsional. Unggahan khusus pembanding mendapat prioritas atas pembanding dalam `whatif`. |
| Mengimpor transaksi | Di **Pembayaran → Impor pembayaran**, unggah CSV/XLSX hingga 5 MB dan 2.000 baris, tinjau hasil validasi, lalu konfirmasi atau batalkan. Maksimal 10 unggahan menunggu pemeriksaan per pemilik. Unggah dan konfirmasi masing-masing dibatasi tiga permintaan per menit. |

Riwayat impor pembayaran hanya mencatat unggahan dari alur pembayaran. Seeder dan impor simulasi tidak membuat entri di `import_batches` atau `import_rows`.

### Jatuh tempo pembayaran

Pada instalasi lama, jalankan [migrasi tanggal jatuh tempo](database/migrations/2026_12_28_000001_snapshot_payment_due_dates.php) melalui `php artisan migrate` sebelum mengaktifkan kode baru. Migrasi mengisi `payments.due_date` dari periode sewa dan `tenants.due_day` yang tersedia saat migrasi. Jadwal terdahulu yang sudah ditimpa tidak dapat direkonstruksi dari data tersebut.

Untuk pembayaran baru, aplikasi menetapkan tanggal saat pencatatan atau konfirmasi impor. KPI dan pembaruan gudang data membaca tanggal yang tersimpan. Pengujian tersedia di [PaymentDueDateTest](tests/Feature/PaymentDueDateTest.php).

Lihat [aturan produk](PRD.md#45-simulasi-kenaikan-tarif) dan [kode perhitungan](app/Services/Simulasi/RentIncreaseWhatIf.php) untuk menelusuri hasil.

## Konfigurasi produksi

> Simpan `.env` dan `.env.cloud` di luar Git. Gunakan `.env.example` sebagai templat tanpa kredensial.

Sebelum membuka aplikasi melalui internet, gunakan HTTPS dan pastikan `.env` produksi memuat `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` dengan alamat HTTPS, dan `SESSION_SECURE_COOKIE=true`. Jangan gunakan kredensial database bawaan atau kata sandi pemilik yang mudah ditebak. Atur reverse proxy tepercaya, backup database, serta izin tulis hanya untuk direktori `storage` dan `bootstrap/cache`.

Audit 27 Desember 2026 mencatat peringatan pada dependensi produksi. Jalankan kembali `composer audit --locked --no-dev` sebelum rilis dan tinjau temuan yang tersisa.

### Deployment di Vercel

Gunakan root repositori sebagai **Root Directory**. [vercel.json](vercel.json) mengatur build Vite dan menjalankan [api/index.php](api/index.php) dengan PHP 8.5. Isi `APP_KEY` yang tetap, `APP_URL` berawalan HTTPS, serta konfigurasi MySQL di **Environment Variables** untuk lingkungan yang dituju. File `.env` lokal dikecualikan dari deployment.

Saat fungsi dimulai, KosKita menyiapkan cache Laravel dan Blade di `/tmp/koskita`. Setiap instance punya ruang sementara sendiri. Gunakan `SESSION_DRIVER=cookie` (bawaan di Vercel) atau penyimpanan sesi bersama yang sudah disiapkan. Jika log memuat `[KosKita bootstrap]`, periksa exception pertama pada request yang sama di **Runtime Logs**.

### Akun dan simulasi di database cloud

Jalankan Artisan dari direktori proyek di komputer yang dapat mengakses MySQL cloud. Siapkan `.env.cloud` lokal dengan koneksi yang sama seperti lingkungan Vercel yang dituju. Periksa juga `DB_URL` bila diatur. Untuk koneksi yang memakai sertifikat `certs/isrgrootx1.pem`, atur `DB_SSL_ENABLED=true` sesuai [konfigurasi MySQL](config/database.php).

Pastikan `.env.cloud` tersedia sebelum menjalankan `--env=cloud`. Jika berkas hilang, Laravel dapat memuat `.env` lokal. Bersihkan cache konfigurasi lokal dan periksa status migrasi.

```sh
test -f .env.cloud && php artisan config:clear && php artisan migrate:status --env=cloud
```

Pastikan database tujuan sudah benar. Untuk database baru atau migrasi yang masih tertunda, tinjau migrasi lalu jalankan `php artisan migrate --env=cloud`. Setelah skema siap, jalankan hanya perintah yang diperlukan.

| Kebutuhan | Perintah dari terminal lokal |
|---|---|
| Membuat atau memperbarui akun pemilik | `php artisan koskita:owner --env=cloud` |
| Memvalidasi berkas tanpa menulis data | `php artisan simulasi:import "$HOME/Downloads/simulasi_kenaikan_harga_kos.xlsx" --source=whatif --env=cloud --dry-run` |
| Menyimpan berkas yang lolos validasi | `php artisan simulasi:import "$HOME/Downloads/simulasi_kenaikan_harga_kos.xlsx" --source=whatif --env=cloud` |

Buka ulang halaman Simulasi dan cocokkan nama berkas di baris **Sumber**. Perubahan database langsung berlaku untuk pengguna yang terhubung ke database tersebut. Langkah ini tidak memerlukan deployment ulang atau pemanggilan seeder.

## Struktur proyek

```text
app/                 Controller, model, layanan impor dan ETL
database/migrations/ Skema tabel
database/seeders/    Data awal operasional
resources/views/     Halaman Blade
resources/css/       Entry stylesheet Vite
public/css/          Gaya komponen aplikasi
docs/assets/         Ilustrasi UI untuk dokumentasi
docs/USERFLOW.md     Diagram alur pengguna
routes/web.php       Rute halaman
PRD.md               Ruang lingkup dan kriteria penerimaan
DESIGN.md            Panduan UI dan token desain
```

## Panduan desain

Lihat [DESIGN.md](DESIGN.md) untuk palet warna, tipografi, layout responsif, komponen, aksesibilitas, dan motion yang dipakai aplikasi.

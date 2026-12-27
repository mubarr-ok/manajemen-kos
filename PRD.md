# PRD — KosKita

**Versi:** 1.1
**Status:** Menggambarkan implementasi aplikasi per 27 Desember 2026
**Produk:** Sistem manajemen kos untuk pemilik/pengelola kos

> Lihat [User Flow](docs/USERFLOW.md) untuk jalur utama, percabangan, dan hasil setiap tindakan pengguna.

## 1. Ringkasan produk

KosKita adalah aplikasi web untuk mengelola kamar, penghuni, pembayaran, dan simulasi kenaikan tarif kos. Dashboard merangkum keadaan operasional dan menautkan angka penting ke daftar atau detail yang relevan. Aplikasi menggunakan Laravel, Blade, dan MySQL/SQLite.

## 2. Tujuan

- Memusatkan data kamar, masa tinggal penghuni, dan pembayaran sewa.
- Membantu pemilik menemukan kamar tersedia, pembayaran yang belum tercatat, dan kontrak yang segera berakhir.
- Menyediakan simulasi kenaikan tarif berbasis baseline operasional dan asumsi yang dapat ditinjau.
- Menjaga jejak data historis saat penghuni pindah atau kamar dihapus.

## 3. Pengguna dan akses

Pengguna utama adalah pemilik/pengelola kos. Halaman operasional dilindungi autentikasi. Tidak ada pendaftaran publik; akun pemilik dibuat melalui perintah Artisan. Aplikasi memakai bahasa Indonesia dan mendukung tema terang serta gelap.

## 4. Ruang lingkup fitur

### 4.1 Dashboard

Dashboard menampilkan:

- Pemasukan untuk periode terpilih dan perubahan dibanding bulan sebelumnya bila tersedia.
- Jumlah kontrak yang berakhir dalam 30 hari.
- Perkiraan sewa yang belum tercatat, dihitung dari tarif kamar.
- Jumlah kamar tersedia dari data keterisian terkini.
- Tren pemasukan enam bulan dan ringkasan ketepatan pembayaran.
- Tindak lanjut pembayaran, jatuh tempo tujuh hari ke depan, dan kontrak yang segera berakhir.
- Kartu kamar dengan status, penghuni, tarif, dan tautan ke detail kamar.
- Pembayaran terbaru.

Filter dashboard terdiri dari periode bulanan dan tipe kamar: semua tipe, AC, Non-AC, atau belum ditentukan. Filter tipe diterapkan pada metrik, grafik, daftar kamar, pembayaran, dan tindak lanjut. Kartu dan bulan pada grafik membuka rincian yang relevan.

### 4.2 Data kamar

Pengguna dapat menambah dan mengubah nama, tarif, tipe AC, kamar mandi, luas, lantai, dan catatan kamar. Daftar dapat difilter berdasarkan status tersedia/terisi dan tipe kamar. Detail kamar menampilkan fasilitas, penghuni aktif maupun historis, tanggal kontrak, dan pembayaran terkait.

Kamar yang masih ditempati tidak dapat dihapus. Kamar kosong dapat dihapus meskipun memiliki riwayat; riwayat penghuni dan pembayaran dipertahankan sesuai relasi datanya.

### 4.3 Penghuni

Pengguna dapat mencatat nama, kontak, kamar, tanggal mulai tinggal, tanggal akhir kontrak, tanggal jatuh tempo, dan tarif sewa. Data penghuni dapat diedit. Aksi **Tandai sudah pindah** mempertahankan riwayat dan melepaskan kamar. Daftar menyediakan filter kontrak yang berakhir dalam 30 hari.

### 4.4 Pembayaran

Pengguna dapat mencatat pembayaran untuk satu penghuni dan periode sewa. Nominal diisi manual dan boleh berbeda dari tarif; aplikasi memberi peringatan jika berbeda. Satu penghuni tidak boleh memiliki pembayaran ganda untuk periode yang sama.

Riwayat pembayaran mendukung pencarian, filter penghuni/periode, pengurutan berdasarkan tanggal, nama, nominal, dan periode, serta pagination maksimal 10 baris. Impor transaksi dilakukan melalui alur unggah, tinjau validasi, lalu konfirmasi. Unggahan CSV/XLSX dibatasi 5 MB dan maksimal 2.000 baris data per berkas. Endpoint unggah dan konfirmasi dibatasi tiga permintaan per menit; maksimal 10 batch periksa dapat menunggu per pemilik. Batch yang belum dikonfirmasi dapat dibatalkan dan tetap tersimpan di riwayat tanpa menambahkan pembayaran.

### 4.5 Simulasi kenaikan tarif

Fitur simulasi yang ditampilkan saat ini hanya **kenaikan tarif**. Skenario stress dan renovasi dapat tetap berada dalam kode, tetapi tidak tampil di antarmuka.

Input simulasi mencakup persentase atau nominal kenaikan, tanggal berlaku, penerapan saat perpanjangan atau langsung, horizon, masa kamar kosong, pembulatan, cakupan penghuni baru, tipe kamar, dan tingkat asumsi respons penghuni. Hasil dapat menampilkan proyeksi pendapatan/laba, keterisian, titik impas, sensitivitas, dan perbandingan dengan baseline. Respons penghuni merupakan asumsi, bukan prediksi.

Baseline memakai data kamar, kontrak, dan biaya. Halaman **Data dan asumsi simulasi** merangkum tipe kamar, cakupan baseline, kelengkapan tanggal kontrak, asumsi respons, dan profil biaya. Profil biaya disimpan berversi. Pengguna dapat menyimpan, membuka kembali, membandingkan, serta mengekspor skenario. Data kos pembanding dapat diimpor sebagai referensi harga bila digunakan pada hasil.

Simulasi tidak mengubah catatan operasional kamar, penghuni, atau pembayaran.

### 4.6 Undo tindakan hapus

Setelah konfirmasi penghapusan kamar atau pembayaran, dan setelah konfirmasi penghuni pindah, snackbar menyediakan **Urungkan** selama lima detik. Permintaan perubahan baru dikirim setelah waktu tersebut berakhir. Memilih Urungkan membatalkan permintaan sebelum data diubah.

### 4.7 Impor baseline

Perintah Artisan dapat mengimpor baseline kamar, kontrak, biaya tetap, dan biaya variabel dari workbook. Impor mengikuti aturan deduplikasi dan perlindungan data operasional yang diterapkan layanan impor.

### 4.8 Keamanan deployment

Sebelum aplikasi dibuka dari internet, lingkungan produksi harus menggunakan HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan cookie sesi `SESSION_SECURE_COOKIE=true`. Rahasia hanya disimpan pada environment server. Reverse proxy tepercaya, izin tulis direktori, dan backup perlu dikonfigurasi sesuai lingkungan deployment.

## 5. Aturan bisnis utama

1. Kamar dianggap tersedia jika tidak memiliki penghuni operasional aktif.
2. Penghuni pindah tetap tersimpan sebagai riwayat; aksi pindah tidak menghapus catatan penghuni.
3. Pembayaran dicatat manual, dapat berbeda dari tarif, dan selisihnya diberi peringatan.
4. Duplikasi pembayaran untuk tenant dan periode yang sama ditolak.
5. Jumlah kamar tersedia dashboard dan halaman kamar harus menggunakan definisi keterisian yang sama.
6. Data simulasi dan pembayaran sintetis tidak boleh dianggap sebagai transaksi operasional nyata.
7. Respons penghuni dalam simulasi ditampilkan sebagai asumsi sampai tersedia data pembanding riil.
8. Penghapusan dapat dibatalkan selama lima detik sebelum permintaan dikirim.
9. Pemeriksaan ketersediaan kamar dan penyimpanan penempatan penghuni dilakukan dalam transaksi dengan row lock agar request bersamaan tidak menempatkan dua penghuni aktif pada kamar yang sama.
10. Impor dibatasi jumlah baris, laju request, dan jumlah batch pemeriksaan yang belum selesai.

## 6. Kebutuhan nonfungsional

- Tampilan responsif desktop, tablet, dan ponsel; navigasi ponsel memakai drawer samping.
- Tema terang/gelap dengan kontras dan state kontrol yang jelas.
- Aksi utama dapat digunakan dengan keyboard dan memiliki label aksesibel.
- Tabel panjang memakai pagination dan tampilan mobile yang terbaca.
- Validasi server dilakukan untuk input dan impor.
- Rahasia aplikasi disimpan di `.env`, bukan di repository.
- Impor dari luar dibatasi ukuran dan jumlah baris, serta endpoint impor diberi rate limit.
- Operasi penempatan penghuni mengunci kamar selama transaksi pemeriksaan dan penyimpanan.
- Konfigurasi produksi menonaktifkan debug dan mengirim cookie sesi hanya lewat HTTPS.

## 7. Kriteria penerimaan ringkas

- Pengguna login dapat mengelola kamar, penghuni, dan pembayaran melalui halaman masing-masing.
- Filter tipe dashboard menghasilkan metrik dan daftar yang konsisten.
- Kamar tersedia dapat dibuka dari dashboard dengan filter relevan.
- Pembayaran duplikat untuk tenant/periode yang sama ditolak.
- Pembayaran dengan nominal berbeda dari tarif menampilkan peringatan.
- Aksi hapus/pindah menyediakan waktu undo lima detik sebelum request dikirim.
- Simulasi kenaikan tarif dapat dihitung dan hasilnya tidak mengubah data operasional.
- Halaman data/asumsi menjelaskan input yang digunakan dan mempertahankan pengeditan profil biaya.
- Berkas impor di atas 2.000 baris ditolak; batch tertunda ke-11 ditolak sampai batch sebelumnya diselesaikan atau dibatalkan.
- Dua request penempatan bersamaan tidak menghasilkan dua penghuni aktif di satu kamar pada MySQL.

## 8. Di luar ruang lingkup antarmuka saat ini

- Skenario simulasi stress dan renovasi tidak ditampilkan.
- Pembayaran online/payment gateway dan pengingat otomatis kepada penghuni.
- Portal mandiri penghuni dan pendaftaran akun publik.
- Prediksi respons kenaikan tarif berdasarkan model statistik terkalibrasi.

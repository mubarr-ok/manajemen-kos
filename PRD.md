# PRD — KosKita

**Versi 1.2 · 28 Desember 2026**

Sistem manajemen kos untuk pemilik dan pengelola. Dokumen ini merangkum implementasi pada kode proyek.

[Instalasi dan impor](README.md) · [Panduan antarmuka](DESIGN.md) · [Alur pengguna](docs/USERFLOW.md)

## 1. Ringkasan produk

KosKita adalah aplikasi web untuk mengelola kamar, penghuni, pembayaran, dan simulasi kenaikan tarif kos. Dashboard merangkum keadaan operasional dan menautkan angka penting ke daftar atau detail yang relevan. Aplikasi menggunakan Laravel, Blade, dan MySQL/SQLite.

## 2. Tujuan

- Memusatkan data kamar, masa tinggal penghuni, dan pembayaran sewa.
- Membantu pemilik menemukan kamar tersedia, pembayaran yang belum tercatat, dan kontrak yang segera berakhir.
- Membantu pemilik menilai dampak kenaikan tarif terhadap laba dan keterisian kamar dengan sumber data dan asumsi yang dapat ditinjau.
- Menjaga jejak data historis saat penghuni pindah atau kamar dihapus.

## 3. Pengguna dan akses

Pemilik masuk melalui `/masuk`. Seluruh akun pemilik mengakses data kos yang sama. Pembuatan akun dilakukan melalui Artisan dengan nama, email, dan kata sandi minimal 12 karakter. Memakai kembali email yang sudah terdaftar memperbarui nama dan kata sandi pemilik.

Antarmuka menggunakan bahasa Indonesia serta mendukung tema terang dan gelap. Nama pemilik menandai akun aktif. Pengguna perlu mengonfirmasi **Keluar** untuk mengakhiri sesi.

## 4. Ruang lingkup fitur

### 4.1 Dashboard

Dashboard merangkum kondisi kos dan menyediakan akses ke rincian berikut.

- Pemasukan untuk periode terpilih dan perubahan dibanding bulan sebelumnya bila tersedia.
- Jumlah kontrak yang berakhir dalam 30 hari.
- Perkiraan sewa yang belum tercatat, dihitung dari tarif kamar.
- Jumlah kamar tersedia dari data keterisian terkini.
- Tren pemasukan enam bulan dan ringkasan ketepatan pembayaran.
- Tindak lanjut pembayaran, jatuh tempo tujuh hari ke depan, dan kontrak yang segera berakhir.
- Kartu kamar dengan status, penghuni, tarif, dan tautan ke detail kamar.
- Pembayaran terbaru.

Pemilik memilih bulan dan tipe kamar (semua tipe, AC, Non-AC, atau belum ditentukan). Filter tipe diterapkan pada metrik, grafik, daftar kamar, pembayaran, dan tindak lanjut. Kartu dan bulan pada grafik membuka rincian yang relevan.

### 4.2 Data kamar

Pengguna dapat menambah dan mengubah nama, tarif, tipe AC, kamar mandi, luas, lantai, dan catatan kamar. Daftar dapat difilter berdasarkan status tersedia/terisi dan tipe kamar. Detail kamar menampilkan fasilitas, penghuni aktif maupun historis, tanggal kontrak, dan pembayaran terkait.

Kamar yang masih ditempati tidak dapat dihapus. Pemilik dapat menghapus kamar kosong yang pernah ditempati. Riwayat penghuni dan pembayaran tetap tersimpan.

### 4.3 Penghuni

Pengguna dapat mencatat nama, kontak, kamar, tanggal mulai tinggal, tanggal akhir kontrak, tanggal jatuh tempo, dan tarif sewa. Data penghuni dapat diedit. Aksi **Tandai sudah pindah** mempertahankan riwayat dan melepaskan kamar. Daftar menyediakan filter kontrak yang berakhir dalam 30 hari.

### 4.4 Pembayaran

Pengguna dapat mencatat pembayaran untuk satu penghuni dan periode sewa. Pemilik dapat mengisi nominal secara manual. Aplikasi memberi peringatan jika nominal berbeda dari tarif. Satu penghuni tidak boleh memiliki pembayaran ganda untuk periode yang sama.

Saat transaksi dibuat, aplikasi menyimpan tanggal jatuh tempo berdasarkan bulan sewa dan jadwal penghuni saat pencatatan. Mengubah jadwal penghuni tidak mengubah tanggal pada pembayaran yang sudah tercatat. Tagihan yang belum dibayar mengikuti jadwal penghuni saat ini.

KPI **Pembayaran tepat waktu** mengikuti periode yang dipilih. Pembayaran hingga tanggal jatuh tempo termasuk tepat waktu. Tagihan yang belum dibayar baru dihitung terlambat mulai pukul 00.00 WIB pada hari berikutnya. Sebelum itu, tagihan tersebut belum masuk penyebut KPI. Panel **Tindak lanjut** menggunakan aturan yang sama untuk bulan berjalan, terlepas dari filter bulan.

Riwayat pembayaran mendukung pencarian, filter penghuni/periode, pengurutan berdasarkan tanggal, nama, nominal, dan periode, serta pagination maksimal 10 baris. Impor transaksi dilakukan melalui alur unggah, tinjau validasi, lalu konfirmasi. Unggahan CSV/XLSX dibatasi 5 MB dan maksimal 2.000 baris data per berkas. Unggah dan konfirmasi masing-masing dibatasi tiga permintaan per menit. Setiap pemilik dapat memiliki maksimal 10 unggahan yang menunggu pemeriksaan. Batch yang belum dikonfirmasi dapat dibatalkan dan tetap tersimpan di riwayat tanpa menambahkan pembayaran.

### 4.5 Simulasi kenaikan tarif

Pemilik membuka **Simulasikan kenaikan tarif** dari dashboard. Tujuannya adalah membandingkan tarif tetap dengan rencana kenaikan tanpa mengubah harga kamar, kontrak, penghuni, atau pembayaran.

#### Sumber perhitungan

| Kondisi | Aturan |
|---|---|
| Ada data operasional | Utamakan kamar, tarif, penghuni, kontrak dan profil biaya yang berlaku. Pertahankan setiap isian valid, termasuk biaya nol. |
| Keterisian awal | Hitung satu kontrak aktif per kamar. Kontrak impor anonim yang sudah berakhir hanya melengkapi riwayat sebelum catatan operasional pertama di kamar tersebut. |
| Tarif | Dahulukan tarif kontrak, lalu tarif penghuni dan harga kamar. |
| Biaya | Dahulukan profil manual yang sudah berlaku, lalu pasangan biaya tetap dan variabel terbaru yang sudah berlaku dari workbook, kemudian profil impor. Hitung ulang biaya variabel sesuai jumlah kamar terisi per tipe. |
| Ada isian kosong | Gunakan data yang dapat diturunkan dari catatan terkait, lalu asumsi sintetis untuk kekurangannya. Tandai sumber dan tanggal perpanjangan yang diperkirakan. |
| Belum ada catatan penghuni maupun kontrak | Gunakan kontrak sintetis untuk simulasi saja. Jangan menambahkan kontrak fiktif pada kamar kosong jika sudah ada riwayat operasional. |
| Belum ada kamar | Gunakan kamar dan kontrak dari satu salinan `whatif` atau `sintetis`. Jika tidak tersedia, gunakan data sintetis bawaan. |
| Pembanding atau respons belum lengkap | Prioritaskan unggahan khusus, lalu data dari berkas simulasi. Tandai asumsi sintetis. Jangan menyebut harga ilustrasi sebagai median pasar. |

Halaman **Data dan asumsi simulasi**, perhitungan dan penyimpanan rencana menggunakan aturan sumber yang sama. Simpan keterangan sumber bersama hasil. Asumsi sintetis tidak boleh mengubah data operasional.

#### Menghitung dan membaca hasil

1. Pemilik memilih kenaikan hingga 20% atau nominal setara maksimal 20% dari tarif rata-rata acuan. Pilihan cepat mencakup proyeksi 3, 6, atau 12 bulan, penerapan langsung atau saat perpanjangan, serta reaksi **Tenang**, **Normal**, atau **Sensitif**.
2. Periode riwayat acuan dapat diatur ke 3, 6, 12, atau 24 bulan. Pengaturan lanjutan mencakup bulan mulai, proyeksi hingga 24 bulan, masa kosong, pembulatan, tipe kamar, dan pengaruh pada penghuni baru.
3. Aplikasi membandingkan pemasukan berdasarkan tarif kontrak. Nominal pembayaran yang tercatat tetap menjadi acuan laporan penerimaan kas. Hasil simulasi menunjukkan tambahan laba kumulatif, pemasukan bulan terakhir, perkiraan kamar terisi, tarif rata-rata akhir, dan bulan impas jika tercapai.
4. Grafik dan daftar penghuni terdampak membantu pemilik meninjau dampak per bulan. Respons penghuni adalah asumsi. Jumlah kamar terisi dalam proyeksi dapat berupa pecahan.

#### Menyimpan dan menindaklanjuti

- **Simpan rencana** membuka dialog berisi empat pilihan aktif. Nama wajib diisi, maksimal 120 karakter. Nama kosong atau hanya spasi ditolak.
- Konfirmasi menghitung ulang hasil dari data terbaru, menyimpan parameter beserta hasil, dan mempertahankan pengaturan pada halaman setelah penyimpanan. Jika data berubah sejak pratinjau, hasil tersimpan dapat berubah.
- **Batal**, ikon tutup, Escape, atau klik di luar dialog menutupnya tanpa menyimpan. Pemilik dapat membuka kembali rencana, membandingkan hingga tiga skenario, serta mengunduh CSV atau XLSX.
- **Salin Pesan WhatsApp** menyalin draf ke papan klip. Pemilik meninjau dan mengirim pesan sendiri.

### 4.6 Mengurungkan penghapusan dan perpindahan

Setelah konfirmasi penghapusan kamar atau pembayaran, dan setelah konfirmasi penghuni pindah, snackbar menyediakan **Urungkan** selama lima detik. Permintaan perubahan baru dikirim setelah waktu tersebut berakhir. Memilih Urungkan membatalkan permintaan sebelum data diubah.

### 4.7 Pemisahan data awal dan impor

| Jalur | Data yang ditulis |
|---|---|
| Seeder awal | Kamar, penghuni, kontrak, pembayaran, dan pembaruan gudang data. |
| Impor simulasi `whatif` | Salinan berkas simulasi dan isi per lembar. Validasi saja tidak menulis data. Impor biasa melewati berkas dengan sumber dan isi identik. |
| Impor operasional | Kamar dan atribut yang belum tersedia, kontrak yang memenuhi syarat, serta biaya awal jika belum ada profil. |
| Impor pembayaran | Riwayat unggahan dan hasil pemeriksaan per baris. Transaksi baru ditambahkan setelah konfirmasi pemilik. |

Seeder dan impor simulasi tidak menambah riwayat unggahan pembayaran. Riwayat tersebut dapat kosong walaupun transaksi sudah ada. Lihat [panduan impor](README.md#impor-excel-untuk-simulasi).

### 4.8 Keamanan deployment

Sebelum aplikasi dibuka dari internet, lingkungan produksi harus menggunakan HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan cookie sesi `SESSION_SECURE_COOKIE=true`. Rahasia hanya disimpan pada environment server. Reverse proxy tepercaya, izin tulis direktori, dan backup perlu dikonfigurasi sesuai lingkungan deployment.

## 5. Aturan bisnis utama

1. Kamar dianggap tersedia jika tidak memiliki penghuni operasional aktif.
2. Penghuni pindah tetap tersimpan sebagai riwayat; aksi pindah tidak menghapus catatan penghuni.
3. Pembayaran dicatat manual, dapat berbeda dari tarif, dan selisihnya diberi peringatan.
4. Aplikasi menolak pembayaran kedua untuk penghuni dan periode yang sama.
5. Jumlah kamar tersedia dashboard dan halaman kamar harus menggunakan definisi keterisian yang sama.
6. Data simulasi dan pembayaran sintetis tidak boleh dianggap sebagai transaksi operasional nyata.
7. Data kos pembanding memberi konteks harga. Respons penghuni tetap merupakan asumsi skenario.
8. Penghapusan dapat dibatalkan selama lima detik sebelum permintaan dikirim.
9. Pemeriksaan ketersediaan kamar dan penyimpanan penempatan penghuni dilakukan dalam transaksi dengan row lock agar request bersamaan tidak menempatkan dua penghuni aktif pada kamar yang sama.
10. Impor pembayaran dibatasi menurut jumlah baris, frekuensi permintaan, dan jumlah unggahan yang belum selesai diperiksa.

## 6. Kebutuhan nonfungsional

- Tampilan responsif desktop, tablet, dan ponsel; navigasi ponsel memakai drawer samping.
- Tema terang/gelap dengan kontras dan state kontrol yang jelas.
- Aksi utama dapat digunakan dengan keyboard dan memiliki label aksesibel.
- Tabel panjang memakai pagination dan tampilan mobile yang terbaca.
- Validasi server dilakukan untuk input dan impor.
- Simpan rahasia aplikasi di konfigurasi lingkungan dan kecualikan dari Git.
- Impor pembayaran membatasi ukuran berkas, jumlah baris, dan frekuensi permintaan.
- Operasi penempatan penghuni mengunci kamar selama transaksi pemeriksaan dan penyimpanan.
- Konfigurasi produksi menonaktifkan debug dan mengirim cookie sesi hanya lewat HTTPS.

## 7. Kriteria penerimaan ringkas

- Pengguna login dapat mengelola kamar, penghuni, dan pembayaran melalui halaman masing-masing.
- Filter tipe dashboard menghasilkan metrik dan daftar yang konsisten.
- Kamar tersedia dapat dibuka dari dashboard dengan filter relevan.
- Aplikasi menolak pembayaran kedua untuk penghuni dan periode yang sama.
- Pembayaran dengan nominal berbeda dari tarif menampilkan peringatan.
- Aksi hapus/pindah menyediakan waktu undo lima detik sebelum request dikirim.
- Ringkasan dan halaman asumsi menunjukkan sumber yang dipakai, termasuk bagian sintetis. Impor ulang berkas identik dengan sumber yang sama tidak menggandakan baris.
- Dengan versi perhitungan, isi salinan, periode, bulan mulai, dan parameter yang sama, hasil tiap bulan di lokal dan cloud harus identik.
- Dialog **Simpan rencana** menolak nama kosong. Pembatalan tidak menambah skenario. Satu konfirmasi valid menambahkan satu rencana dengan pengaturan yang dipilih dan mempertahankan pengaturan itu setelah pengalihan.
- Menghitung atau menyimpan rencana tidak mengubah tarif dan transaksi operasional. Menyalin draf tidak mengirim pesan.
- Impor pembayaran menolak berkas di atas 2.000 baris dan unggahan tertunda ke-11 sampai unggahan sebelumnya diselesaikan atau dibatalkan.
- Dua request penempatan bersamaan tidak menghasilkan dua penghuni aktif di satu kamar pada MySQL.

## 8. Di luar ruang lingkup antarmuka saat ini

- Skenario simulasi stress dan renovasi tidak ditampilkan.
- Pembayaran online/payment gateway dan pengingat otomatis kepada penghuni.
- Portal mandiri penghuni dan pendaftaran akun publik.
- Prediksi respons kenaikan tarif berdasarkan model statistik terkalibrasi.

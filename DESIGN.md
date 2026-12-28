# DESIGN.md — KosKita

**Diperbarui 28 Desember 2026** · [Kebutuhan produk](PRD.md) · [Menjalankan proyek](README.md)

Panduan ini mengikuti [tampilan Blade](resources/views/) dan [gaya komponen](public/css/app.css) yang dimuat melalui [Vite](resources/css/app.css).

<div align="center">

**KosKita · Sistem visual**<br>
Warna hangat · Aksen lime · Navigasi samping · Kartu dan tabel responsif

</div>

<p align="center">
  <img src="docs/assets/koskita-overview.svg" alt="Sketsa visual dashboard KosKita untuk referensi palet, navigasi, kartu metrik, daftar kamar, dan pengingat pembayaran" width="100%">
</p>
<p align="center"><sub>Sketsa ini menunjukkan hierarki UI; data di dalamnya tidak mewakili data penghuni sebenarnya.</sub></p>

### UI dalam satu pandangan

| Area | Pola saat ini |
|---|---|
| **Kanvas** | Latar Mist dengan panel putih yang terpisah jelas |
| **Sorotan** | Lime menandai pemasukan di dashboard, tambahan laba di simulasi, dan opsi aktif |
| **Navigasi desktop** | Navigasi pill di topbar dan rail ikon di kiri |
| **Navigasi mobile** | Tombol Menu membuka drawer dari samping |
| **Kamar** | Kartu geser satu kolom per langkah |
| **Penghuni dan pembayaran** | Tabel berpaginasi yang berubah menjadi kartu di layar kecil |
| **Simulasi** | Empat pengaturan cepat, sumber data, proyeksi bulanan, dan dialog penyimpanan |

### Daftar isi

- [Arah produk](#arah-produk)
- [Prinsip visual](#prinsip-visual)
- [Warna dan token](#warna-dan-token)
  - [Tema gelap](#tema-gelap)
- [Tipografi](#tipografi)
- [Layout dan breakpoint](#layout-dan-breakpoint)
- [Komponen dan perilaku](#komponen-dan-perilaku)
  - [Navigasi](#navigasi)
  - [Dashboard](#dashboard)
  - [Simulasi](#simulasi)
    - [Dialog Simpan rencana](#dialog-simpan-rencana)
  - [Impor data](#impor-data)
  - [Autentikasi](#autentikasi)
  - [Kartu kamar dan carousel](#kartu-kamar-dan-carousel)
  - [Tabel dan pagination](#tabel-dan-pagination)
  - [Formulir dan picker](#formulir-dan-picker)
  - [Dialog dan konfirmasi](#dialog-dan-konfirmasi)
  - [Tombol, ikon, dan status](#tombol-ikon-dan-status)
- [Bentuk, jarak, dan elevasi](#bentuk-jarak-dan-elevasi)
- [Motion](#motion)
- [Aksesibilitas dan responsif](#aksesibilitas-dan-responsif)
- [Keamanan UI dan deployment](#keamanan-ui-dan-deployment)
- [Checklist perubahan UI](#checklist-perubahan-ui)

## Arah produk

KosKita adalah alat operasional pemilik kos. UI mengutamakan pengecekan pembayaran dan kondisi kamar, input cepat, serta riwayat yang mudah ditelusuri. Gaya visualnya hangat dan ringkas: kanvas abu hangat, permukaan putih, teks hitam, dan lime sebagai sorotan terbatas.

Ruang lingkup UI yang tersedia:

- **Dashboard:** filter periode dan tipe kamar, empat KPI, tren pemasukan enam bulan, ketepatan pembayaran, tindak lanjut, daftar kamar, dan pembayaran terbaru.
- **Data kamar:** kartu kamar berisi nomor, harga, catatan, status, dan aksi edit/hapus; filter tipe/ketersediaan dan halaman detail kamar.
- **Penghuni kos:** tabel penghuni, status aktif/pindah, edit dan konfirmasi pindah; formulir tambah penghuni.
- **Pembayaran:** ringkasan pemasukan, formulir pencatatan, pencarian, filter penghuni/periode, pengurutan riwayat, pagination, dan konfirmasi hapus.
- **Simulasi:** simulasi kenaikan tarif yang aktif. Skenario lain tidak ditampilkan. Hasil tidak mengubah data operasional.
- **Impor data:** unggah CSV/XLSX, tinjau baris dan alasan validasi, lalu konfirmasi penambahan pembayaran.
- **Akses pemilik:** halaman masuk dan keluar; tidak ada formulir pendaftaran publik.

Halaman publik berisi pengantar produk dan pratinjau berlabel data contoh. Login menyediakan pesan gagal umum dan mempertahankan email yang dimasukkan.

## Prinsip visual

1. **Utamakan informasi operasional.** Angka pemasukan, nama penghuni, kamar, tanggal jatuh tempo, dan status harus mudah dipindai.
2. **Putih memisahkan kelompok konten.** Panel putih berada di atas latar Mist; gunakan garis halus untuk memisahkan baris di dalam panel.
3. **Lime punya satu tugas.** Gunakan untuk navigasi aktif, aksi/sorotan penting, dan pilihan aktif pada komponen. Hindari menjadikan seluruh halaman hijau.
4. **Warna status selalu disertai teks.** Contoh: “Terisi”, “Tersedia”, “Belum tercatat”, “Jatuh tempo”.
5. **Pola konsisten lintas halaman.** Judul dan aksi halaman, panel, label formulir, tombol, status, dialog konfirmasi, dan pagination mengikuti bentuk yang sama.
6. **Mobile memakai menu samping.** Tidak ada navigasi bawah.

## Warna dan token

Nilai berikut disalin dari token aktual stylesheet. Gunakan variabel CSS, bukan warna hex yang ditulis ulang pada komponen.

| Variabel | Terang | Peran |
|---|---|---|
| `--mist` | `#E4E0E1` | Latar halaman |
| `--mist-50` | `#F4F1F1` | Latar shell, kontrol lembut |
| `--sand` | `#D6C0B3` | Warna hangat sekunder |
| `--sand-100` | `#EFE5DE` | Garis, latar hover lembut |
| `--clay` | `#AB886D` | Aksen visual sekunder |
| `--clay-700` | `#8C6D55` | Border kontrol formulir |
| `--espresso` | `#493628` | Ikon dan aksen teks hangat |
| `--ink` | `#0F0D0C` | Teks utama dan kontrol kontras |
| `--white` | `#FFFFFF` | Kartu, tabel, dialog, kontrol |
| `--lime` | `#C8F135` | Aksen utama |
| `--lime-600` | `#B3DB1E` | Hover aksen |
| `--lime-700` | `#9BC20F` | Pressed/variasi aksen |
| `--text-muted` | `#5C5047` | Teks pendamping |

Warna status pada tema terang:

| Status | Teks | Latar |
|---|---|---|
| Sukses / terisi / aktif | `#216E43` | `#E3F3EA` |
| Peringatan / jatuh tempo | `#8A5A00` | `#FBF0D5` |
| Bahaya / terlambat | `#A93324` | `#FBE5E1` |
| Info / belum tercatat | `#3158A5` | `#E3ECFB` |
| Netral / sudah pindah | `--espresso` | `--sand-100` |

### Tema gelap

Tema gelap diaktifkan melalui `data-theme="dark"` pada elemen `<html>` dan preferensi disimpan di `localStorage` (`koskita-theme`). Variabel semantik berubah bersama agar panel tetap terlihat berbeda dari latar.

| Variabel | Gelap |
|---|---|
| `--mist` | `#14100E` |
| `--mist-50` | `#1E1815` |
| `--white` (permukaan) | `#2A221D` |
| `--border` / `--card-border` | `#806F62` |
| `--ink` (teks utama) | `#F5F2F0` |
| `--text-muted` | `#C4B8B0` |
| `--lime` | `#C8F135` |

Dalam tema gelap, tombol utama memakai permukaan terang dan teks gelap melalui `--dark-surface`/`--on-dark`. Status menggunakan variasi teks dan latar gelap yang ditetapkan pada stylesheet. Border panel `#806F62` memberi batas yang lebih jelas antara kartu dan latar.

## Tipografi

- **Font:** Plus Jakarta Sans; fallback `Inter, system-ui, sans-serif`.
- **Judul halaman:** 25–32 px, weight 600, tracking rapat.
- **Judul panel:** sekitar 18 px, weight 600.
- **Teks isi:** 13–14 px; metadata dan label tabel minimal 12 px.
- **Angka finansial dan harga:** gunakan `font-variant-numeric: tabular-nums`.
- Gunakan kalimat Bahasa Indonesia yang ringkas dan label tombol berupa tindakan, seperti “Catat pembayaran”, “Simpan penghuni”, dan “Tandai pindah”.

Format yang dipakai: rupiah dengan titik ribuan (`Rp 850.000`), tanggal singkat lokal (`01 Des 2026` atau format tanggal yang disediakan browser pada input), periode sewa dalam nama bulan dan tahun.

## Layout dan breakpoint

### Desktop (di atas 767 px)

- Shell terpusat, lebar maksimum 1600 px, dengan topbar dan rail ikon di sisi kiri.
- Topbar berisi logo KosKita, navigasi **Dashboard / Kamar / Penghuni / Pembayaran**, tanggal, nama pemilik dalam label berbentuk pil, dan tombol tema.
- Rail kiri memuat empat tujuan utama. Buka **Simulasikan kenaikan tarif** dari dashboard. Tempatkan ikon **Keluar** berwarna merah terpisah dari navigasi di sudut kiri bawah layar agar tetap terjangkau saat halaman digulir. Tampilkan konfirmasi sebelum mengakhiri sesi.
- Konten dibatasi oleh `.page-wrap` dengan lebar maksimum 1440 px.
- Dashboard memakai empat kartu metrik dan panel analitik; grid turun menjadi dua kolom pada lebar yang lebih kecil. Panel kamar dan tindak lanjut disusun berdampingan pada ruang yang cukup, lalu bertumpuk saat lebar berkurang.

### Tablet dan ponsel

- Breakpoint utama: `1100px`, `767px`, dan `420px`.
- Pada lebar hingga 767 px, shell menjadi penuh layar, topbar tetap terlihat saat halaman digulir, navigasi pill desktop dan tanggal disembunyikan.
- Tombol **Menu** membuka drawer dari kiri dengan scrim. Drawer memiliki label navigasi, tautan dengan ikon dan teks, serta kontrol tutup. Hindari menggantinya dengan bottom navigation.
- Dashboard menggunakan grid dua kolom pada ponsel, lalu satu kolom pada lebar maksimum 420 px.
- Kartu kamar menjadi satu kolom pada ponsel. Tabel penghuni dan pembayaran berubah menjadi baris bergaya kartu dengan label kolom yang tetap terbaca.
- Formulir dua kolom menjadi satu kolom. Aksi simpan pada halaman melebar penuh. Dialog dapat mempertahankan dua tombol berdampingan.
- Pertahankan ruang aman perangkat (`safe-area-inset-bottom`) pada drawer.

## Komponen dan perilaku

### Navigasi

- Tautan halaman membawa pengguna ke halaman penuh; perpindahan halaman tidak dianimasikan sebagai konten tab.
- Indikator aktif pill/ikon mengikuti ukuran dan posisi tautan yang aktif. Posisi awal ditetapkan tanpa animasi agar indikator tidak melintas saat refresh.
- Di mobile, buka/tutup drawer dengan kontrol Menu, tombol tutup, scrim, atau Escape. Saat terbuka, halaman tidak digulir.

### Dashboard

- Filter periode dan tipe kamar (AC, Non-AC, belum ditentukan) memperbarui kartu KPI, analisis, daftar kamar, pembayaran, dan tindak lanjut.
- Empat kartu menunjukkan pemasukan, kontrak berakhir 30 hari, sewa belum tercatat, dan kamar tersedia. Kartu pemasukan adalah satu-satunya kartu metrik berwarna lime.
- Kartu lain memakai permukaan putih dan ikon garis dalam lingkaran lembut.
- Cantumkan perubahan dibanding bulan lalu bila ada data pembanding; saat tidak ada, jangan menyimpulkan perubahan.
- Analisis menampilkan tren pemasukan enam bulan dan persentase pembayaran tepat waktu. Tampilkan **Belum cukup data** bila tanggal jatuh tempo yang diperlukan tidak tersedia atau belum ada tagihan yang dapat dinilai.
- Panel **Tindak lanjut** memakai bulan berjalan. Pertahankan status **Belum tercatat** sampai akhir hari jatuh tempo. Ubah menjadi **Terlambat** pada hari berikutnya (WIB) jika pembayaran belum masuk.
- Tampilkan proporsi nilai pemasukan dari pembayaran berlabel data nyata dan sintetis.
- Tampilkan kartu kamar ringkas dengan nomor, nama penghuni bila ada, harga, dan status; geser satu kolom per langkah. Kartu membuka detail kamar.
- Bagian pembayaran tertunda menampilkan penghuni yang belum tercatat, tanggal jatuh tempo, dan status terlambat. Tampilkan juga jatuh tempo tujuh hari ke depan serta kontrak yang berakhir dalam 30 hari bila ada.
- Keadaan tanpa data menjelaskan filter dan langkah berikutnya serta menyediakan Reset Filter dan Impor Data.

### Simulasi

Halaman **Simulasi kenaikan tarif sewa** menampilkan satu jenis simulasi. Kepala halaman menempatkan **Data dan asumsi simulasi** sebagai tombol bergaris dan **Kembali ke dashboard** sebagai tombol utama berkontras tinggi.

| Urutan | Isi dan perilaku |
|---|---|
| Ringkasan | Empat label menampilkan kenaikan, lama proyeksi, waktu penerapan, dan reaksi penghuni. Sorot kenaikan dengan lime. Letakkan sumber data di bawahnya, lalu sediakan **Simpan rencana** dan **Salin Pesan WhatsApp**. |
| Besar kenaikan | Pilih satuan % atau Rp, nilai cepat, atau masukkan angka sendiri. Tampilkan satuan di dekat angka dan pertahankan tombol **Perbarui hasil**. |
| Pengaturan lain | Sejajarkan **Horizon waktu**, **Tarif mulai berlaku**, dan **Reaksi penghuni** dalam tiga kolom. Tiap kolom memuat judul, petunjuk singkat, dan pilihan dengan status `aria-pressed`. |
| Hasil | Sorot **Tambahan laba** kumulatif. Tiga kartu netral merangkum pemasukan, perkiraan kamar terisi, dan tarif rata-rata pada bulan terakhir. Tampilkan pembanding harga hanya jika tersedia. |
| Rincian | Gunakan garis cokelat putus-putus untuk tarif tetap dan garis lime utuh untuk tarif baru. Sediakan legenda, tabel **Lihat angka grafik**, dan maksimal empat penghuni terdampak terdekat. |
| Riwayat | Tempatkan **Skenario tersimpan** setelah bagian pengaturan lanjutan jika sudah ada rencana. Beri jarak antarbagian dan sediakan aksi buka, bandingkan hingga tiga skenario, serta ekspor CSV/XLSX. |

**Identitas sumber.** Baris **Sumber** di ringkasan atas mengikuti data perhitungan aktif. Tampilkan nama berkas saat memakai salinan Excel atau **data operasional KosKita** jika belum ada salinan `whatif`. Halaman **Data dan asumsi simulasi** memeriksa data operasional dan profil biaya. Label di halaman tersebut tidak menentukan sumber proyeksi. Lihat [aturan sumber perhitungan](PRD.md#sumber-perhitungan).

**Tata letak responsif.** Pada lebar hingga 1180 px, kartu hasil membentuk dua kolom. Pada 960 px ke bawah, tiga kelompok pengaturan ditumpuk. Pada 540 px ke bawah, kartu hasil menjadi satu kolom. Pada 420 px ke bawah, tombol simpan dan salin pesan tersusun vertikal. Jika grafik lebih lebar dari layar, hanya area grafik yang bergulir mendatar.

#### Dialog Simpan rencana

Gunakan `<dialog>` dengan gaya dasar `.room-edit-dialog` dan penyesuaian `.simulation-save-dialog`. [Ringkasan pilihan](resources/views/simulations/plan-summary.blade.php) dipakai bersama oleh [halaman dan dialog](resources/views/simulations/dashboard.blade.php) agar keduanya menunjukkan nilai yang sama.

| Bagian | Spesifikasi |
|---|---|
| Posisi | Terpusat terhadap layar. Lebar maksimal 540 px dengan ruang minimal 16 px di setiap sisi. Tinggi maksimum `calc(100dvh - 32px)`. Kunci gulir halaman selama dialog terbuka. |
| Kepala | Judul **Simpan rencana**, keterangan bahwa hasil dihitung ulang dan tarif kamar tetap sama, serta ikon tutup di kanan atas dengan nama aksesibel **Tutup**. |
| Isi | Empat label pilihan aktif, kemudian kolom **Nama rencana** dengan fokus otomatis. Batas 120 karakter. Tampilkan pesan kesalahan di bawah kolom untuk nama kosong atau hanya spasi. |
| Aksi | Pisahkan footer dengan garis tipis. Letakkan **Batal** di kiri dan **Simpan rencana** di kanan. Saat mengirim, tombol berubah menjadi **Menyimpan…** dan dinonaktifkan. |
| Pembatalan | **Batal**, ikon tutup, Escape, dan klik pada latar di luar dialog menutup popup tanpa menyimpan. |
| Setelah berhasil | Tampilkan **Skenario disimpan.** dan pertahankan parameter pada halaman hasil setelah pengalihan. |

Gunakan padding 24 px dan jarak 20 px pada ukuran standar. Pada lebar hingga 540 px, gunakan padding 18 px, jarak 16 px, dan teks input 16 px. Pada lebar hingga 480 px, susun label dalam dua kolom. Pada layar dengan tinggi hingga 380 px, gunakan padding vertikal 14 px dan jarak 10 px. Izinkan gulir di dalam dialog bila ruang masih terbatas.

### Impor data

- Buka **Impor pembayaran** dari halaman Pembayaran. Panel unggah menyediakan templat CSV dan menyebut batas 5 MB serta 2.000 baris. Riwayat kosong berarti belum ada unggahan pembayaran yang tercatat.
- Halaman tinjauan menampilkan jumlah baris siap, bermasalah, dan dilewati; tabel menunjukkan alasan validasi per baris.
- Sebelum konfirmasi, jelaskan jumlah pembayaran yang akan ditambahkan. Saat selesai, tampilkan kode batch, jumlah ditambahkan, dan jumlah dilewati.
- Batch yang masih dalam status pemeriksaan memiliki tindakan **Batalkan pemeriksaan** dengan dialog konfirmasi. Tindakan ini mempertahankan pratinjau di riwayat dan tidak menambahkan pembayaran.
- Jelaskan batas 10 batch pemeriksaan tertunda dan throttle tiga request per menit melalui pesan kesalahan yang dekat dengan form; jangan mengandalkan warna saja.
- Batch impor memakai status dan label sumber agar riwayat data dapat ditelusuri. Kesalahan tidak boleh membuat sebagian pembayaran tersimpan.

### Autentikasi

- Tidak ada pendaftaran publik atau tautan reset sandi selama email belum dikonfigurasi.
- Login memakai panel ringkas dengan email dan kata sandi serta pesan error umum.
- Halaman terlindungi mengembalikan pemilik ke halaman tujuan setelah login; sesi berakhir setelah masa tidak aktif yang dikonfigurasi.

### Kartu kamar dan carousel

- Kartu menunjukkan nomor kamar (bukan huruf generik), nama, harga bulanan, catatan, status, dan aksi.
- Pada desktop, susun dua baris dengan tiga kartu per kolom tampilan. Navigasi menggeser **satu kolom** (dua kartu) ke kiri/kanan; tombol berada di sisi viewport.
- Pada tablet gunakan dua kolom; pada mobile satu kolom. Lebar dan jumlah kolom aktual menyesuaikan ruang.
- Carousel mendukung tombol panah, fokus keyboard, dan gesture sentuh. Saat tidak ada overflow, kontrol geser disembunyikan.
- Kamar yang masih ditempati tidak dapat dihapus. Kamar kosong bisa dihapus meskipun pernah ditempati; riwayat penghuni dan pembayaran tetap dipertahankan.
- Setelah konfirmasi hapus atau pindah, snackbar menyediakan aksi **Urungkan** selama lima detik sebelum request dikirim.

### Tabel dan pagination

- Daftar penghuni dan pembayaran menggunakan tabel berlabel kolom, pagination server, dan maksimal **10 baris per halaman**.
- Pada mobile setiap baris tampil sebagai kartu berlabel, bukan tabel yang dipaksa melebar horizontal.
- Riwayat pembayaran menyediakan pencarian, filter penghuni, filter periode, serta urut tanggal, nama, nominal, dan periode secara naik/turun.
- Tampilkan rentang baris dan jumlah total di sekitar kontrol pagination.

### Formulir dan picker

- Form input ditempatkan dalam panel putih dengan label di atas kontrol. Tinggi target kontrol setidaknya 44 px.
- Pilihan kamar, penghuni, dan pengurutan memakai dropdown kustom yang mengikuti tema, dengan opsi aktif diberi tanda centang. Opsi panjang dapat digulir.
- Pemilih tanggal/bulan dibuka dari kontrol input dan memakai popover berwarna sesuai tema. Nilai yang dikirim tetap mengikuti format ISO HTML (`YYYY-MM-DD`/`YYYY-MM`); label tampil dalam Bahasa Indonesia.
- Nominal pembayaran diisi manual. Nilainya boleh berbeda dari tarif kamar; UI tidak boleh mengunci nominal mengikuti harga sewa.
- Kesalahan validasi tampil dekat konteks formulir/di area pesan halaman; pesan sukses dan gagal menggunakan warna semantik.

### Dialog dan konfirmasi

- Edit kamar dan penghuni serta konfirmasi aksi menggunakan elemen `<dialog>` terpusat, bukan panel halaman atau browser prompt.
- Dialog edit punya judul, deskripsi singkat, area field yang dapat digulir jika perlu, serta footer aksi yang konsisten.
- Dialog konfirmasi menjelaskan objek dan dampak tindakan, lalu menyediakan aksi **Batal** dan aksi konfirmasi. Gunakan gaya netral untuk pindah penghuni dan gaya bahaya untuk penghapusan.
- Dropdown dan date picker di dalam dialog harus tetap berada di atas konten dan tidak terpotong area gulir.

### Tombol, ikon, dan status

- Tombol utama: permukaan Ink (beralih ke terang pada mode gelap); tombol aksen: lime; tombol sekunder: permukaan lembut; aksi hapus: merah semantik.
- Bentuk tombol dan status pill membulat penuh. Kontrol ikon berbentuk tombol bundar dengan nama aksesibel, tooltip opsional, dan area tekan yang memadai.
- Gunakan ikon SVG garis konsisten, stroke sekitar 1.8 px. Ikon mendukung label, tidak menggantikan teks status atau nama aksi.

## Bentuk, jarak, dan elevasi

Token radius aktual: `--radius-sm: 12px`, `--radius-md: 16px`, dan `--radius-lg: 24px`. Shell desktop memakai radius 32 px; shell mobile tanpa radius. Kartu statistik dan kamar memakai radius 24 px pada desktop dan sekitar 20 px pada layar kecil.

Gunakan kelipatan 4 px untuk jarak. Panel desktop umumnya berpadding 24 px, panel mobile 16–18 px, dan jarak antar-panel sekitar 12–16 px. Gunakan garis tipis untuk pemisah; bayangan disimpan untuk elemen yang mengambang seperti dropdown, tombol carousel, dan drawer.

## Motion

- Hover, fokus, dan perubahan warna kontrol: sekitar 140–220 ms.
- Indikator navigasi: perpindahan posisi dengan easing lembut; jangan jalankan saat halaman pertama kali dimuat.
- Drawer mobile: geser dari sisi kiri sekitar 260 ms.
- Dialog: fade dan skala/posisi singkat sekitar 150–220 ms.
- Carousel kamar: transisi geser yang stabil per kolom; jangan memindahkan konten ketika belum siap diukur.
- Elemen dashboard dapat muncul saat masuk viewport dengan pergeseran kecil. Jangan membuat animasi menghalangi baca atau input.
- Semua gerak non-esensial harus menghormati `prefers-reduced-motion: reduce`; status dan posisi akhir tidak boleh bergantung pada animasi.

## Aksesibilitas dan responsif

- Sediakan tautan “Lewati ke konten utama”, struktur heading berurutan, label input, dan nama aksesibel untuk tombol ikon.
- Tampilkan outline fokus keyboard yang jelas. Navigasi menandai halaman aktif dengan `aria-current`.
- Dialog dan picker menyediakan semantik yang sesuai; carousel dapat difokuskan dan dijelaskan cara berpindah.
- Status memakai teks dan warna. Pastikan teks kecil tetap kontras; hindari `--clay` sebagai teks kecil di atas putih. Label tabel pada tampilan mobile tetap terlihat dan tidak bergantung pada warna saja.
- Sasaran sentuh minimal 44 × 44 px untuk kontrol utama.
- Pastikan konten tetap dapat digunakan pada lebar 320 px dan zoom browser 200%, tanpa menyembunyikan aksi penting.

## Keamanan UI dan deployment

- Pesan validasi unggahan menyebut batas ukuran/baris atau tindakan berikutnya tanpa menampilkan stack trace, path server, atau isi exception.
- Status batch impor dibedakan jelas: perlu diperiksa, selesai, atau dibatalkan. Konfirmasi impor dan pembatalan menjelaskan dampaknya sebelum tindakan dijalankan.
- Batas unggahan pembayaran adalah 5 MB dan 2.000 baris data. Saat jumlah batch pemeriksaan tertunda mencapai 10 atau rate limit aktif, tampilkan pesan yang bisa dipahami dan arahkan pengguna menyelesaikan/membatalkan batch lama atau menunggu.
- Jangan menaruh rahasia, kredensial, atau nilai `.env` di UI, dokumentasi tangkapan layar, maupun pesan error.
- Untuk produksi, debug Laravel dinonaktifkan dan aplikasi memakai HTTPS dengan cookie sesi secure. Ini adalah pengaturan deployment, bukan token visual.

## Checklist perubahan UI

- [ ] Komponen baru memakai token warna dan pola yang sudah ada.
- [ ] Tema terang dan gelap tetap membedakan kanvas, panel, input, border, dan teks.
- [ ] Layout diuji pada desktop, tablet, dan ponsel; tidak ada navigasi bawah.
- [ ] Form, dropdown, dialog, status kosong, error, dan sukses punya keadaan yang jelas.
- [ ] Nominal pembayaran tetap dapat diinput manual.
- [ ] Empat pilihan pada dialog **Simpan rencana** sama dengan ringkasan halaman.
- [ ] Periksa dialog pada 320 × 568, 390 × 844, 667 × 320, dan 1280 × 800 px. Uji nama kosong, penutupan dengan Escape, dan penyimpanan dengan parameter selain nilai awal.
- [ ] Navigasi keyboard, fokus, kontras, dan `prefers-reduced-motion` tetap berfungsi.
- [ ] Angka, rupiah, tanggal, dan copy memakai format Bahasa Indonesia yang konsisten.

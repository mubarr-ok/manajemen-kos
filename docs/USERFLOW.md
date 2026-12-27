# User Flow KosKita

Dokumen ini memetakan alur pemilik kos dari masuk hingga mengelola data operasional. Alur mengikuti halaman dan route aplikasi saat ini; beberapa hasil angka bergantung pada konfigurasi data dan periode yang dipilih.

## Aktor

- **Pemilik/pengelola kos:** satu jenis pengguna yang masuk ke area operasional.
- **Sistem:** memvalidasi data, menerapkan aturan bisnis, menyimpan catatan, dan menampilkan status.

Tidak tersedia pendaftaran akun publik. Akun pemilik disiapkan melalui perintah Artisan.

## Peta utama

```mermaid
flowchart TD
    A[Halaman awal] --> B{Sudah masuk?}
    B -- Tidak --> C[Masuk]
    C --> D{Kredensial valid?}
    D -- Tidak --> C1[Tampilkan pesan gagal umum]
    C1 --> C
    D -- Ya --> E[Dashboard]
    B -- Ya --> E

    E --> F[Filter periode dan tipe kamar]
    F --> E1[Lihat KPI, tren, kamar, pembayaran, dan tindak lanjut]
    E1 --> G{Pilih pekerjaan}
    G --> H[Kelola kamar]
    G --> I[Kelola penghuni]
    G --> J[Catat atau impor pembayaran]
    G --> K[Simulasi kenaikan tarif]
    G --> L[Lihat detail dari KPI/kartu/grafik]

    H --> H1[Tambah / edit / buka detail kamar]
    H1 --> H2{Hapus kamar?}
    H2 -- Ya --> H3{Masih ditempati?}
    H3 -- Ya --> H4[Tolak penghapusan]
    H3 -- Tidak --> H5[Konfirmasi hapus]
    H5 --> H6[Undo tersedia 5 detik sebelum request]

    I --> I1[Tambah / edit penghuni dan kontrak]
    I1 --> I2{Kamar tujuan kosong?}
    I2 -- Tidak --> I3[Tampilkan validasi, jangan simpan]
    I2 -- Ya --> I4[Kunci kamar, simpan penempatan dan kontrak]
    I1 --> I5[Tandai pindah]
    I5 --> I6[Konfirmasi dan Undo 5 detik]

    J --> J1{Cara mencatat}
    J1 -- Manual --> J2[Pilih penghuni, periode, tanggal, nominal]
    J2 --> J3{Pembayaran periode sudah ada?}
    J3 -- Ya --> J4[Tolak duplikat]
    J3 -- Tidak --> J5{Nominal berbeda dari tarif?}
    J5 -- Ya --> J6[Tampilkan peringatan selisih]
    J5 -- Tidak --> J7[Simpan pembayaran]
    J6 --> J8[Pemilik meninjau lalu menyimpan]
    J8 --> J7
    J7 --> J9[Riwayat pembayaran]

    J1 -- Impor CSV/XLSX --> M[Unggah maksimal 5 MB dan 2.000 baris]
    M --> M1{Batas request dan batch terpenuhi?}
    M1 -- Tidak --> M2[Tampilkan pesan tunggu atau selesaikan batch lama]
    M1 -- Ya --> M3[Validasi dan simpan pratinjau batch]
    M3 --> M4{Tinjau batch}
    M4 -- Batalkan --> M5[Konfirmasi pembatalan; tidak menambah pembayaran]
    M4 -- Konfirmasi --> M6[Tambahkan baris valid, lewati baris bermasalah/duplikat]
    M5 --> M7[Batch tersimpan di riwayat sebagai dibatalkan]
    M6 --> M8[Tampilkan ringkasan hasil dan kode batch]

    K --> K1[Atur kenaikan, waktu berlaku, cakupan, horizon, dan asumsi]
    K1 --> K2[Hitung hasil bersyarat]
    K2 --> K3{Simpan, bandingkan, ekspor, atau ubah input?}
    K3 -- Ubah --> K1
    K3 -- Simpan --> K4[Simpan skenario terpisah dari data operasional]
    K3 -- Bandingkan --> K5[Pilih skenario tersimpan]
    K3 -- Ekspor --> K6[Unduh hasil CSV/XLSX]

    E --> N[Keluar]
    N --> N1[Konfirmasi keluar]
    N1 --> A
```

## Alur dashboard dan drilldown

1. Setelah login berhasil, pemilik masuk ke dashboard.
2. Pemilik memilih periode bulanan dan tipe kamar. Filter berlaku pada ringkasan dan rincian terkait.
3. Kartu KPI, grafik, atau daftar kamar membuka halaman yang relevan dengan filter yang dibawa bila tersedia.
4. Pemilik menindaklanjuti pembayaran belum tercatat, jatuh tempo tujuh hari, kontrak yang mendekati akhir, atau kamar kosong.
5. Pemilik dapat kembali ke dashboard lewat navigasi utama.

## Alur kamar dan penghuni

### Menambahkan penghuni

1. Buka **Penghuni** lalu pilih tambah penghuni.
2. Isi identitas, kontak, kamar, tanggal mulai, jatuh tempo, tarif, dan informasi kontrak yang tersedia.
3. Sistem memvalidasi input, lalu mengunci baris kamar selama pemeriksaan keterisian dan penyimpanan.
4. Jika kamar sudah ditempati, sistem menolak penyimpanan dan mempertahankan input untuk diperbaiki.
5. Jika kamar kosong, penghuni dan kontrak tersimpan; dashboard dan status kamar mencerminkan penempatan baru.

### Mengubah penempatan atau menandai pindah

1. Buka tindakan edit atau **Tandai pindah** pada penghuni.
2. Untuk perubahan kamar, sistem mengunci penghuni dan kamar lama/tujuan dalam transaksi, lalu memeriksa okupansi tujuan.
3. Kamar terisi menimbulkan pesan validasi. Kamar kosong menyimpan perubahan beserta histori kontraknya.
4. Aksi pindah menggunakan dialog konfirmasi. Snackbar memberi waktu lima detik untuk membatalkan sebelum request dikirim.

### Menghapus kamar

1. Pilih hapus pada kartu kamar.
2. Sistem menolak jika kamar masih memiliki penghuni operasional aktif.
3. Kamar kosong dapat dihapus walaupun pernah dihuni; relasi riwayat dipertahankan sesuai aturan database.
4. Dialog meminta konfirmasi, kemudian snackbar Undo tersedia selama lima detik sebelum request dikirim.

## Alur pembayaran manual

1. Buka **Pembayaran** dan pilih **Catat pembayaran**.
2. Pilih penghuni aktif; kamar dapat ditampilkan sebagai konteks.
3. Isi periode sewa, tanggal bayar, nominal manual, dan catatan opsional.
4. Jika nominal tidak sama dengan tarif kontrak, sistem menampilkan peringatan selisih. Pemilik dapat mengoreksi atau melanjutkan dengan nominal yang benar-benar diterima.
5. Sistem menolak pasangan penghuni dan periode yang sudah tercatat, dengan pemeriksaan aplikasi dan batas unik database.
6. Setelah tersimpan, pembayaran muncul di riwayat dan dashboard/analitik diperbarui sesuai mekanisme warehouse.

## Alur impor pembayaran

1. Dari **Pembayaran**, pilih **Impor pembayaran** dan unduh template bila dibutuhkan.
2. Unggah CSV/XLSX berukuran paling banyak 5 MB dengan maksimal 2.000 baris data.
3. Endpoint dibatasi tiga request per menit. Maksimal 10 batch berstatus menunggu pemeriksaan per pemilik.
4. Sistem membaca berkas, mencocokkan penghuni dan kamar, memeriksa tanggal/periode/nominal, serta menandai baris valid, bermasalah, atau duplikat.
5. Pemilik meninjau pratinjau dan alasan validasi per baris.
6. Pemilik memilih **Konfirmasi impor** atau **Batalkan pemeriksaan**. Pembatalan tidak menambah pembayaran dan batch tetap muncul dalam riwayat.
7. Saat dikonfirmasi, hanya baris valid ditambahkan. Baris bermasalah/duplikat dilewati sesuai pilihan yang ditampilkan; sistem memperlihatkan jumlah hasil dan kode batch.

## Alur simulasi kenaikan tarif

1. Buka **Simulasi** dari dashboard atau navigasi yang tersedia.
2. Tinjau baseline kamar, kontrak, dan biaya; lengkapi profil biaya atau data pembanding bila diperlukan.
3. Atur nilai kenaikan, periode berlaku, cara penerapan, horizon, cakupan kamar, dan asumsi respons penghuni.
4. Jalankan perhitungan lalu baca proyeksi dan batas asumsi. Respons penghuni adalah asumsi, bukan prediksi.
5. Ubah input untuk menghitung ulang, simpan skenario, bandingkan skenario tersimpan, atau ekspor hasil.
6. Perhitungan skenario tidak mengubah kamar, penghuni, kontrak, maupun pembayaran operasional.

## Alur sesi dan keadaan gagal

- Pengguna yang belum login diarahkan ke halaman masuk ketika membuka halaman operasional.
- Kredensial salah menampilkan pesan umum tanpa mengungkap akun mana yang valid.
- Validasi form mempertahankan input yang aman agar mudah dikoreksi.
- Duplikat pembayaran, kamar terisi, batch melewati batas, atau request yang terkena rate limit menghasilkan pesan yang dapat ditindaklanjuti.
- Keluar dilakukan melalui konfirmasi; sesi diakhiri dan pengguna kembali ke halaman publik.


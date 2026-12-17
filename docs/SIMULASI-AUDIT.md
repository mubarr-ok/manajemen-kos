# Audit fitur Simulasi KosKita

## Kondisi saat audit

- Rute terlindungi `GET /simulasi` menuju `SimulationController@index`; view utama `resources/views/simulations/index.blade.php`.
- Pilihan sekarang hanya kenaikan tarif dan renovasi. Keduanya memakai GET query dan data operasional `tenants`/`rooms`.
- Kenaikan menghitung total tarif aktif dikurangi jumlah kamar kosong dikali tarif rata-rata, lalu seluruh tarif yang tersisa dinaikkan sekaligus. Ini tidak memodelkan kontrak atau respons penghuni.
- Renovasi menerima biaya, bulan kosong, dan tarif baru bebas. Pendapatan hilang dikalikan tarif lama dengan bulan kosong; payback hanya dihitung bila kenaikan tarif positif, tanpa biaya variabel, NPV, atau ketidakpastian.
- Input divalidasi terbatas, tetapi belum ada skenario stress, baseline historis, impor dataset, penyimpanan skenario, ekspor, pembanding pasar, maupun daftar asumsi hasil.
- `DESIGN.md` menjelaskan dua tab simulasi saat ini dan token UI bersama. Implementasi baru perlu tetap menggunakan layout, warna semantik, komponen form, dan tema aplikasi.
- Excel lokal menyediakan 14 sheet. Sheet mentah untuk implementasi: `Kamar`, `Kontrak_Penghuni`, `Biaya_Tetap`, `Biaya_Variabel`, `Kompetitor_3km`, `Param_Skenario`, dan `Asumsi`. Sheet hasil (`Okupansi_Retensi`, `Laporan_Bulanan`, `Baseline`, `Ringkasan_Pasar`) diperlakukan sebagai acuan validasi, bukan input kebenaran. Kolom `(bantu)` perlu diabaikan.
- Dependensi spreadsheet belum terpasang di `composer.json`; PHP memiliki ekstensi ZIP/XML, tetapi spesifikasi meminta PhpSpreadsheet. Akan dicoba memasang dependensi tersebut bila Composer tersedia; jika jaringan/Composer menghalangi, parser OOXML lokal menjadi fallback yang dicatat.
- `php artisan route:list --path=simulasi` berhasil. `php artisan test` gagal karena `phpunit.xml.dist` belum ada. `php artisan migrate:status` gagal tersambung ke MySQL localhost (`Operation not permitted`); server lokal juga tidak dapat bind di lingkungan ini. Belum ada folder test aplikasi.

## Kekurangan yang perlu dibereskan

1. Perhitungan menggunakan kondisi hari ini, bukan deret historis; tidak ada pemilihan periode atau metrik laba/okupansi/retensi.
2. Kenaikan tarif dikenakan seketika ke seluruh penghuni dan mengasumsikan kamar kosong sebagai angka terpisah; tidak sesuai aturan kontrak.
3. Renovasi memakai bulan kosong, bukan parameter distribusi hari; ROI/NPV dan rentang hasil belum ada.
4. Angka input tidak dikalibrasi pada biaya, riwayat, atau pasar dan hasil tidak menunjukkan asumsi/peringatan.
5. Hasil tak bisa disimpan, dibandingkan, diekspor, dan data impor tidak memiliki status/kualitas.
6. Tidak ada validasi workbook, transaksi, isolasi dari tabel operasional, atau test fixture anonim.

## Rencana pengerjaan

1. Simpan audit ini terlebih dahulu; jangan ubah data operasional.
2. Implementasikan tabel `sim_*`, importer idempoten dan validasi menyeluruh. Workbook pribadi hanya dibaca lokal; fixture commit harus sintetis dan tanpa identitas.
3. Implementasikan baseline dan mesin skenario murni, dengan seed deterministik dan seluruh parameter eksplisit.
4. Tambahkan penyimpanan skenario, komparasi maksimal tiga, ekspor, serta halaman status data; bangun UI tiga skenario mengikuti token KosKita.
5. Buat fixture anonim, unit/feature tests, cocokkan agregat Excel, dokumentasikan rumus dan penggunaan.
6. Jalankan test/build yang tersedia. Buat commit kecil per fase tanpa menyertakan perubahan logout yang sudah ada atau dataset asli.

## Asumsi kerja

- Data simulasi adalah dataset terpisah dan hanya berlaku untuk satu pemilik aplikasi (autentikasi saat ini), bukan mengganti kamar/penghuni/pembayaran operasional.
- Waktu simulasi menggunakan `Asia/Jakarta`; semua uang disimpan dalam rupiah bulat.
- Riwayat biaya dan kontrak hanya digunakan sesuai tanggalnya; ketika histori tidak cukup, parameter `Param_Skenario` dipakai dan peringatan ditampilkan.
- Jumlah iterasi Monte Carlo minimal 1.000 dan seed dapat ditentukan agar pengujian dapat diulang.
- Hasil Excel yang berformula dipakai untuk validasi numerik; hasil hitung Laravel tidak akan disalin dari sheet hasil.
- Bila paket PhpSpreadsheet tidak bisa dipasang, gunakan parser XLSX PHP yang memanfaatkan cache hasil formula dan jelaskan keterbatasan formula yang tidak memiliki cached value.

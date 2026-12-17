# Model simulasi KosKita

## Sumber data dan pemisahan

Workbook dimasukkan ke tabel `sim_datasets` dan `sim_records`; data operasional `rooms`, `tenants`, dan `payments` tidak disentuh. Baris sumber disimpan per nama sheet sebagai JSON agar kolom workbook tetap dapat ditelusuri. Nilai formula yang digunakan adalah nilai cache tersimpan di XLSX. Berkas harus dibuka/disimpan ulang di spreadsheet jika formula belum memiliki nilai cache. Kolom bertanda `(bantu)` dilewati.

Impor awal: `php artisan simulasi:import /path/dataset.xlsx`. Penggantian dataset aktif: tambahkan `--fresh`. Dataset sintetis dapat diberi label dengan `--source=sintetis`. Jangan meletakkan workbook pribadi di Git.

## Baseline

Pilih 3, 6, 12, atau 24 bulan berdasarkan sheet `Biaya_Tetap`. Untuk setiap bulan, kontrak yang beririsan dengan bulan penuh dianggap aktif; okupansi adalah kamar unik aktif dibagi kamar aktif. Pendapatan adalah jumlah tarif bulanan kontrak aktif. Laba operasi = pendapatan − biaya tetap − biaya variabel. Renewal gabungan = kontrak berstatus Diperpanjang dibagi seluruh kontrak jatuh tempo yang sudah diputuskan. Kontrak belum jatuh tempo/tanpa keputusan tidak masuk pembilang atau penyebut.

Tarif rata-rata per kamar terisi = pendapatan historis ÷ jumlah kamar terisi sepanjang periode. Biaya tetap rata-rata = total biaya tetap ÷ jumlah bulan; biaya variabel per kamar terisi = total biaya variabel ÷ kamar-bulan terisi. Titik impas okupansi = biaya tetap rata-rata ÷ ((tarif rata-rata − biaya variabel per kamar) × kamar aktif). Jika penyebut tidak positif, titik impas ditampilkan sebagai tidak tersedia.

## Stress test

Laba stres = kamar aktif × okupansi setelah penurunan × tarif rata-rata − biaya tetap setelah guncangan − biaya variabel per kamar setelah guncangan. Pengguna dapat mengubah penurunan okupansi serta kenaikan biaya tetap/variabel. Sensitivitas menguji kombinasi okupansi dan biaya pada grid tetap yang ditampilkan di hasil.

## Kenaikan sewa

Parameter Δ renewal dan Δ penghuni baru diambil dari baris kenaikan terdekat pada tabel A `Param_Skenario`, berdasarkan respons rendah/basis/tinggi. Proyeksi dimulai dari kontrak yang aktif pada bulan historis terakhir. Kontrak diperbarui pada sisa durasi aktualnya; peluang renewal memakai pola bulan kalender dari data dan Δ respons terpilih. Kontrak baru menerima tarif simulasi saat masuk, sedangkan tarif lama baru berubah setelah kontraknya diperpanjang. Jumlah kamar terisi dibatasi kapasitas dan permintaan penghuni baru = baseline × (1 + Δ penghuni baru).

Tabel membandingkan proyeksi 24 bulan dengan baseline tanpa kenaikan. Monte Carlo memakai minimal 1.000 percobaan seeded dengan pengambilan keputusan renewal dan penghuni baru secara stokastik. Kenaikan maksimum mencari titik tertinggi dalam batas konfigurasi yang laba bulan ke-24-nya tidak lebih rendah dari proyeksi pembanding. Tarif pasar dihitung dari sampel kompetitor yang sesuai segmen; sampel kurang dari lima menghasilkan peringatan. Respons penghuni bukan estimasi kausal. Gunakan rentang P10/P50/P90 sebagai uji rentang, bukan janji hasil.

## Renovasi

Tabel B `Param_Skenario` memberikan tiga titik distribusi segitiga (minimum, modus, maksimum) bagi biaya, hari kamar kosong, dan premi tarif; pengguna dapat mengubah semuanya pada formulir. Biaya peluang kamar kosong = tarif bulanan normal kamar × hari kosong ÷ 30. Tambahan pendapatan = tarif bulanan normal kamar × premi tarif. Balik modal = (biaya renovasi + pendapatan hilang) ÷ tambahan pendapatan bulanan. ROI 12/24/36 bulan = (tambahan pendapatan kumulatif − biaya total) ÷ biaya total. NPV 36 bulan menghitung arus tambahan bulanan memakai tingkat diskonto tahunan/12 lalu mengurangi biaya total. Monte Carlo menarik ulang tiga variabel segitiga dengan seed yang dikirim.

## Batasan

- Workbook tidak dievaluasi oleh mesin formula; nilai formula cache dipakai apa adanya.
- Data kategori/kolom baru tidak mengubah model otomatis; header wajib divalidasi.
- Pembandingan pasar belum memisahkan AC/Non-AC pada statistik ringkasan.
- Renewal diperkirakan berdasarkan jumlah historis yang terbatas dan pola kalender; pada data kurang dari 12 bulan dipakai nilai fallback konfigurasi dan tetap diberi peringatan.
- Perkiraan jeda kosong dan durasi kontrak merangkum histori, tetapi waktu isi kamar pada proyeksi mengikuti rata-rata penghuni baru per bulan.
- Simulasi tarif mengasumsikan kenaikan segmen sebagai harga baru dan tidak mengestimasi elastisitas kausal dari satu kenaikan historis.
- Untuk keputusan modal, ganti asumsi sintetis di `Param_Skenario` dengan pengalaman aktual dan periksa sampel kompetitor.

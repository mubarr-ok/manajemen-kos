# Model simulasi KosKita

## Sumber data

KosKita memakai kamar, penghuni, dan kontrak operasional. Riwayat dimulai dari kontrak paling awal, maksimal 24 bulan. Jika penghuni belum memiliki baris kontrak, simulasi membaca data sewanya dari `tenants` dan memakai tarif kamar bila tarif sewa kosong. Penghuni yang sudah pindah tetap masuk riwayat, tetapi dikeluarkan dari proyeksi.

| Data yang belum tersedia | Asumsi untuk simulasi |
|---|---|
| Tipe kamar | Non-AC untuk perhitungan biaya. |
| Tanggal akhir kontrak | Siklus perpanjangan mengikuti durasi yang tercatat atau 12 bulan jika durasi juga kosong. |
| Semua kamar | Gunakan kamar aktif dan kontrak dari satu berkas simulasi. Jika berkas tidak tersedia, gunakan 20 kamar bawaan. |
| Seluruh riwayat kontrak | Gunakan asumsi 75% kamar terisi, dibulatkan ke kamar terdekat, dengan durasi 12 bulan. |
| Komponen biaya | Gunakan komponen dari lembar biaya sintetis atau nilai bawaan. Profil biaya aktif tetap diutamakan, termasuk nilai nol. |
| Respons kenaikan tarif | Lengkapi sel kosong dari kurva sintetis untuk kenaikan 0%, 3%, 5%, 7,5%, 10%, 15%, dan 20%. |
| Harga pembanding | Gunakan pembanding sintetis Rp1.300.000 jika belum ada harga yang dapat dibaca. |

[Nilai sintetis bawaan](../app/Services/Simulasi/SyntheticSimulationData.php) dipakai saat menghitung. Simulasi tidak menulis data ini ke kamar, penghuni, kontrak, atau pembayaran. Menyimpan rincian biaya secara manual membuat versi profil baru. Rencana menyimpan sumber dan hasil saat disimpan.

## Perhitungan

- Okupansi bulanan dihitung dari kontrak yang rentang tanggalnya memotong bulan tersebut, dibatasi jumlah kamar aktif.
- Tarif bulanan adalah jumlah tarif kontrak yang berjalan. Biaya tetap berasal dari profil aktif. Biaya variabel dihitung menurut jumlah kamar AC dan Non-AC yang terisi.
- Laba operasional = pendapatan kontrak − biaya tetap − biaya variabel; margin = laba ÷ pendapatan.
- Titik impas okupansi = biaya tetap ÷ (tarif rata-rata − biaya variabel rata-rata per kamar) ÷ jumlah kamar.
- Perubahan tarif dikenakan saat kontrak diperpanjang dan pada penghuni baru. Respons tarif menggunakan parameter impor dan dilengkapi dengan asumsi bawaan.
- Renovasi memakai distribusi segitiga minimum/modus/maksimum untuk biaya, lama kosong, dan premi tarif. Hasil melaporkan balik modal, ROI 12/24/36 bulan, NPV 36 bulan, dan P10/P50/P90.
- Skenario memakai seed yang tersimpan untuk hasil Monte Carlo yang dapat diulang.

## Kesiapan dan keyakinan

Halaman **Simulasi → Data dan asumsi simulasi** menampilkan sumber tiap kelompok. Keandalan berstatus sedang jika data kamar, kontrak dan biaya lengkap dengan riwayat minimal 12 bulan. Jika syarat ini belum terpenuhi, keandalan berstatus rendah.

## Kesenjangan yang masih ada

- Alur impor awal Excel dengan pratinjau, konflik aplikasi-menang, transaksi, batch, dan pembatalan belum dibangun.
- Snapshot kompetitor/parameter berkala, template unduh, dan peringatan umur data 90 hari belum tersedia.
- Keputusan kontrak baru mulai tercatat melalui formulir; kontrak sebelum perubahan ini tidak otomatis direkonstruksi.
- Pendapatan baseline memakai tarif kontrak, bukan kas pembayaran. Pembayaran yang nominalnya berbeda tidak mengubah tarif kontrak.
- Belum ada peran pengelola read-only atau log audit lengkap.
- Riwayat biaya memakai profil aktif sebagai profil biaya simulasi; histori biaya bulanan tidak diimpor atau dipelihara.

Hasil adalah alat what-if berbasis aturan, bukan prediksi pasti. Lengkapi data historis dan tinjau asumsi sebelum memakai angka untuk keputusan modal.

# Model simulasi KosKita

## Sumber data

Baseline membaca data kamar (`rooms`), penghuni dan tarif kontrak (`tenants`, `tenant_contracts`), serta satu profil biaya aktif dari `sim_cost_profiles`. Workbook sintetis hanya digunakan sebagai fixture pengujian dan tidak dipilih di halaman simulasi. Perhitungan tidak menulis ke data kamar, penghuni, atau pembayaran.

Data lama yang belum memiliki riwayat kontrak tetap dibaca dari baris penghuni saat ini. Tarif awal diambil dari tarif kamar jika tarif kontrak penghuni belum tercatat. Ini ditampilkan sebagai celah data dan dapat menurunkan tingkat keyakinan.

Profil biaya berisi biaya tetap per bulan dan biaya variabel per kamar terisi AC/Non-AC. Menyimpan perubahan membuat versi baru. Skenario menyimpan hasil, parameter, sumber, pengguna, serta versi profil biaya untuk penelusuran.

## Perhitungan

- Okupansi bulanan dihitung dari kontrak yang rentang tanggalnya memotong bulan tersebut, dibatasi jumlah kamar aktif.
- Tarif bulanan adalah jumlah tarif kontrak yang berjalan. Biaya tetap berasal dari profil aktif. Biaya variabel dihitung menurut jumlah kamar AC dan Non-AC yang terisi.
- Laba operasional = pendapatan kontrak − biaya tetap − biaya variabel; margin = laba ÷ pendapatan.
- Titik impas okupansi = biaya tetap ÷ (tarif rata-rata − biaya variabel rata-rata per kamar) ÷ jumlah kamar.
- Perubahan tarif dikenakan saat kontrak diperpanjang dan pada penghuni baru. Respons tarif masih memakai parameter bawaan berlabel asumsi sampai kalibrasi historis tersedia.
- Renovasi memakai distribusi segitiga minimum/modus/maksimum untuk biaya, lama kosong, dan premi tarif. Hasil melaporkan balik modal, ROI 12/24/36 bulan, NPV 36 bulan, dan P10/P50/P90.
- Skenario memakai seed yang tersimpan untuk hasil Monte Carlo yang dapat diulang.

## Kesiapan dan keyakinan

Halaman **Simulasi → Status data** menunjukkan kelengkapan atribut kamar, bulan okupansi yang dapat diturunkan, keputusan kontrak, profil biaya, dan status pembanding. Keyakinan mengikuti ambang PRD: tinggi mulai dari 12 bulan dan 20 keputusan kontrak; sedang mulai dari 6 bulan dan 10 keputusan. Tanpa profil biaya atau ketika respons tarif masih asumsi, keyakinan tetap rendah.

## Kesenjangan yang masih ada

- Alur impor awal Excel dengan pratinjau, konflik aplikasi-menang, transaksi, batch, dan pembatalan belum dibangun.
- Snapshot kompetitor/parameter berkala, template unduh, dan peringatan umur data 90 hari belum tersedia.
- Keputusan kontrak baru mulai tercatat melalui formulir; kontrak sebelum perubahan ini tidak otomatis direkonstruksi.
- Pendapatan baseline memakai tarif kontrak, bukan kas pembayaran. Pembayaran yang nominalnya berbeda tidak mengubah tarif kontrak.
- Belum ada peran pengelola read-only atau log audit lengkap.
- Riwayat biaya memakai profil aktif sebagai profil biaya simulasi; histori biaya bulanan tidak diimpor atau dipelihara.

Hasil adalah alat what-if berbasis aturan, bukan prediksi pasti. Lengkapi data historis dan tinjau asumsi sebelum memakai angka untuk keputusan modal.

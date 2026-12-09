# Catatan keputusan UI KosKita

- Arah visual: aplikasi operasional pemilik kos dengan warna hangat, permukaan putih, teks Ink, dan aksen lime untuk sorotan utama.
- Plus Jakarta Sans dipakai untuk keterbacaan teks Indonesia dan angka.
- Navigasi desktop memakai pill di topbar serta rail ikon di sisi kiri. Di layar kecil, tombol Menu membuka drawer samping; aplikasi tidak memakai bottom navigation.
- Ringkasan menempatkan pemasukan bulan ini sebagai satu-satunya kartu metrik lime dan menampilkan pengingat pembayaran, jatuh tempo, serta akhir kontrak.
- Data kamar ditampilkan sebagai kartu yang bergeser satu kolom dalam sekali navigasi. Data penghuni dan riwayat pembayaran memakai tabel dengan pagination; pada ponsel baris berubah menjadi kartu berlabel.
- Formulir, filter, tanggal/bulan, dan konfirmasi memakai komponen yang mengikuti token tema terang/gelap.
- Motion dipakai pada interaksi kontrol, indikator navigasi, drawer, dialog, carousel kamar, dan kemunculan panel saat scroll. Motion menghormati `prefers-reduced-motion`.
- Token, layout, dan perilaku komponen dijabarkan di [DESIGN.md](DESIGN.md).

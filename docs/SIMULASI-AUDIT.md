# Audit implementasi Simulasi

Dokumen ini mencatat implementasi aktual terhadap PRD **Simulasi What-If Berbasis Data Operasional Sendiri**, bukan checklist fitur yang diasumsikan selesai.

## Sudah diterapkan

- Baseline kini membaca kamar, penghuni, tarif kontrak, dan profil biaya aplikasi; dataset workbook sintetis tidak lagi menjadi sumber baseline.
- Atribut tipe AC/Non-AC, kamar mandi, luas, lantai; tarif/durasi kontrak; dan keputusan perpanjangan dapat dicatat melalui formulir aplikasi.
- Profil biaya tetap dan variabel memiliki versi dan tanggal berlaku.
- Status kesiapan memberi tahu pemilik data yang perlu dilengkapi dan tingkat keyakinan.
- Skenario menyimpan hasil dan asal data, bisa dibuka kembali, dibandingkan sampai tiga, dan diekspor.

## Belum diterapkan

Impor Excel awal/berkala dengan template, dry-run, konflik, batch rollback, validasi per baris, dan audit log; snapshot kompetitor berumur 90 hari; kalibrasi respons harga dari kejadian kontrak; rekonstruksi kontrak lama; hak akses pengelola read-only; serta uji lintas MySQL.

Workbook uji yang pernah dipakai pada tahap sebelumnya tidak digunakan lagi sebagai data produksi. Tidak ada workbook privat yang disimpan dalam repository.

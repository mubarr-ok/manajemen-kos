<!doctype html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KosKita · Kelola kos dengan lebih terarah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>if (localStorage.getItem('koskita-theme') === 'dark') document.documentElement.dataset.theme = 'dark';</script>
    @vite(['resources/css/app.css'])
</head>
<body class="public-page">
    <main class="welcome-shell">
        <header class="welcome-header"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">K</span><span>KosKita</span></a><a href="{{ route('login') }}" class="button primary">Masuk</a></header>
        <section class="welcome-hero">
            <div class="welcome-copy"><h1>Kelola kamar, penghuni, dan pembayaran di satu tempat.</h1><p>Pantau pemasukan, cek kamar yang tersedia, dan lihat pembayaran yang perlu ditindaklanjuti.</p><div class="welcome-actions"><a class="button primary" href="{{ route('login') }}">Masuk ke KosKita</a><a class="button outline" href="#fitur">Lihat fitur</a></div></div>
            <div class="welcome-preview" aria-label="Pratinjau ilustratif dashboard KosKita"><div class="preview-top"><span class="brand-mark">K</span><b>Ringkasan kos</b><span class="preview-date">Pratinjau · data contoh</span></div><div class="preview-stats"><div><span>Pemasukan bulan ini</span><b>Rp 4.250.000</b><small>Catatan pembayaran</small></div><div><span>Kamar terisi</span><b>75%</b><small>6 dari 8 kamar</small></div></div><div class="preview-chart"><div><b>Tren pemasukan</b><small>6 bulan terakhir</small></div><svg viewBox="0 0 480 112" role="img" aria-label="Ilustrasi tren pemasukan meningkat"><path class="preview-chart-fill" d="M0 92 70 78 145 86 220 50 290 62 365 28 430 38 480 8v104H0z"/><path class="preview-chart-line" d="M0 92 70 78 145 86 220 50 290 62 365 28 430 38 480 8"/></svg></div></div>
        </section>
        <section class="welcome-features" id="fitur"><div><h2>Data kos</h2><p>Catat kamar, penghuni, dan pembayaran beserta riwayatnya.</p></div><div><h2>Tindak lanjut</h2><p>Lihat penghuni yang belum tercatat pembayarannya dan tanggal jatuh temponya.</p></div><div><h2>Simulasi tarif</h2><p>Bandingkan beberapa asumsi tarif atau biaya renovasi sebelum memperbarui data kamar.</p></div></section>
        <footer class="welcome-footer">KosKita · Pengelolaan kos</footer>
    </main>
</body>
</html>

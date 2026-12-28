<!doctype html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.clarity')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | KosKita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('koskita-theme') === 'dark') document.documentElement.dataset.theme = 'dark';
        if (sessionStorage.getItem('koskita-nav-dir') === 'forward') {
            document.documentElement.classList.add('nav-enter-right');
            sessionStorage.removeItem('koskita-nav-dir');
        }
    </script>
    @vite(['resources/css/app.css'])
</head>
<body class="public-page">
    <a class="skip-link" href="#login-form-panel">Lewati ke formulir masuk</a>
    <div class="public-stage login-stage" data-public-stage>
        <header class="login-topbar">
            <a class="login-back-link" href="{{ route('home') }}" data-slide-link="back" aria-label="Kembali ke beranda KosKita">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                <span>Kembali ke beranda</span>
            </a>
            <button class="theme-toggle" id="public-theme-toggle" type="button" aria-label="Aktifkan mode gelap" title="Ganti tema">
                <svg class="theme-icon-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                <svg class="theme-icon-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></svg>
            </button>
        </header>

        <main class="login-shell">
            <div class="login-frame">
                <aside class="login-aside" aria-label="Tentang KosKita">
                    <a class="brand login-aside-brand" href="{{ route('home') }}" data-slide-link="back">
                        <span class="brand-mark" aria-hidden="true">K</span><span>KosKita</span>
                    </a>
                    <div class="login-aside-body">
                        <p class="login-aside-kicker">Ruang kerja pemilik kos</p>
                        <h2>Pantau kondisi kos lebih tenang setiap hari.</h2>
                        <ul class="login-points">
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18M7 14V9h4v5"/></svg>
                                <span>Status kamar &amp; fasilitas AC/kamar mandi</span>
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19m-14 5h4"/></svg>
                                <span>Riwayat pembayaran &amp; pengingat jatuh tempo</span>
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h16M7 15l4-4 3 2 5-6"/></svg>
                                <span>Simulasi kenaikan tarif sebelum diterapkan</span>
                            </li>
                        </ul>
                    </div>
                    <p class="login-aside-note">Hanya pemilik terdaftar yang dapat mengakses data operasional.</p>
                </aside>

                <section class="panel login-panel" id="login-form-panel" aria-labelledby="login-title" data-clarity-mask="true">
                    <div class="login-panel-head">
                        <h1 id="login-title">Masuk ke KosKita</h1>
                        <p>Gunakan akun pemilik untuk mengelola data kos Anda.</p>
                    </div>

                    @if($errors->any())
                        <div class="flash error" role="alert">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="login-form">
                        @csrf
                        <div class="floating-field">
                            <input id="login-email" type="email" name="email" value="{{ old('email') }}" placeholder=" " autocomplete="username" required autofocus>
                            <label for="login-email">Email</label>
                        </div>
                        <div class="floating-field floating-field-password">
                            <input id="login-password" type="password" name="password" placeholder=" " autocomplete="current-password" required>
                            <label for="login-password">Kata sandi</label>
                            <button class="password-toggle" id="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.3M6.2 6.2A17.7 17.7 0 0 0 2 12s3.5 7 10 7a10.2 10.2 0 0 0 4.3-.9"/></svg>
                            </button>
                        </div>
                        <button class="button primary login-submit" type="submit" data-loading-label="Memeriksa...">Masuk</button>
                    </form>

                    <p class="login-footnote">Akun pemilik dibuat melalui perintah pengelola sistem.</p>
                </section>
            </div>
        </main>
    </div>

    <script>
        (() => {
            const themeBtn = document.getElementById('public-theme-toggle');
            const syncTheme = () => {
                if (!themeBtn) return;
                const isDark = document.documentElement.dataset.theme === 'dark';
                themeBtn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
                themeBtn.setAttribute('aria-pressed', String(isDark));
            };
            syncTheme();
            themeBtn?.addEventListener('click', () => {
                const isDark = document.documentElement.dataset.theme !== 'dark';
                document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
                localStorage.setItem('koskita-theme', isDark ? 'dark' : 'light');
                syncTheme();
            });

            const passwordInput = document.getElementById('login-password');
            const passwordToggle = document.getElementById('password-toggle');
            passwordToggle?.addEventListener('click', () => {
                const reveal = passwordInput.type === 'password';
                passwordInput.type = reveal ? 'text' : 'password';
                passwordToggle.setAttribute('aria-pressed', String(reveal));
                passwordToggle.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                passwordToggle.querySelector('.eye-open').hidden = reveal;
                passwordToggle.querySelector('.eye-closed').hidden = !reveal;
                passwordInput.focus();
            });

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            document.querySelectorAll('[data-slide-link]').forEach((link) => {
                link.addEventListener('click', (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                    if (reduceMotion.matches) return;
                    event.preventDefault();
                    const dir = link.dataset.slideLink === 'back' ? 'back' : 'forward';
                    sessionStorage.setItem('koskita-nav-dir', dir);
                    document.documentElement.classList.remove('nav-enter-left', 'nav-enter-right');
                    document.documentElement.classList.add(dir === 'back' ? 'nav-exit-right' : 'nav-exit-left');
                    window.setTimeout(() => { window.location.href = link.href; }, 240);
                });
            });
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    document.documentElement.classList.remove('nav-exit-left', 'nav-exit-right', 'nav-enter-left', 'nav-enter-right');
                }
            });
        })();
    </script>
</body>
</html>

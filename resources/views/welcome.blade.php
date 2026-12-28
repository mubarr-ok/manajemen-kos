<!doctype html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KosKita · Kelola kos dengan lebih terarah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('koskita-theme') === 'dark') document.documentElement.dataset.theme = 'dark';
        if (sessionStorage.getItem('koskita-nav-dir') === 'back') {
            document.documentElement.classList.add('nav-enter-left');
            sessionStorage.removeItem('koskita-nav-dir');
        }
    </script>
    @vite(['resources/css/app.css'])
    @if(config('services.clarity.project_id'))
    <script type="text/javascript">
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){
                (c[a].q=c[a].q||[]).push(arguments)
            };
            t=l.createElement(r);
            t.async=1;
            t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];
            y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script",
            @json(config('services.clarity.project_id')));
    </script>
@endif
</head>
<body class="public-page">
    <a class="skip-link" href="#konten-utama">Lewati ke konten utama</a>
    <div class="public-stage" data-public-stage>
        <div class="welcome-shell">
            <header class="welcome-header">
                <a class="brand" href="{{ route('home') }}" aria-label="KosKita, beranda">
                    <span class="brand-mark" aria-hidden="true">K</span><span>KosKita</span>
                </a>
                <nav class="welcome-nav" aria-label="Navigasi publik">
                    <a class="welcome-nav-link" href="#fitur">Fitur</a>
                    <button class="theme-toggle" id="public-theme-toggle" type="button" aria-label="Aktifkan mode gelap" title="Ganti tema">
                        <svg class="theme-icon-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                        <svg class="theme-icon-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></svg>
                    </button>
                    <a href="{{ route('login') }}" class="button primary" data-slide-link="forward">Masuk</a>
                </nav>
            </header>

            <main id="konten-utama">
                <section class="welcome-hero" aria-labelledby="welcome-title">
                    <div class="welcome-copy">
                        <h1 id="welcome-title">Kelola kamar, penghuni, dan pembayaran di satu tempat.</h1>
                        <p>Pantau pemasukan bulanan, cek kamar yang tersedia, lihat siapa yang belum membayar, dan uji dampak kenaikan tarif sebelum mengubah harga sewa.</p>
                        <div class="welcome-actions">
                            <a class="button primary welcome-cta" href="{{ route('login') }}" data-slide-link="forward">Masuk ke KosKita</a>
                            <a class="button outline" href="#fitur">Lihat cara kerja</a>
                        </div>
                        <dl class="welcome-highlights" aria-label="Ringkasan kemampuan">
                            <div>
                                <dt>Data operasional</dt>
                                <dd>Kamar, penghuni &amp; kontrak</dd>
                            </div>
                            <div>
                                <dt>Pengingat harian</dt>
                                <dd>Jatuh tempo &amp; tunggakan</dd>
                            </div>
                            <div>
                                <dt>Simulasi tarif</dt>
                                <dd>Perkiraan sebelum diubah</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="welcome-preview" aria-label="Pratinjau ilustratif dashboard KosKita dengan data contoh">
                        <div class="preview-chrome">
                            <div class="preview-brand">
                                <span class="brand-mark" aria-hidden="true">K</span>
                                <div>
                                    <b>Ringkasan kos</b>
                                    <small>Tampilan dashboard pemilik</small>
                                </div>
                            </div>
                            <span class="preview-date">Data contoh</span>
                        </div>

                        <div class="preview-stats">
                            <div class="preview-stat preview-stat-lime">
                                <span class="preview-stat-label">Pemasukan bulan ini</span>
                                <strong>Rp 4.250.000</strong>
                                <small>Dari pembayaran tercatat</small>
                            </div>
                            <div class="preview-stat">
                                <span class="preview-stat-label">Kamar terisi</span>
                                <strong>6 / 8</strong>
                                <small>2 kamar tersedia</small>
                            </div>
                        </div>

                        <div class="preview-lower">
                            <div class="preview-chart-card">
                                <div class="preview-card-head">
                                    <b>Tren 6 bulan</b>
                                    <small>Contoh grafik</small>
                                </div>
                                <div class="preview-bars" aria-hidden="true">
                                    <span style="--h: 52%"><i>Jul</i></span>
                                    <span style="--h: 64%"><i>Agu</i></span>
                                    <span style="--h: 58%"><i>Sep</i></span>
                                    <span style="--h: 76%"><i>Okt</i></span>
                                    <span style="--h: 70%"><i>Nov</i></span>
                                    <span class="is-current" style="--h: 92%"><i>Des</i></span>
                                </div>
                            </div>

                            <div class="preview-list-card">
                                <div class="preview-card-head">
                                    <b>Status kamar</b>
                                    <small>Ringkas</small>
                                </div>
                                <ul class="preview-room-list">
                                    <li>
                                        <span class="preview-room-num">01</span>
                                        <div><b>Kamar 01</b><small>AC · Dalam</small></div>
                                        <span class="status occupied"><i></i>Terisi</span>
                                    </li>
                                    <li>
                                        <span class="preview-room-num">03</span>
                                        <div><b>Kamar 03</b><small>Non-AC · Luar</small></div>
                                        <span class="status available"><i></i>Tersedia</span>
                                    </li>
                                    <li>
                                        <span class="preview-room-num">06</span>
                                        <div><b>Kamar 06</b><small>Jatuh tempo tgl. 5</small></div>
                                        <span class="status warning"><i></i>Tinjau</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="welcome-features" id="fitur" aria-labelledby="fitur-title" data-reveal-section>
                    <div class="welcome-section-head" data-reveal-item>
                        <h2 id="fitur-title">Dirancang untuk pekerjaan harian pemilik kos</h2>
                        <p>Semua fitur terhubung langsung dari data kamar hingga riwayat pembayaran dan simulasi tarif.</p>
                    </div>

                    <div class="welcome-bento">
                        <article class="welcome-feature welcome-feature-wide" data-reveal-item>
                            <span class="feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-12 4h3m-3 3h6"/></svg>
                            </span>
                            <div class="welcome-feature-copy">
                                <h3>Tindak lanjut pembayaran &amp; kontrak</h3>
                                <p>Ketahui penghuni yang belum tercatat pembayarannya, tagihan yang jatuh tempo dalam 7 hari, serta kontrak yang akan berakhir dalam 30 hari tanpa membuka catatan terpisah.</p>
                            </div>
                            <div class="welcome-status-row" aria-hidden="true">
                                <span class="status occupied"><i></i>Terisi</span>
                                <span class="status available"><i></i>Tersedia</span>
                                <span class="status warning"><i></i>Jatuh tempo</span>
                                <span class="status info"><i></i>Belum tercatat</span>
                            </div>
                        </article>

                        <article class="welcome-feature" data-reveal-item>
                            <span class="feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18M7 14V9h4v5m-8 6h18"/></svg>
                            </span>
                            <h3>Data kamar &amp; penghuni</h3>
                            <p>Atur tarif, tipe AC/Non-AC, kamar mandi dalam/luar, filter ketersediaan, serta riwayat penghuni dan pembayaran yang rapi.</p>
                        </article>

                        <article class="welcome-feature" data-reveal-item>
                            <span class="feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M7 15l4-4 3 2 5-6"/></svg>
                            </span>
                            <h3>Simulasi kenaikan tarif</h3>
                            <p>Bandingkan skenario kenaikan persen atau rupiah beserta asumsi respons penghuni sebelum benar-benar mengubah harga kamar.</p>
                        </article>
                    </div>
                </section>
            </main>

            <footer class="welcome-footer">
                <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true">K</span><span>KosKita</span></a>
                <p>Pengelolaan kos · Mode terang &amp; gelap</p>
                <a class="welcome-footer-link" href="{{ route('login') }}" data-slide-link="forward">Masuk ke akun pemilik</a>
            </footer>
        </div>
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

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            const revealSection = document.querySelector('[data-reveal-section]');
            if (revealSection) {
                const revealItems = [...revealSection.querySelectorAll('[data-reveal-item]')];
                const revealAll = () => {
                    revealSection.classList.add('is-revealed');
                    revealItems.forEach((item, index) => {
                        item.style.transitionDelay = `${index * 80}ms`;
                        item.classList.add('is-revealed');
                    });
                };

                if (reduceMotion.matches || window.location.hash === '#fitur') {
                    revealAll();
                } else {
                    revealSection.classList.add('is-reveal-pending');
                    revealItems.forEach((item) => item.classList.add('is-reveal-pending'));

                    if ('IntersectionObserver' in window) {
                        const observer = new IntersectionObserver((entries) => {
                            if (entries.some((entry) => entry.isIntersecting)) {
                                revealAll();
                                observer.disconnect();
                            }
                        }, { threshold: 0.14, rootMargin: '0px 0px -40px 0px' });
                        observer.observe(revealSection);
                    }

                    document.querySelectorAll('a[href="#fitur"]').forEach((anchor) => {
                        anchor.addEventListener('click', () => {
                            revealAll();
                        });
                    });

                    const onScrollReveal = () => {
                        const rect = revealSection.getBoundingClientRect();
                        if (window.scrollY > 120 || rect.top < window.innerHeight * 0.9) {
                            revealAll();
                            window.removeEventListener('scroll', onScrollReveal);
                        }
                    };
                    window.addEventListener('scroll', onScrollReveal, { passive: true });
                }
            }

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

@extends('layouts.app', ['title' => 'Pembayaran'])

@section('content')
    <div class="page-heading">
        <div>
            <h1>Pembayaran</h1>
            <p>Catat pembayaran sewa dan lihat riwayatnya.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('imports.index') }}" class="button outline">Impor pembayaran</a>
            <a href="#form-pembayaran" class="button accent">Catat pembayaran</a>
        </div>
    </div>

    <section class="panel payment-summary">
        <div class="summary-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M7 9h.01M17 15h.01"/></svg>
        </div>
        <div>
            <span>Pemasukan bulan ini</span>
            <b>Rp {{ number_format($currentMonthIncome, 0, ',', '.') }}</b>
            <small>{{ now()->translatedFormat('F Y') }}</small>
        </div>
    </section>

    <section class="panel table-panel payment-pagination-region" data-payment-pagination-region data-current-page="{{ $payments->currentPage() }}">
        <div class="panel-heading">
            <div><h2>Riwayat pembayaran</h2><p data-payment-count>{{ $payments->firstItem() ?? 0 }}–{{ $payments->lastItem() ?? 0 }} dari {{ $payments->total() }} pembayaran</p></div>
        </div>
        <form class="payment-filters" method="GET" action="{{ route('payments.index') }}" role="search" aria-label="Filter riwayat pembayaran">
            <label>Pencarian
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, kamar, atau catatan">
            </label>
            <label id="payment-filter-tenant-label">Penghuni
                <div class="select-menu" data-select-menu data-optional>
                    <select class="select-native" name="tenant" tabindex="-1" aria-hidden="true">
                        <option value="">Semua penghuni</option>
                        @foreach($filterTenants as $tenant)<option value="{{ $tenant->id }}" @selected(($filters['tenant'] ?? '') == $tenant->id)>{{ $tenant->name }}</option>@endforeach
                    </select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="payment-filter-tenant-options" aria-labelledby="payment-filter-tenant-label payment-filter-tenant-value">
                        <span id="payment-filter-tenant-value" data-select-value></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="select-options" id="payment-filter-tenant-options" role="listbox" aria-label="Filter berdasarkan penghuni" popover="manual" hidden>
                        <button class="select-option" type="button" role="option" data-value="" aria-selected="false">Semua penghuni<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        @foreach($filterTenants as $tenant)
                            <button class="select-option" type="button" role="option" data-value="{{ $tenant->id }}" aria-selected="false"><span class="option-copy"><span>{{ $tenant->name }}</span><small>· {{ $tenant->room?->name ?? $tenant->room_name ?? 'Kamar dihapus' }}</small></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        @endforeach
                    </div>
                </div>
            </label>
            <label>Periode sewa
                <input type="month" name="period" value="{{ $filters['period'] ?? '' }}">
            </label>
            <label id="payment-filter-sort-label">Urutkan
                <div class="select-menu" data-select-menu>
                    <select class="select-native" name="sort" tabindex="-1" aria-hidden="true">
                        <option value="date_desc" @selected($sort === 'date_desc')>Tanggal terbaru</option>
                        <option value="date_asc" @selected($sort === 'date_asc')>Tanggal terlama</option>
                        <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
                        <option value="name_desc" @selected($sort === 'name_desc')>Nama Z–A</option>
                        <option value="amount_desc" @selected($sort === 'amount_desc')>Nominal terbesar</option>
                        <option value="amount_asc" @selected($sort === 'amount_asc')>Nominal terkecil</option>
                        <option value="period_desc" @selected($sort === 'period_desc')>Periode terbaru</option>
                        <option value="period_asc" @selected($sort === 'period_asc')>Periode terlama</option>
                    </select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="payment-filter-sort-options" aria-labelledby="payment-filter-sort-label payment-filter-sort-value">
                        <span id="payment-filter-sort-value" data-select-value></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="select-options" id="payment-filter-sort-options" role="listbox" aria-label="Urutkan riwayat pembayaran" popover="manual" hidden>
                        <button class="select-option" type="button" role="option" data-value="date_desc" aria-selected="false">Tanggal terbaru<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="date_asc" aria-selected="false">Tanggal terlama<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="name_asc" aria-selected="false">Nama A–Z<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="name_desc" aria-selected="false">Nama Z–A<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="amount_desc" aria-selected="false">Nominal terbesar<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="amount_asc" aria-selected="false">Nominal terkecil<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="period_desc" aria-selected="false">Periode terbaru<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="period_asc" aria-selected="false">Periode terlama<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    </div>
                </div>
            </label>
            <div class="payment-filter-actions">
                <button class="button secondary" type="submit" data-loading-label="Memfilter...">Terapkan</button>
                @if(request()->filled('q') || request()->filled('tenant') || request()->filled('period') || $sort !== 'date_desc')
                    <a class="button outline" href="{{ route('payments.index') }}">Reset</a>
                @endif
            </div>
        </form>
        <div class="payment-table-viewport" data-payment-table-viewport>
            <div class="table-scroll" data-payment-table-scroll>
                <table class="payments-table">
                    <thead><tr><th scope="col">Penghuni</th><th scope="col">Kamar</th><th scope="col">Periode sewa</th><th scope="col">Tanggal bayar</th><th scope="col">Jumlah</th><th scope="col">Catatan</th><th scope="col">Aksi</th></tr></thead>
                    <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td><div class="table-person"><div class="payment-avatar">{{ strtoupper(substr($payment->tenant_name ?: $payment->tenant->name, 0, 1)) }}</div><span><b>{{ $payment->tenant_name ?: $payment->tenant->name }}</b>@if($payment->source === 'sintetis')<small class="cell-sub sample-data-label">Data contoh</small>@endif</span></div></td>
                                <td><span class="room-chip">{{ $payment->room_name ?: $payment->tenant->room?->name ?? $payment->tenant->room_name ?? 'Kamar dihapus' }}</span></td>
                                <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $payment->period)->translatedFormat('F Y') }}</td>
                                <td>{{ $payment->paid_at->translatedFormat('d M Y') }}</td>
                                <td><b class="amount">Rp {{ number_format($payment->amount, 0, ',', '.') }}</b></td>
                                <td>{{ $payment->note ?: 'Tanpa catatan' }}</td>
                                <td>
                                    <button class="icon-button danger-icon" type="button" title="Hapus" aria-label="Hapus pembayaran {{ $payment->tenant->name }}" aria-controls="delete-payment-{{ $payment->id }}" onclick="document.getElementById('delete-payment-{{ $payment->id }}').showModal()">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    </button>
                                    <dialog class="room-edit-dialog confirm-dialog" id="delete-payment-{{ $payment->id }}" aria-labelledby="delete-payment-title-{{ $payment->id }}" aria-describedby="delete-payment-description-{{ $payment->id }}">
                                        <form class="confirm-content" method="POST" action="{{ route('payments.destroy', $payment) }}">
                                            @csrf @method('DELETE')
                                            <span class="confirm-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg></span>
                                            <div class="confirm-copy"><h2 id="delete-payment-title-{{ $payment->id }}">Hapus pembayaran ini?</h2><p id="delete-payment-description-{{ $payment->id }}">Catatan pembayaran {{ $payment->tenant->name }} untuk {{ \Carbon\Carbon::createFromFormat('Y-m', $payment->period)->translatedFormat('F Y') }} akan dihapus dari riwayat.</p></div>
                                            <div class="confirm-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="button danger" type="submit">Hapus pembayaran</button></div>
                                        </form>
                                    </dialog>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="empty-state"><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6M9 16h3"/></svg></span><b>{{ $paymentCount ? 'Tidak ada pembayaran yang cocok' : 'Belum ada pembayaran' }}</b><p>{{ $paymentCount ? 'Coba ubah kata pencarian atau filter yang dipilih.' : 'Catat pembayaran untuk mengisi riwayat.' }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="payment-pagination-bar" data-payment-pagination-bar>
            {{ $payments->onEachSide(1)->links('pagination.koskita') }}
        </div>
        <p class="sr-only" aria-live="polite" data-payment-pagination-status></p>
    </section>

    <section class="panel form-panel" id="form-pembayaran">
        <div class="panel-heading"><div><h2>Catat pembayaran</h2><p>Isi penghuni, jumlah, dan periode sewa yang dibayar.</p></div></div>
        <form method="POST" action="{{ route('payments.store') }}" class="form-grid">
            @csrf
            <label id="tenant-select-label">Penghuni
                <div class="select-menu" data-select-menu>
                    <select class="select-native" name="tenant_id" tabindex="-1" aria-hidden="true">
                        <option value="">Pilih penghuni aktif</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant->id }}" data-rent-amount="{{ $tenant->monthly_rent ?? $tenant->room->price }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->name }} · {{ $tenant->room->name }}</option>
                        @endforeach
                    </select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="tenant-options" aria-labelledby="tenant-select-label tenant-select-value" aria-required="true">
                        <span id="tenant-select-value" data-select-value>Pilih penghuni aktif</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="select-options" id="tenant-options" role="listbox" aria-label="Pilih penghuni" popover="manual" hidden>
                        <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ old('tenant_id') ? 'false' : 'true' }}">Pilih penghuni aktif<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        @foreach($tenants as $tenant)
                            <button class="select-option" type="button" role="option" data-value="{{ $tenant->id }}" data-rent-amount="{{ $tenant->monthly_rent ?? $tenant->room->price }}" aria-selected="{{ old('tenant_id') == $tenant->id ? 'true' : 'false' }}">
                                <span class="option-copy"><span>{{ $tenant->name }}</span><small>· {{ $tenant->room->name }}</small></span>
                                <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </label>
            <label>Nominal pembayaran <small>Terisi dari tarif sewa penghuni; sesuaikan dengan jumlah yang diterima.</small>
                <div class="input-prefix"><span>Rp</span><input name="amount" type="number" inputmode="numeric" min="1" value="{{ old('amount') }}" placeholder="Pilih penghuni" required></div>
                <p class="flash warning payment-amount-warning" role="status" aria-live="polite" data-amount-warning hidden>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
                    <span data-amount-warning-message></span>
                </p>
            </label>
            <label>Periode sewa<input name="period" type="month" value="{{ old('period', now()->format('Y-m')) }}" required></label>
            <label>Tanggal pembayaran<input name="paid_at" type="date" value="{{ old('paid_at', now()->format('Y-m-d')) }}" required></label>
            <label class="span-two">Catatan <small>(opsional)</small><input name="note" placeholder="Contoh: Transfer BCA" value="{{ old('note') }}"></label>
            <div class="span-two form-actions"><button class="button primary">Simpan pembayaran</button></div>
        </form>
    </section>
@endsection

@section('scripts')
    <script>
        (() => {
            const region = document.querySelector('[data-payment-pagination-region]');
            if (!region) return;

            let currentPage = Math.max(1, Number(region.dataset.currentPage || new URL(window.location.href).searchParams.get('page') || 1));
            let activeController = null;
            let activeAnimations = [];
            let transitionToken = 0;

            const cleanupAnimations = () => {
                activeAnimations.forEach((anim) => anim.cancel());
                activeAnimations = [];
                const viewport = region.querySelector('[data-payment-table-viewport]');
                if (viewport) viewport.style.removeProperty('height');
                const currentBody = region.querySelector('.payments-table tbody');
                if (currentBody) currentBody.classList.remove('is-transitioning');
            };

            const restorePaginationFocus = (paginationBar, focusKey) => {
                if (!focusKey) return;
                let target = null;
                if (focusKey === 'next') {
                    target = paginationBar.querySelector('a[rel="next"]') || paginationBar.querySelector('.pagination-page.is-current') || paginationBar.querySelector('a[rel="prev"]');
                } else if (focusKey === 'prev') {
                    target = paginationBar.querySelector('a[rel="prev"]') || paginationBar.querySelector('.pagination-page.is-current') || paginationBar.querySelector('a[rel="next"]');
                } else if (focusKey.startsWith('page:')) {
                    const pageNum = focusKey.slice(5);
                    target = paginationBar.querySelector(`.pagination-page[aria-label="Halaman ${pageNum}"]`) || paginationBar.querySelector('.pagination-page.is-current');
                }
                if (!target) return;
                if (target.tagName !== 'A' && target.tagName !== 'BUTTON' && !target.hasAttribute('tabindex')) {
                    target.setAttribute('tabindex', '-1');
                }
                target.focus({ preventScroll: true });
            };

            const navigateToPage = async (url, { pushHistory = true, focusKey = null } = {}) => {
                const targetUrl = new URL(url, window.location.origin);
                const targetPage = Math.max(1, Number(targetUrl.searchParams.get('page') || 1));
                const direction = targetPage >= currentPage ? 1 : -1;

                if (activeController) activeController.abort();
                const controller = new AbortController();
                activeController = controller;
                const myToken = ++transitionToken;

                region.classList.add('is-loading');
                region.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(targetUrl.href, {
                        signal: controller.signal,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);

                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextRegion = doc.querySelector('[data-payment-pagination-region]');
                    const nextBody = nextRegion?.querySelector('.payments-table tbody');
                    const nextBar = nextRegion?.querySelector('[data-payment-pagination-bar]');
                    if (!nextRegion || !nextBody || !nextBar) {
                        window.location.assign(targetUrl.href);
                        return;
                    }

                    if (activeController !== controller || myToken !== transitionToken) return;

                    cleanupAnimations();

                    const viewport = region.querySelector('[data-payment-table-viewport]');
                    const currentScroll = region.querySelector('[data-payment-table-scroll]');
                    const currentBody = region.querySelector('.payments-table tbody');
                    const currentBar = region.querySelector('[data-payment-pagination-bar]');
                    const currentCount = region.querySelector('[data-payment-count]');
                    const nextCount = nextRegion.querySelector('[data-payment-count]');
                    const statusEl = region.querySelector('[data-payment-pagination-status]');

                    const wasFocusedInBar = Boolean(focusKey && currentBar?.contains(document.activeElement));

                    const adoptedBody = document.importNode(nextBody, true);
                    const adoptedBarNodes = [...nextBar.childNodes].map((node) => document.importNode(node, true));
                    const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches || typeof adoptedBody.animate !== 'function';
                    const fromHeight = viewport.getBoundingClientRect().height;

                    if (reduceMotion || !currentBody || !currentScroll) {
                        if (currentCount && nextCount) currentCount.textContent = nextCount.textContent;
                        currentBody?.replaceWith(adoptedBody);
                        currentBar.replaceChildren(...adoptedBarNodes);
                    } else {
                        viewport.style.height = `${fromHeight}px`;
                        currentBody.classList.add('is-transitioning');

                        const leaveAnim = currentBody.animate(
                            [
                                { transform: 'translate3d(0, 0, 0)', opacity: 1 },
                                { transform: `translate3d(${-direction * 10}px, 0, 0)`, opacity: 0 },
                            ],
                            { duration: 120, easing: 'cubic-bezier(0.4, 0, 1, 1)', fill: 'forwards' }
                        );
                        activeAnimations = [leaveAnim];

                        await leaveAnim.finished.catch(() => {});
                        if (myToken !== transitionToken) {
                            leaveAnim.cancel();
                            return;
                        }
                        leaveAnim.cancel();

                        if (currentCount && nextCount) currentCount.textContent = nextCount.textContent;
                        adoptedBody.classList.add('is-transitioning');
                        currentBody.replaceWith(adoptedBody);
                        currentBar.replaceChildren(...adoptedBarNodes);

                        const vpStyle = getComputedStyle(viewport);
                        const paddingY = (parseFloat(vpStyle.paddingTop) || 0) + (parseFloat(vpStyle.paddingBottom) || 0);
                        const toHeight = currentScroll.getBoundingClientRect().height + paddingY;

                        const enterAnim = adoptedBody.animate(
                            [
                                { transform: `translate3d(${direction * 12}px, 0, 0)`, opacity: 0 },
                                { transform: 'translate3d(0, 0, 0)', opacity: 1 },
                            ],
                            { duration: 240, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' }
                        );

                        const anims = [enterAnim];
                        if (Math.abs(toHeight - fromHeight) > 1) {
                            anims.push(viewport.animate(
                                [{ height: `${fromHeight}px` }, { height: `${toHeight}px` }],
                                { duration: 340, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' }
                            ));
                        }

                        activeAnimations = anims;

                        Promise.all(anims.map((anim) => anim.finished.catch(() => {}))).then(() => {
                            if (activeAnimations === anims) {
                                anims.forEach((anim) => anim.cancel());
                                activeAnimations = [];
                                viewport.style.removeProperty('height');
                                adoptedBody.classList.remove('is-transitioning');
                            }
                        });
                    }

                    currentPage = Math.max(1, Number(nextRegion.dataset.currentPage || targetPage));
                    region.dataset.currentPage = String(currentPage);

                    if (statusEl) {
                        const summary = currentBar.querySelector('.pagination-summary')?.textContent?.trim();
                        statusEl.textContent = summary ? `Halaman ${currentPage}. ${summary}` : `Halaman ${currentPage}`;
                    }

                    if (pushHistory) {
                        history.pushState({ paymentPage: currentPage }, '', targetUrl.href);
                    }

                    if (wasFocusedInBar) {
                        restorePaginationFocus(currentBar, focusKey);
                    }

                    const viewportTop = viewport.getBoundingClientRect().top;
                    if (viewportTop < 72) {
                        window.scrollTo({
                            top: Math.max(0, window.scrollY + viewportTop - 80),
                            behavior: reduceMotion ? 'auto' : 'smooth',
                        });
                    }
                } catch (error) {
                    if (error?.name === 'AbortError') return;
                    window.location.assign(targetUrl.href);
                } finally {
                    if (activeController === controller) {
                        activeController = null;
                        region.classList.remove('is-loading');
                        region.removeAttribute('aria-busy');
                    }
                }
            };

            region.addEventListener('click', (event) => {
                const link = event.target.closest('[data-payment-pagination-bar] a[href]');
                if (!link) return;
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target === '_blank') return;

                const targetUrl = new URL(link.href, window.location.origin);
                if (targetUrl.origin !== window.location.origin) return;

                event.preventDefault();

                const targetPage = Math.max(1, Number(targetUrl.searchParams.get('page') || 1));
                if (targetPage === currentPage && targetUrl.href === window.location.href) return;

                let focusKey = null;
                if (link.matches('[rel="next"]')) focusKey = 'next';
                else if (link.matches('[rel="prev"]')) focusKey = 'prev';
                else if (link.matches('.pagination-page')) focusKey = `page:${targetPage}`;

                navigateToPage(targetUrl.href, { pushHistory: true, focusKey });
            });

            window.addEventListener('popstate', () => {
                const targetUrl = new URL(window.location.href);
                const targetPage = Math.max(1, Number(targetUrl.searchParams.get('page') || 1));
                if (targetPage === currentPage) return;
                navigateToPage(targetUrl.href, { pushHistory: false });
            });
        })();
    </script>
@endsection

@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <div class="page-heading dashboard-heading">
        <div><h1>Ringkasan kos</h1><p>Pantau pemasukan, kondisi kamar, dan pembayaran yang perlu ditindaklanjuti.</p></div>
        <div class="dashboard-quick-actions"><a href="{{ route('simulations.index', ['scenario' => 'increase']) }}" class="button outline">Simulasikan kenaikan tarif</a><a href="{{ route('payments.index') }}#form-pembayaran" class="button primary">Catat pembayaran</a></div>
    </div>

    <form class="dashboard-filters panel" method="GET" action="{{ route('dashboard') }}" aria-label="Filter dashboard">
        <label id="dashboard-period-label">Periode
            <div class="select-menu" data-select-menu>
                <select class="select-native" name="period" tabindex="-1" aria-hidden="true">
                    @foreach($periodOptions as $value => $label)<option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>@endforeach
                </select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="dashboard-period-options" aria-labelledby="dashboard-period-label dashboard-period-value">
                    <span id="dashboard-period-value" data-select-value>{{ $periodOptions[$period] ?? $period }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="select-options" id="dashboard-period-options" role="listbox" aria-label="Pilih bulan periode dashboard" popover="manual" hidden>
                    @foreach($periodOptions as $value => $label)
                        <button class="select-option" type="button" role="option" data-value="{{ $value }}" aria-selected="{{ $period === $value ? 'true' : 'false' }}">
                            <span class="option-copy"><span>{{ $label }}</span></span>
                            <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </label>
        <label id="dashboard-room-label">Tipe kamar
            <div class="select-menu" data-select-menu data-optional>
                <select class="select-native" name="room_type" tabindex="-1" aria-hidden="true">
                    <option value="">Semua tipe</option>
                    <option value="AC" @selected($roomType === 'AC')>AC</option>
                    <option value="Non-AC" @selected($roomType === 'Non-AC')>Non-AC</option>
                    <option value="unassigned" @selected($roomType === 'unassigned')>Belum ditentukan</option>
                </select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="dashboard-room-options" aria-labelledby="dashboard-room-label dashboard-room-value">
                    <span id="dashboard-room-value" data-select-value>{{ match($roomType) { 'AC' => 'AC', 'Non-AC' => 'Non-AC', 'unassigned' => 'Belum ditentukan', default => 'Semua tipe' } }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="select-options" id="dashboard-room-options" role="listbox" aria-label="Filter berdasarkan tipe kamar" popover="manual" hidden>
                    <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$roomType ? 'true' : 'false' }}"><span class="option-copy"><span>Semua tipe</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="AC" aria-selected="{{ $roomType === 'AC' ? 'true' : 'false' }}"><span class="option-copy"><span>AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="Non-AC" aria-selected="{{ $roomType === 'Non-AC' ? 'true' : 'false' }}"><span class="option-copy"><span>Non-AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="unassigned" aria-selected="{{ $roomType === 'unassigned' ? 'true' : 'false' }}"><span class="option-copy"><span>Belum ditentukan</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                </div>
            </div>
        </label>
        <label id="dashboard-bathroom-label">Kamar mandi
            <div class="select-menu" data-select-menu data-optional>
                <select class="select-native" name="bathroom" tabindex="-1" aria-hidden="true">
                    <option value="">Semua fasilitas</option>
                    <option value="Dalam" @selected($bathroom === 'Dalam')>Dalam</option>
                    <option value="Luar" @selected($bathroom === 'Luar')>Luar</option>
                    <option value="unassigned" @selected($bathroom === 'unassigned')>Belum ditentukan</option>
                </select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="dashboard-bathroom-options" aria-labelledby="dashboard-bathroom-label dashboard-bathroom-value">
                    <span id="dashboard-bathroom-value" data-select-value>{{ match($bathroom) { 'Dalam' => 'Dalam', 'Luar' => 'Luar', 'unassigned' => 'Belum ditentukan', default => 'Semua fasilitas' } }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="select-options" id="dashboard-bathroom-options" role="listbox" aria-label="Filter berdasarkan fasilitas kamar mandi" popover="manual" hidden>
                    <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$bathroom ? 'true' : 'false' }}"><span class="option-copy"><span>Semua fasilitas</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="Dalam" aria-selected="{{ $bathroom === 'Dalam' ? 'true' : 'false' }}"><span class="option-copy"><span>Dalam</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="Luar" aria-selected="{{ $bathroom === 'Luar' ? 'true' : 'false' }}"><span class="option-copy"><span>Luar</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="unassigned" aria-selected="{{ $bathroom === 'unassigned' ? 'true' : 'false' }}"><span class="option-copy"><span>Belum ditentukan</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                </div>
            </div>
        </label>
        <div class="dashboard-filter-actions"><button class="button secondary" type="submit" data-loading-label="Memuat...">Terapkan filter</button>@if($roomType || $bathroom || $period !== now()->format('Y-m'))<a class="text-link" href="{{ route('dashboard') }}">Reset</a>@endif</div>
    </form>

    @if($warehouseRefreshWarning)
        <div class="flash warning" role="status" aria-live="polite"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg><span>{{ $warehouseRefreshWarning }} <a href="{{ request()->fullUrl() }}">Coba muat ulang</a></span></div>
    @elseif($lastSuccessfulWarehouseRun)
        <p class="source-note" aria-label="Status pembaruan data">Warehouse diperbarui {{ \Carbon\Carbon::parse($lastSuccessfulWarehouseRun->updated_at)->translatedFormat('d M Y, H.i') }} · {{ number_format($lastSuccessfulWarehouseRun->payment_rows) }} baris pembayaran diproses · {{ number_format($lastSuccessfulWarehouseRun->occupancy_rows) }} catatan hunian</p>
    @endif

    @if($roomCount === 0 && $income === 0 && $rooms->isEmpty())
        <section class="panel dashboard-no-data"><span class="empty-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18"/></svg></span><h2>Data tidak ditemukan</h2><p>Belum ada catatan untuk filter periode dan kamar ini.</p><div><a class="button outline" href="{{ route('dashboard') }}">Reset filter</a><a class="button primary" href="{{ route('payments.index') }}">Buka pembayaran</a></div></section>
    @else
        <section class="stats-grid" aria-label="Ringkasan kos">
            <a class="stat-card stat-card-link stat-income" href="{{ route('payments.index', ['period' => $period]) }}" aria-label="Lihat pembayaran periode {{ \Carbon\Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y') }}">
                <div class="stat-top"><span>Pemasukan · {{ \Carbon\Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y') }}</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M7 14l4-4 3 3 6-7"/></svg></span></div><div class="stat-value stat-money">Rp {{ number_format($income, 0, ',', '.') }}</div><div class="stat-note">@if($lastMonthIncome > 0){{ $income >= $lastMonthIncome ? 'Naik' : 'Turun' }} {{ number_format(abs(($income - $lastMonthIncome) / $lastMonthIncome * 100), 1, ',', '.') }}% dibanding bulan lalu @else — · Belum ada pembanding bulan lalu @endif</div>
            </a>
            <a class="stat-card stat-card-link" href="{{ route('tenants.index', ['contract' => 'ending']) }}"><div class="stat-top"><span>Kontrak berakhir · 30 hari</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-12 4h3m-3 3h6"/></svg></span></div><div class="stat-value">{{ $endingContracts->count() }}</div><div class="stat-note">{{ $endingContracts->isNotEmpty() ? 'Perlu ditinjau sebelum kontrak berakhir' : 'Tidak ada kontrak yang segera berakhir' }}</div></a>
            <a class="stat-card stat-card-link" href="#followup-unpaid"><div class="stat-top"><span>Sewa belum tercatat · perkiraan</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19m-14 5h4"/></svg></span></div><div class="stat-value stat-money">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</div><div class="stat-note">{{ $periodUnpaidCount }} penghuni · dihitung dari tarif kamar saat ini</div></a>
            <a class="stat-card stat-card-link" href="{{ route('rooms.index', array_filter(['availability' => 'available', 'type' => $roomType, 'bathroom' => $bathroom])) }}"><div class="stat-top"><span>Kamar tersedia</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5h16v16M8 9h8M8 13h3m2 0h3M8 17h8"/></svg></span></div><div class="stat-value">{{ $currentRoomCount ? $availableRoomCount : '—' }}</div><div class="stat-note">{{ $currentRoomCount ? 'Dari '.$currentRoomCount.' kamar saat ini' : 'Belum ada data kamar' }}</div></a>
        </section>
        <p class="source-note">KPI SIE hanya menghitung pembayaran operasional. Data sintetis tidak disertakan.</p>

        <section class="analytics-grid" aria-label="Analisis periode terpilih">
            <article class="panel analytics-card"><div class="panel-heading"><div><h2>Tren pemasukan</h2><p>Enam bulan sampai {{ \Carbon\Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y') }}</p></div></div>
                @php($maxIncome = max(1, ...$incomeTrend))
                <div class="income-chart" role="group" aria-label="Pilih bulan untuk melihat pembayaran">
                    @foreach($incomeTrend as $i => $amount)@php($chartPeriod = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $period.'-01')->subMonths(5 - $i)->format('Y-m'))<a class="chart-column {{ $loop->last ? 'is-current' : '' }}" href="{{ route('payments.index', ['period' => $chartPeriod]) }}" aria-label="Lihat pembayaran {{ $trendLabels[$i] }}, Rp {{ number_format($amount, 0, ',', '.') }}"><div class="chart-track" title="{{ $trendLabels[$i] }}: Rp {{ number_format($amount, 0, ',', '.') }}"><span class="chart-bar {{ $loop->last ? 'current' : '' }}" style="--bar-height: {{ max(3, (int) round($amount / $maxIncome * 100)) }}%"></span></div><span class="chart-month">{{ $trendLabels[$i] }}</span><small title="Rp {{ number_format($amount, 0, ',', '.') }}">Rp {{ number_format($amount, 0, ',', '.') }}</small></a>@endforeach
                </div>
            </article>
            <article class="panel analytics-card"><div class="panel-heading"><div><h2>Pembayaran tepat waktu</h2><p>Penghuni dengan tanggal jatuh tempo tercatat</p></div></div>
                @if($onTimePercent === null)<div class="empty-state compact"><b>Belum cukup data</b><p>KPI muncul setelah tanggal jatuh tempo dan pembayaran tercatat.</p></div>@else
                    <div class="timeliness-summary"><strong>{{ $onTimePercent }}<small>%</small></strong><span>{{ $onTimeCount }} tepat waktu dari {{ $timelinessTotal }} pembayaran yang dapat dinilai</span></div>
                    <div class="timeliness-bar" role="img" aria-label="{{ $onTimeCount }} pembayaran tepat waktu dan {{ $lateCount }} terlambat"><span class="timely" style="width: {{ $onTimePercent }}%"></span></div>
                    <div class="chart-legend"><span><i class="legend-dot timely-dot"></i>Tepat waktu · {{ $onTimeCount }}</span><span><i class="legend-dot late-dot"></i>Terlambat · {{ $lateCount }}</span></div>
                @endif
            </article>
        </section>
        <div class="dashboard-grid">
            <section class="panel room-panel" aria-labelledby="room-summary-title">
                <div class="panel-heading"><div><h2 id="room-summary-title">Status kamar</h2><p>{{ $rooms->count() }} kamar · kondisi terkini</p></div><a class="text-link" href="{{ route('rooms.index', array_filter(['type' => $roomType, 'bathroom' => $bathroom])) }}">Kelola kamar</a></div>
                @if($rooms->isEmpty())<div class="empty-state compact"><b>Belum ada kamar</b><p>Tambahkan kamar untuk melihat statusnya di sini.</p><a class="button primary" href="{{ route('rooms.index') }}#form-kamar">Tambah kamar</a></div>@else
                <div class="dashboard-room-carousel" data-dashboard-room-carousel>
                    <div class="dashboard-room-viewport" data-dashboard-room-viewport tabindex="0" aria-label="Daftar kamar. Gunakan tombol panah kiri dan kanan untuk berpindah kolom.">
                        <div class="dashboard-room-track" data-dashboard-room-track>
                            @foreach($rooms->chunk(2) as $roomColumn)<div class="dashboard-room-column">@foreach($roomColumn as $room)<a class="dashboard-room-card" href="{{ route('rooms.show', $room) }}" aria-label="Buka detail {{ $room->name }}"><div class="room-card-topline"><span class="room-avatar">{{ substr($room->name, -2) }}</span><span class="status {{ $room->active_tenants_count ? 'occupied' : 'available' }}"><i></i>{{ $room->active_tenants_count ? 'Terisi' : 'Tersedia' }}</span></div><b>{{ $room->name }}</b><span class="dashboard-room-tenant">{{ $room->tenants->first()?->name ?? 'Belum ada penghuni' }}</span><small>Rp {{ number_format($room->price, 0, ',', '.') }} / bulan</small><span class="dashboard-room-open">Lihat detail <span aria-hidden="true">→</span></span></a>@endforeach</div>@endforeach
                        </div>
                    </div>
                    <div class="dashboard-room-controls" data-dashboard-room-controls hidden><button class="icon-button" type="button" data-dashboard-room-prev aria-label="Geser kamar ke kiri"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button><button class="icon-button" type="button" data-dashboard-room-next aria-label="Geser kamar ke kanan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button></div>
                </div>
                @endif
            </section>

            <div class="dashboard-side-stack">
                <section class="panel action-panel" aria-labelledby="followup-title"><div class="panel-heading"><div><h2 id="followup-title">Tindak lanjut</h2><p>Per hari ini · pembayaran periode {{ now()->translatedFormat('F Y') }}</p></div></div>
                    @if($unpaidTenants->isEmpty() && $dueSoonTenants->isEmpty() && $endingContracts->isEmpty())<div class="empty-state compact"><b>Tidak ada tindak lanjut</b><p>Tagihan dan kontrak penghuni aktif tidak membutuhkan perhatian saat ini.</p></div>@endif
                    @if($unpaidTenants->isNotEmpty())<div class="followup-heading" id="followup-unpaid">Pembayaran belum tercatat · {{ $unpaidTenants->count() }}</div>@foreach($unpaidTenants as $tenant)<a class="room-row followup-row-link" href="{{ $tenant->room ? route('rooms.show', $tenant->room) : route('tenants.index') }}"><div class="room-avatar">{{ substr($tenant->room?->name ?? $tenant->room_name ?? '—', -2) }}</div><div class="room-info"><b>{{ $tenant->name }}</b><span>{{ $tenant->room?->name ?? $tenant->room_name ?? 'Kamar dihapus' }} · jatuh tempo tgl. {{ $tenant->due_day ?? '—' }}</span></div><span class="status {{ $tenant->due_day && now()->day > $tenant->due_day ? 'overdue' : 'info' }}"><i></i>{{ $tenant->due_day && now()->day > $tenant->due_day ? 'Terlambat' : 'Belum tercatat' }}</span></a>@endforeach @endif
                    @if($dueSoonTenants->isNotEmpty())<div class="followup-heading">Jatuh tempo 7 hari ke depan</div>@foreach($dueSoonTenants as $tenant)<div class="room-row"><div class="room-avatar">{{ substr($tenant->room?->name ?? '—', -2) }}</div><div class="room-info"><b>{{ $tenant->name }}</b><span>{{ $tenant->room?->name ?? 'Kamar dihapus' }} · {{ $tenant->next_due_at->translatedFormat('d M Y') }}</span></div><span class="status warning"><i></i>Jatuh tempo</span></div>@endforeach @endif
                    @if($endingContracts->isNotEmpty())<div class="followup-heading" id="followup-contracts">Kontrak berakhir 30 hari ke depan</div>@foreach($endingContracts as $tenant)<a class="room-row followup-row-link" href="{{ $tenant->room ? route('rooms.show', $tenant->room) : route('tenants.index') }}"><div class="room-avatar">{{ substr($tenant->room?->name ?? '—', -2) }}</div><div class="room-info"><b>{{ $tenant->name }}</b><span>{{ $tenant->room?->name ?? 'Kamar dihapus' }} · {{ $tenant->contract_ends_at->translatedFormat('d M Y') }}</span></div><span class="status warning"><i></i>Segera habis</span></a>@endforeach @endif
                    <a class="text-link action-link" href="{{ route('payments.index') }}">Lihat pembayaran</a>
                </section>
                <section class="panel payment-panel" aria-labelledby="recent-payments-title"><div class="panel-heading"><div><h2 id="recent-payments-title">Pembayaran terbaru</h2><p>Periode {{ \Carbon\Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y') }}</p></div></div>
                    @forelse($payments as $payment)<div class="payment-row"><div class="payment-avatar">{{ strtoupper(substr($payment->tenant_name ?: $payment->tenant?->name ?? 'P', 0, 1)) }}</div><div class="payment-info"><b>{{ $payment->tenant_name ?: $payment->tenant?->name ?? 'Penghuni dihapus' }}</b><span>{{ $payment->room_name ?: $payment->tenant?->room?->name ?? $payment->tenant?->room_name ?? 'Kamar dihapus' }} · {{ $payment->paid_at->translatedFormat('d M Y') }}</span></div><strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong></div>@empty<div class="empty-state compact"><b>Belum ada pembayaran</b><p>Catatan untuk periode ini akan muncul di sini.</p><a href="{{ route('payments.index') }}#form-pembayaran" class="button primary">Catat pembayaran</a></div>@endforelse
                    <a class="text-link action-link" href="{{ route('payments.index', ['period' => $period]) }}">Lihat riwayat pembayaran</a>
                </section>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    <script>
        (() => {
            const carousel = document.querySelector('[data-dashboard-room-carousel]');
            if (!carousel) return;
            const viewport = carousel.querySelector('[data-dashboard-room-viewport]');
            const track = carousel.querySelector('[data-dashboard-room-track]');
            const columns = [...track.children];
            const controls = carousel.querySelector('[data-dashboard-room-controls]');
            const previous = carousel.querySelector('[data-dashboard-room-prev]');
            const next = carousel.querySelector('[data-dashboard-room-next]');
            let index = 0, visible = 3, step = 0;
            const update = () => {
                visible = innerWidth <= 767 ? 1 : innerWidth <= 1100 ? 2 : 3;
                const gap = 12;
                const columnWidth = columns.length ? (viewport.clientWidth - gap * (visible - 1)) / visible : 0;
                carousel.style.setProperty('--dashboard-column-width', `${columnWidth}px`);
                step = columnWidth + gap;
                const last = Math.max(0, columns.length - visible);
                index = Math.min(index, last);
                controls.hidden = last === 0;
                track.style.transform = `translate3d(${-index * step}px,0,0)`;
                previous.disabled = index === 0;
                next.disabled = index === last;
                carousel.classList.toggle('has-overflow', last > 0);
            };
            previous.addEventListener('click', () => { index = Math.max(0, index - 1); update(); });
            next.addEventListener('click', () => { index = Math.min(columns.length - visible, index + 1); update(); });
            viewport.addEventListener('keydown', event => {
                if (event.key === 'ArrowLeft') { event.preventDefault(); previous.click(); }
                if (event.key === 'ArrowRight') { event.preventDefault(); next.click(); }
            });
            new ResizeObserver(update).observe(viewport);
            window.addEventListener('resize', update);
            update();
        })();
    </script>
@endsection

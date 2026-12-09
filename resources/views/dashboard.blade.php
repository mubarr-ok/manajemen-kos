@extends('layouts.app', ['title' => 'Ringkasan'])

@section('content')
    <div class="page-heading">
        <div>
            <h1>Ringkasan kos</h1>
            <p>Pemasukan, kamar, dan pembayaran bulan ini.</p>
        </div>
        <a href="{{ route('payments.index') }}#form-pembayaran" class="button primary">Catat pembayaran</a>
    </div>

    <section class="stats-grid" aria-label="Ringkasan operasional">
        <article class="stat-card stat-income">
            <div class="stat-top"><span>Pemasukan bulan ini</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M7 14l4-4 3 3 6-7"/></svg></span></div>
            <div class="stat-value stat-money">Rp {{ number_format($income, 0, ',', '.') }}</div>
            <div class="stat-note">@if($lastMonthIncome > 0){{ $income >= $lastMonthIncome ? 'Naik' : 'Turun' }} {{ number_format(abs(($income - $lastMonthIncome) / $lastMonthIncome * 100), 1, ',', '.') }}% dibanding bulan lalu @else Pemasukan bulan lalu Rp 0 @endif</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span>Kamar terisi</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18M7 14V9h4v5"/></svg></span></div>
            <div class="stat-value">{{ $roomCount ? round($occupiedCount / $roomCount * 100) : 0 }}<small>%</small></div>
            <div class="stat-note">{{ $occupiedCount }} dari {{ $roomCount }} kamar terisi</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span>Sewa belum tercatat</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19m-14 5h4"/></svg></span></div>
            <div class="stat-value stat-money">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</div>
            <div class="stat-note">{{ $unpaidTenants->count() }} penghuni belum punya catatan bulan ini</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span>Kamar tersedia</span><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5h16v16M8 9h8M8 13h3m2 0h3M8 17h8"/></svg></span></div>
            <div class="stat-value">{{ max(0, $roomCount - $occupiedCount) }}</div>
            <div class="stat-note">Dari {{ $roomCount }} kamar</div>
        </article>
    </section>

    <div class="dashboard-grid">
        <section class="panel room-panel" aria-labelledby="room-summary-title">
            <div class="panel-heading">
                <div><h2 id="room-summary-title">Status kamar</h2><p>{{ $roomCount }} kamar terdaftar</p></div>
                <a class="text-link" href="{{ route('rooms.index') }}">Kelola kamar</a>
            </div>
            @forelse($rooms as $room)
                <div class="room-row">
                    <div class="room-avatar">{{ substr($room->name, -2) }}</div>
                    <div class="room-info">
                        <b>{{ $room->name }}{{ $room->tenants->isNotEmpty() ? ' · '.$room->tenants->first()->name : '' }}</b>
                        <span>Rp {{ number_format($room->price, 0, ',', '.') }} per bulan</span>
                    </div>
                    <span class="status {{ $room->tenants_count ? 'occupied' : 'left' }}"><i></i>{{ $room->tenants_count ? 'Terisi' : 'Kosong' }}</span>
                </div>
            @empty
                <div class="empty-state">
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18"/></svg></span>
                    <b>Belum ada kamar</b><p>Tambahkan kamar untuk mencatat penghuni dan sewa.</p>
                    <a href="{{ route('rooms.index') }}#form-kamar" class="button primary">Tambah kamar</a>
                </div>
            @endforelse
        </section>

        <div class="dashboard-side-stack">
            <section class="panel action-panel" aria-labelledby="followup-title">
                <div class="panel-heading">
                    <div>
                        <h2 id="followup-title">Pembayaran belum tercatat</h2>
                        <p>
                            @if($activeTenants->isEmpty())
                                Belum ada penghuni aktif.
                            @else
                                Pembayaran tercatat untuk {{ $activeTenants->count() - $unpaidTenants->count() }} dari {{ $activeTenants->count() }} penghuni bulan ini.
                            @endif
                        </p>
                    </div>
                </div>
                @forelse($unpaidTenants as $tenant)
                    <div class="room-row">
                        <div class="room-avatar">{{ substr($tenant->room->name, -2) }}</div>
                        <div class="room-info"><b>{{ $tenant->name }}</b><span>{{ $tenant->room->name }} · jatuh tempo tgl. {{ $tenant->due_day }}</span></div>
                        <span class="status {{ now()->day > $tenant->due_day ? 'overdue' : 'info' }}"><i></i>{{ now()->day > $tenant->due_day ? 'Terlambat' : 'Belum tercatat' }}</span>
                    </div>
                @empty
                    <div class="empty-state compact">
                        <b>
                            @if($activeTenants->isEmpty())
                                Belum ada penghuni aktif.
                            @else
                                Tidak ada pembayaran yang tertunda.
                            @endif
                        </b>
                        <p>
                            @if($activeTenants->isEmpty())
                                Tambahkan penghuni untuk melihat catatan pembayaran.
                            @else
                                Catatan pembayaran bulan ini sudah lengkap.
                            @endif
                        </p>
                    </div>
                @endforelse
                @if($dueSoonTenants->isNotEmpty())
                    <div class="followup-heading">Jatuh tempo 7 hari ke depan</div>
                    @foreach($dueSoonTenants as $tenant)
                        <div class="room-row"><div class="room-avatar">{{ substr($tenant->room->name, -2) }}</div><div class="room-info"><b>{{ $tenant->name }}</b><span>{{ $tenant->room->name }} · {{ $tenant->next_due_at->translatedFormat('d M Y') }}</span></div><span class="status warning"><i></i>Jatuh tempo</span></div>
                    @endforeach
                @endif
                @if($endingContracts->isNotEmpty())
                    <div class="followup-heading">Kontrak berakhir 30 hari ke depan</div>
                    @foreach($endingContracts as $tenant)
                        <div class="room-row"><div class="room-avatar">{{ substr($tenant->room->name, -2) }}</div><div class="room-info"><b>{{ $tenant->name }}</b><span>{{ $tenant->room->name }} · berakhir {{ $tenant->contract_ends_at->translatedFormat('d M Y') }}</span></div><span class="status warning"><i></i>Segera habis</span></div>
                    @endforeach
                @endif
                <a class="text-link action-link" href="{{ route('payments.index') }}">Lihat pembayaran</a>
            </section>

            <section class="panel payment-panel" aria-labelledby="recent-payments-title">
                <div class="panel-heading"><div><h2 id="recent-payments-title">Pembayaran terbaru</h2><p>Catatan pembayaran paling baru.</p></div></div>
                @forelse($payments as $payment)
                    <div class="payment-row">
                        <div class="payment-avatar">{{ strtoupper(substr($payment->tenant->name, 0, 1)) }}</div>
                        <div class="payment-info"><b>{{ $payment->tenant->name }}</b><span>{{ $payment->tenant->room?->name ?? $payment->tenant->room_name ?? 'Kamar dihapus' }} · {{ $payment->paid_at->translatedFormat('d M Y') }}</span></div>
                        <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong>
                    </div>
                @empty
                    <div class="empty-state compact"><b>Belum ada pembayaran</b><p>Pembayaran yang dicatat akan muncul di sini.</p><a href="{{ route('payments.index') }}#form-pembayaran" class="button primary">Catat pembayaran</a></div>
                @endforelse
            </section>
        </div>
    </div>
@endsection

@extends('layouts.app', ['title' => $room->name])

@section('content')
    <div class="page-heading">
        <div>
            <a class="text-link" href="{{ route('rooms.index') }}">Kembali ke data kamar</a>
            <h1>{{ $room->name }}</h1>
            <p>Detail kamar, penghuni, dan riwayat pembayaran.</p>
        </div>
        <span class="status {{ $room->is_occupied ? 'occupied' : 'available' }}"><i></i>{{ $room->is_occupied ? 'Terisi' : 'Tersedia' }}</span>
    </div>

    <section class="stats-grid room-detail-stats" aria-label="Ringkasan {{ $room->name }}">
        <article class="stat-card"><div class="stat-top"><span>Tarif per bulan</span></div><div class="stat-value stat-money">Rp {{ number_format($room->price, 0, ',', '.') }}</div><div class="stat-note">Tarif kamar saat ini</div></article>
        <article class="stat-card"><div class="stat-top"><span>Penghuni aktif</span></div><div class="stat-value">{{ $room->active_tenants_count }}</div><div class="stat-note">Penghuni yang masih menempati kamar</div></article>
        <article class="stat-card"><div class="stat-top"><span>Fasilitas</span></div><div class="stat-value room-detail-facility">{{ $room->ac_type ?: '—' }}</div><div class="stat-note">Kamar mandi {{ $room->bathroom ? strtolower($room->bathroom) : 'belum dicatat' }} · {{ $room->floor !== null ? 'Lantai '.$room->floor : 'lantai belum dicatat' }}</div></article>
    </section>

    <section class="panel room-detail-panel" aria-labelledby="room-detail-title">
        <div class="panel-heading"><div><h2 id="room-detail-title">Penghuni dan pembayaran</h2><p>Penghuni aktif maupun riwayat penghuni kamar ini.</p></div></div>
        @forelse($room->tenants as $tenant)
            @php($isActive = !$tenant->moved_out_at && $tenant->source !== 'sintetis')
            <article class="room-detail-tenant">
                <div class="room-detail-tenant-heading">
                    <div><h3>{{ $tenant->name }}</h3><p>{{ $isActive ? 'Mulai tinggal' : 'Riwayat tinggal' }} {{ $tenant->started_at?->translatedFormat('d M Y') ?? '—' }}@if(!$isActive && $tenant->moved_out_at) · pindah {{ $tenant->moved_out_at->translatedFormat('d M Y') }}@endif</p></div>
                    <span class="status {{ $isActive ? 'occupied' : 'available' }}"><i></i>{{ $isActive ? 'Aktif' : 'Selesai' }}</span>
                </div>
                <div class="room-detail-tenant-meta">
                    <span>{{ $tenant->phone ?: 'Nomor telepon belum dicatat' }}</span>
                    <span>Jatuh tempo tanggal {{ $tenant->due_day ?: '—' }}</span>
                    <span>Kontrak berakhir {{ $tenant->contract_ends_at?->translatedFormat('d M Y') ?? 'belum ditentukan' }}</span>
                </div>
                @if($tenant->payments->isNotEmpty())
                    <div class="room-detail-payments">
                        <h4>Pembayaran terakhir</h4>
                        @foreach($tenant->payments as $payment)
                            <a class="room-detail-payment-row" href="{{ route('payments.index', ['tenant' => $tenant->id, 'period' => $payment->period]) }}">
                                <span>{{ \Carbon\Carbon::createFromFormat('Y-m', $payment->period)->translatedFormat('F Y') }} · dibayar {{ $payment->paid_at->translatedFormat('d M Y') }}</span>
                                <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong>
                            </a>
                        @endforeach
                        <a class="text-link" href="{{ route('payments.index', ['tenant' => $tenant->id]) }}">Lihat semua pembayaran {{ $tenant->name }}</a>
                    </div>
                @else
                    <p class="room-detail-no-payment">Belum ada catatan pembayaran untuk penghuni ini.</p>
                @endif
            </article>
        @empty
            <div class="empty-state compact"><b>Belum ada riwayat penghuni</b><p>Penghuni kamar akan tampil di sini setelah ditambahkan.</p><a class="button primary" href="{{ route('tenants.index') }}">Buka data penghuni</a></div>
        @endforelse
    </section>

    @if($room->description)
        <section class="panel room-detail-panel"><div class="panel-heading"><div><h2>Catatan kamar</h2></div></div><p>{{ $room->description }}</p></section>
    @endif
@endsection

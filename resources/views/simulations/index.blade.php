@extends('layouts.app', ['title' => 'Simulasi'])

@section('content')
    <div class="page-heading"><div><h1>Simulasi keputusan</h1><p>Bandingkan kemungkinan dampak sebelum mengubah tarif atau merenovasi kamar.</p></div></div>
    <nav class="simulation-tabs" aria-label="Pilih skenario">
        <a href="{{ route('simulations.index', ['scenario' => 'increase']) }}" @class(['active' => $scenario === 'increase']) @if($scenario === 'increase') aria-current="page" @endif>Kenaikan tarif</a>
        <a href="{{ route('simulations.index', ['scenario' => 'renovation']) }}" @class(['active' => $scenario === 'renovation']) @if($scenario === 'renovation') aria-current="page" @endif>Renovasi kamar</a>
    </nav>

    <section class="panel simulation-panel">
        <div class="panel-heading"><div><h2>{{ $scenario === 'increase' ? 'Uji kenaikan tarif' : 'Uji biaya renovasi' }}</h2><p>Semua nilai berikut adalah asumsi yang dapat diubah.</p></div><span class="assumption-label">Simulasi</span></div>
        @if($scenario === 'increase')
            <form method="GET" action="{{ route('simulations.index') }}" class="form-grid simulation-form">
                <input type="hidden" name="scenario" value="increase">
                <label>Kenaikan tarif (%) <small>Asumsi, 0–30%</small><input type="number" inputmode="decimal" name="increase" min="0" max="30" step="0.1" value="{{ $data['increase'] ?? '' }}" placeholder="Contoh: 10" required></label>
                <label>Kamar kosong setelah kenaikan <small>Asumsi jumlah kamar</small><input type="number" inputmode="numeric" name="vacancies" min="0" max="{{ $occupied->count() }}" value="{{ $data['vacancies'] ?? '' }}" placeholder="Contoh: 1" required></label>
                <div class="span-two form-actions"><button class="button primary" type="submit" disabled data-simulation-submit>Hitung dampak</button><a class="button outline" href="{{ route('simulations.index') }}">Atur ulang</a></div>
            </form>
            @if($calculated)
            <div class="simulation-result" aria-live="polite">
                <div><span>Pendapatan sebelum</span><strong>Rp {{ number_format($baseline, 0, ',', '.') }}</strong><small>Tarif seluruh kamar berpenghuni saat ini.</small></div>
                <div><span>Pendapatan sesudah</span><strong>Rp {{ number_format($increaseAfter, 0, ',', '.') }}</strong><small>Rata-rata tarif aktif Rp {{ number_format($average, 0, ',', '.') }} per kamar.</small></div>
                <div><span>Perubahan per bulan</span><strong class="{{ $increaseAfter >= $baseline ? 'result-positive' : 'result-negative' }}">{{ $increaseAfter >= $baseline ? '+' : '−' }}Rp {{ number_format(abs($increaseAfter - $baseline), 0, ',', '.') }}</strong><small>Rumus: (pendapatan − kamar kosong × rata-rata tarif) × (1 + kenaikan).</small></div>
            </div>
            <div class="simulation-compare" aria-label="Perbandingan pendapatan bulanan"><div><span>Sebelum</span><i style="--compare-width: {{ $baseline ? 100 : 0 }}%"></i><b>Rp {{ number_format($baseline, 0, ',', '.') }}</b></div><div><span>Sesudah</span><i style="--compare-width: {{ $baseline ? min(100, (int) round($increaseAfter / max($baseline, $increaseAfter, 1) * 100)) : ($increaseAfter ? 100 : 0) }}%"></i><b>Rp {{ number_format($increaseAfter, 0, ',', '.') }}</b></div></div>
            @else<div class="simulation-prompt">Masukkan parameter asumsi untuk melihat perbandingan pendapatan.</div>@endif
        @else
            <form method="GET" action="{{ route('simulations.index') }}" class="form-grid simulation-form">
                <input type="hidden" name="scenario" value="renovation">
                <label id="simulation-room-label">Pilih kamar <small>Asumsi kamar yang direnovasi</small>
                    <div class="select-menu" data-select-menu>
                        <select class="select-native" name="room_id" tabindex="-1" aria-hidden="true">
                            <option value="">Pilih kamar</option>
                            @foreach($rooms as $option)<option value="{{ $option->id }}" @selected(($data['room_id'] ?? '') == $option->id)>{{ $option->name }} · Rp {{ number_format($option->price, 0, ',', '.') }}/bulan</option>@endforeach
                        </select>
                        <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="simulation-room-options" aria-labelledby="simulation-room-label simulation-room-value" aria-required="true">
                            <span id="simulation-room-value" data-select-value>Pilih kamar</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="select-options" id="simulation-room-options" role="listbox" aria-label="Pilih kamar yang direnovasi" popover="manual" hidden>
                            <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ ($data['room_id'] ?? '') ? 'false' : 'true' }}">Pilih kamar<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                            @foreach($rooms as $option)
                                <button class="select-option" type="button" role="option" data-value="{{ $option->id }}" aria-selected="{{ ($data['room_id'] ?? '') == $option->id ? 'true' : 'false' }}">
                                    <span class="option-copy"><span>{{ $option->name }}</span><small>· Rp {{ number_format($option->price, 0, ',', '.') }}/bulan</small></span>
                                    <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </label>
                <label>Biaya renovasi <small>Asumsi rupiah</small><input type="number" inputmode="numeric" name="cost" min="0" value="{{ $data['cost'] ?? '' }}" placeholder="Contoh: 5000000" required></label>
                <label>Lama kamar kosong (bulan) <small>Asumsi, 0–36 bulan</small><input type="number" inputmode="numeric" name="empty_months" min="0" max="36" value="{{ $data['empty_months'] ?? '' }}" placeholder="Contoh: 1" required></label>
                <label>Tarif baru per bulan <small>Asumsi setelah renovasi</small><input type="number" inputmode="numeric" name="new_price" min="0" value="{{ $data['new_price'] ?? ($room?->price ?? '') }}" placeholder="Contoh: 1200000" required></label>
                <div class="span-two form-actions"><button class="button primary" type="submit" disabled data-simulation-submit>Hitung dampak</button><a class="button outline" href="{{ route('simulations.index', ['scenario' => 'renovation']) }}">Atur ulang</a></div>
            </form>
            @if($calculated)
            <div class="simulation-result">
                <div><span>Pendapatan sebelum</span><strong>Rp {{ number_format($renovationBefore, 0, ',', '.') }}/bulan</strong><small>{{ $room?->name ?? 'Pilih kamar untuk menghitung.' }}</small></div>
                <div><span>Biaya total</span><strong>Rp {{ number_format($totalRenovationCost, 0, ',', '.') }}</strong><small>Biaya renovasi Rp {{ number_format($renovationCost, 0, ',', '.') }} + kehilangan sewa Rp {{ number_format($lostIncome, 0, ',', '.') }}.</small></div>
                <div><span>Pendapatan sesudah</span><strong>Rp {{ number_format($renovationAfter, 0, ',', '.') }}/bulan</strong><small>Perubahan bulanan: Rp {{ number_format($renovationAfter - $renovationBefore, 0, ',', '.') }}.</small></div>
            </div>
            <p class="simulation-disclaimer">Perkiraan balik modal: <b>{{ $payback === null ? 'Tidak dihitung' : $payback.' bulan' }}</b>. Hanya dihitung bila tarif baru lebih tinggi dari tarif lama.</p>
            <div class="simulation-compare" aria-label="Perbandingan pendapatan bulanan"><div><span>Sebelum</span><i style="--compare-width: {{ $renovationBefore ? 100 : 0 }}%"></i><b>Rp {{ number_format($renovationBefore, 0, ',', '.') }}</b></div><div><span>Sesudah</span><i style="--compare-width: {{ $renovationBefore ? min(100, (int) round($renovationAfter / max($renovationBefore, $renovationAfter, 1) * 100)) : ($renovationAfter ? 100 : 0) }}%"></i><b>Rp {{ number_format($renovationAfter, 0, ',', '.') }}</b></div></div>
            @else<div class="simulation-prompt">Pilih kamar dan isi parameter renovasi untuk menghitung dampaknya.</div>@endif
        @endif
        <p class="simulation-disclaimer">Hasil mengikuti asumsi yang dimasukkan dan bukan prediksi perilaku penghuni. Angka tidak mengubah data kamar atau pembayaran.</p>
    </section>
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('.simulation-form').forEach((form) => {
            const button = form.querySelector('[data-simulation-submit]');
            const fields = [...form.querySelectorAll('[required], .select-native')];
            const update = () => { button.disabled = fields.some((field) => !field.value || (field.required && !field.checkValidity())); };
            fields.forEach((field) => field.addEventListener('input', update));
            fields.forEach((field) => field.addEventListener('change', update));
            update();
        });
    </script>
@endsection

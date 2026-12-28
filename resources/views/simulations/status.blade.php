@extends('layouts.app', ['title' => 'Data dan asumsi simulasi'])

@section('content')
    <div class="page-heading">
        <div>
            <h1>Data dan asumsi simulasi</h1>
            <p>Periksa data dasar dan biaya yang dipakai untuk menghitung dampak kenaikan tarif.</p>
        </div>
        <a class="button outline" href="{{ route('simulations.index') }}">Kembali ke simulasi</a>
    </div>

    @if(session('status'))
        <div class="flash success" role="status" aria-live="polite">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="flash error" role="alert" aria-live="assertive">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg>
            <div>
                <strong>Periksa kembali isian biaya:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="panel simulation-panel" aria-labelledby="readiness-groups-title">
        @php
            $confidenceBadge = match ($readiness['confidence']) {
                'Tinggi' => 'occupied',
                'Sedang' => 'warning',
                default => 'overdue',
            };
        @endphp
        <div class="panel-heading">
            <div>
                <div class="readiness-title-row">
                    <h2 id="readiness-groups-title">Data yang dipakai</h2>
                    <span class="status {{ $confidenceBadge }}"><i></i>Keandalan perkiraan: {{ $readiness['confidence'] }}</span>
                </div>
                <p>{{ $readiness['months'] }} bulan baseline · {{ $readiness['contract_count'] }} kontrak dalam perhitungan. Jumlah ini mencakup riwayat kontrak, bukan jumlah penghuni aktif. Respons penghuni tetap berupa asumsi.</p>
            </div>
        </div>

        <div class="table-scroll">
            <table class="sim-readiness-table">
                <thead>
                    <tr>
                        <th scope="col">Jenis data</th>
                        <th scope="col">Status</th>
                        <th scope="col">Cakupan</th>
                        <th scope="col">Sumber</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($readiness['groups'] as $group)
                        @php($groupBadge = match($group['status']) { 'Siap' => 'occupied', 'Sebagian' => 'warning', 'Asumsi' => 'info', default => 'overdue' })
                        <tr>
                            <td data-label="Kelompok data"><b>{{ $group['label'] }}</b></td>
                            <td data-label="Status">
                                <span class="status {{ $groupBadge }}">
                                    <i></i>{{ $group['status'] }}
                                </span>
                            </td>
                            <td data-label="Cakupan">{{ $group['detail'] }}</td>
                            <td data-label="Sumber"><span class="room-chip">{{ $group['source'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($readiness['gaps'])
            <div class="flash error readiness-gaps-box" role="region" aria-label="Data yang perlu dilengkapi">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg>
                <div class="readiness-gaps-content">
                    <strong>Data yang perlu dilengkapi</strong>
                    <ul>
                        @foreach($readiness['gaps'] as $gap)
                            <li>{{ $gap }}</li>
                        @endforeach
                    </ul>
                    <div class="readiness-gap-links">
                        <a class="text-link" href="{{ route('rooms.index') }}">Lengkapi data kamar</a>
                        <a class="text-link" href="{{ route('tenants.index') }}">Perbarui data penghuni</a>
                    </div>
                </div>
            </div>
        @endif
    </section>

    <section class="panel simulation-panel" aria-labelledby="cost-profile-title">
        <div class="panel-heading">
            <div>
                <h2 id="cost-profile-title">Rincian biaya bulanan</h2>
                <p>Profil biaya manual berlaku mulai tanggal yang dipilih. Sebelum itu, KosKita memakai asumsi biaya Excel jika tersedia. Perhitungan memakai jumlah kamar terisi di KosKita.</p>
            </div>
            @if(isset($readiness['synthetic']['costs']))
                <span class="assumption-label">Memakai biaya sintetis</span>
            @elseif($profile)
                <span class="assumption-label">{{ $data['cost_source'] }} · {{ \Carbon\Carbon::parse($profile->effective_at)->translatedFormat('d M Y') }}</span>
            @endif
        </div>

        <form method="POST" action="{{ route('simulations.cost-profile') }}" class="form-grid">
            @csrf
            <h3 class="span-two cost-section-heading">Biaya tetap per bulan</h3>
            @foreach(['gaji_penjaga' => 'Gaji penjaga', 'wifi' => 'Wi-Fi', 'sampah_keamanan' => 'Sampah dan keamanan', 'listrik_umum' => 'Listrik area umum', 'cadangan_perawatan' => 'Cadangan PBB dan perawatan'] as $key => $label)
                <label>
                    {{ $label }}
                    <div class="input-prefix">
                        <span>Rp</span>
                        <input type="number" inputmode="numeric" name="{{ $key }}" min="0" step="1" value="{{ old($key, (int) ($profile ? (json_decode($profile->fixed_costs, true)[$key] ?? 0) : 0)) }}" required>
                    </div>
                </label>
            @endforeach

            <h3 class="span-two cost-section-heading">Biaya variabel per kamar terisi</h3>
            @foreach(['listrik_ac' => 'Listrik kamar AC', 'listrik_nonac' => 'Listrik kamar Non-AC', 'air' => 'Air', 'laundry' => 'Laundry sprei', 'kebersihan' => 'Kebersihan'] as $key => $label)
                <label>
                    {{ $label }}
                    <div class="input-prefix">
                        <span>Rp</span>
                        <input type="number" inputmode="numeric" name="{{ $key }}" min="0" step="1" value="{{ old($key, (int) ($profile ? (json_decode($profile->variable_costs, true)[$key] ?? 0) : 0)) }}" required>
                    </div>
                </label>
            @endforeach

            <label>
                Tanggal berlaku
                <input type="date" name="effective_at" value="{{ old('effective_at', now('Asia/Jakarta')->toDateString()) }}" required>
            </label>
            <div class="span-two form-actions">
                <button class="button primary" type="submit" data-loading-label="Menyimpan...">Simpan rincian biaya</button>
            </div>
        </form>
    </section>
@endsection

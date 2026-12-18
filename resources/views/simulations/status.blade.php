@extends('layouts.app', ['title' => 'Kesiapan data simulasi'])

@section('content')
    <div class="page-heading"><div><h1>Kesiapan data simulasi</h1><p>Baseline mengambil data kamar dan penghuni yang tercatat di KosKita.</p></div><a class="button outline" href="{{ route('simulations.index') }}">Kembali ke simulasi</a></div>
    @if(session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="notice danger" role="alert"><strong>Periksa kembali isian biaya.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="panel simulation-panel">
        <div class="panel-heading"><div><h2>Status per kelompok data</h2><p>Keyakinan saat ini: <strong>{{ $readiness['confidence'] }}</strong> · {{ $readiness['months'] }} bulan riwayat · {{ $readiness['decided_contracts'] }} keputusan kontrak</p></div></div>
        <div class="table-scroll"><table><thead><tr><th>Data</th><th>Status</th><th>Cakupan</th><th>Sumber</th></tr></thead><tbody>
            @foreach($readiness['groups'] as $group)<tr><td>{{ $group['label'] }}</td><td><span class="status {{ $group['status']==='Siap'?'occupied':($group['status']==='Belum'?'overdue':'warning') }}"><i></i>{{ $group['status'] }}</span></td><td>{{ $group['detail'] }}</td><td>{{ $group['source'] }}</td></tr>@endforeach
        </tbody></table></div>
        @if($readiness['gaps'])<div class="notice danger"><strong>Data yang perlu dilengkapi</strong><ul>@foreach($readiness['gaps'] as $gap)<li>{{ $gap }}</li>@endforeach</ul><p><a href="{{ route('rooms.index') }}">Lengkapi data kamar</a> · <a href="{{ route('tenants.index') }}">Perbarui data penghuni</a></p></div>@endif
    </section>

    <section class="panel simulation-panel">
        <div class="panel-heading"><div><h2>Profil biaya bulanan</h2><p>Profil ini menjadi asumsi biaya tetap dan biaya per kamar terisi. Menyimpan perubahan membuat versi baru; simulasi lama tetap tertaut pada hasil yang disimpannya.</p></div>@if($profile)<span class="assumption-label">Versi {{ $profile->version }} · {{ \Carbon\Carbon::parse($profile->effective_at)->translatedFormat('d M Y') }}</span>@endif</div>
        <form method="POST" action="{{ route('simulations.cost-profile') }}" class="form-grid">
            @csrf
            <h3 class="span-two">Biaya tetap per bulan</h3>
            @foreach(['gaji_penjaga'=>'Gaji penjaga','wifi'=>'Wi-Fi','sampah_keamanan'=>'Sampah dan keamanan','listrik_umum'=>'Listrik area umum','cadangan_perawatan'=>'Cadangan PBB dan perawatan'] as $key=>$label)
                <label>{{ $label }}<div class="input-prefix"><span>Rp</span><input type="number" name="{{ $key }}" min="0" step="1" value="{{ old($key, (int)($profile ? (json_decode($profile->fixed_costs,true)[$key] ?? 0) : 0)) }}" required></div></label>
            @endforeach
            <h3 class="span-two">Biaya variabel per kamar terisi</h3>
            @foreach(['listrik_ac'=>'Listrik kamar AC','listrik_nonac'=>'Listrik kamar Non-AC','air'=>'Air','laundry'=>'Laundry sprei','kebersihan'=>'Kebersihan'] as $key=>$label)
                <label>{{ $label }}<div class="input-prefix"><span>Rp</span><input type="number" name="{{ $key }}" min="0" step="1" value="{{ old($key, (int)($profile ? (json_decode($profile->variable_costs,true)[$key] ?? 0) : 0)) }}" required></div></label>
            @endforeach
            <label>Tanggal berlaku<input type="date" name="effective_at" value="{{ old('effective_at', now('Asia/Jakarta')->toDateString()) }}" required></label>
            <div class="span-two form-actions"><button class="button primary" type="submit">Simpan versi profil biaya</button></div>
        </form>
    </section>
@endsection

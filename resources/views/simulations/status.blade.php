@extends('layouts.app', ['title' => 'Status data simulasi'])

@section('content')
    <div class="page-heading"><div><h1>Status data simulasi</h1><p>Riwayat impor disimpan terpisah dari data operasional kos.</p></div><a class="button outline" href="{{ route('simulations.index') }}">Kembali ke simulasi</a></div>
    <section class="panel simulation-panel">
        @if($datasets->isNotEmpty())<form method="GET" action="{{ route('simulations.status') }}" class="baseline-period"><label for="dataset_id">Pilih dataset</label><select id="dataset_id" name="dataset_id" onchange="this.form.submit()">@foreach($datasets as $option)<option value="{{ $option->id }}" @selected($dataset?->id===$option->id)>{{ ucfirst($option->source) }} · {{ $option->filename }}</option>@endforeach</select></form>@endif
        @if(!$dataset)
            <h2>Belum ada dataset</h2><p>Jalankan <code>php artisan simulasi:import /path/dataset.xlsx</code>.</p>
        @else
            <div class="simulation-result"><div><span>Sumber</span><strong>{{ ucfirst($dataset->source) }}</strong><small>{{ $dataset->filename }}</small></div><div><span>Diimpor</span><strong>{{ \Carbon\Carbon::parse($dataset->imported_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</strong></div><div><span>Total baris</span><strong>{{ $dataset->row_count }}</strong></div><div><span>Checksum</span><strong>{{ substr($dataset->sha256,0,12) }}…</strong></div></div>
            <h2>Baris per sheet</h2><div class="table-scroll"><table><thead><tr><th>Sheet</th><th>Jumlah baris</th></tr></thead><tbody>@foreach($counts as $count)<tr><td>{{ $count->sheet }}</td><td>{{ $count->total }}</td></tr>@endforeach</tbody></table></div>
            <h2>Rentang historis</h2><div class="table-scroll"><table><thead><tr><th>Sheet biaya</th><th>Dari</th><th>Sampai</th></tr></thead><tbody>@foreach($monthRange as $sheet=>$range)@if($range)<tr><td>{{ $sheet }}</td><td>{{ \Carbon\Carbon::createFromFormat('!Y-m',$range['start'])->translatedFormat('M Y') }}</td><td>{{ \Carbon\Carbon::createFromFormat('!Y-m',$range['end'])->translatedFormat('M Y') }}</td></tr>@endif @endforeach</tbody></table></div>
            @if($dataset->warnings)<h2>Peringatan kualitas</h2><ul>@foreach(json_decode($dataset->warnings,true) as $warning)<li>{{ $warning }}</li>@endforeach</ul>@endif
        @endif
    </section>
@endsection

@extends('layouts.app', ['title' => 'Simulasi'])

@section('content')
    <div class="page-heading">
        <div><h1>Simulasi keputusan</h1><p>Uji dampak perubahan sebelum diterapkan pada data kos.</p></div>
        <a class="button outline" href="{{ route('simulations.status',['dataset_id'=>$dataset?->id]) }}">Status data simulasi</a>
    </div>
    <nav class="simulation-tabs" aria-label="Pilih skenario">
        @foreach(['stress'=>'Stress test','increase'=>'Kenaikan harga','renovation'=>'Renovasi'] as $key=>$label)
            <a href="{{ route('simulations.index',['scenario'=>$key,'period'=>$period,'dataset_id'=>$dataset?->id]) }}" @class(['active'=>$scenario===$key]) @if($scenario===$key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if(session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="notice danger" role="alert"><strong>Periksa kembali input:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(!$dataset)
        <section class="panel"><h2>Belum ada dataset simulasi</h2><p>Impor workbook terlebih dahulu melalui terminal. Impor ini tidak mengubah kamar, penghuni, atau pembayaran operasional.</p><code>php artisan simulasi:import /path/ke/dataset.xlsx</code></section>
    @else
        <section class="simulation-baseline panel">
            <div class="panel-heading"><div><h2>Baseline {{ $period }} bulan</h2><p>{{ $dataset->source === 'riil' ? 'Dataset riil terpisah' : 'Dataset sintetis' }} · dihitung dari data historis</p></div>
                <form method="GET" action="{{ route('simulations.index') }}" class="baseline-period"><input type="hidden" name="scenario" value="{{ $scenario }}"><label for="dataset_id">Dataset</label><select id="dataset_id" name="dataset_id" onchange="this.form.submit()">@foreach($datasets as $option)<option value="{{ $option->id }}" @selected($dataset->id===$option->id)>{{ ucfirst($option->source) }} · {{ $option->filename }}</option>@endforeach</select><label for="period">Periode</label><select id="period" name="period" onchange="this.form.submit()">@foreach([3,6,12,24] as $months)<option value="{{ $months }}" @selected($period===$months)>{{ $months }} bulan</option>@endforeach</select></form>
            </div>
            <div class="simulation-result">
                <div><span>Okupansi rata-rata</span><strong>{{ number_format($baseline['occupancy']*100,1,',','.') }}%</strong><small>{{ number_format($baseline['average_occupied'],1,',','.') }} dari {{ $baseline['room_count'] }} kamar</small></div>
                <div><span>Laba operasional</span><strong>Rp {{ number_format($baseline['operating_profit'],0,',','.') }}</strong><small>Margin {{ number_format($baseline['margin']*100,1,',','.') }}%</small></div>
                <div><span>Renewal rate</span><strong>{{ $baseline['renewal_rate']===null?'—':number_format($baseline['renewal_rate']*100,1,',','.').'%' }}</strong><small>{{ $baseline['renewals'] }} dari {{ $baseline['due'] }} kontrak diputuskan</small></div>
                <div><span>Titik impas okupansi</span><strong>{{ $baseline['break_even_occupancy']===null?'—':number_format($baseline['break_even_occupancy']*100,1,',','.').'%' }}</strong><small>Tarif rata-rata Rp {{ number_format($baseline['average_rent'],0,',','.') }}</small></div>
            </div>
            <div class="baseline-detail"><p><strong>Durasi kontrak:</strong> @forelse($baseline['contract_duration_distribution'] as $duration=>$count){{ $duration }} bulan ({{ $count }})@if(!$loop->last) · @endif @empty belum ada data @endforelse</p><p><strong>Jeda kosong rata-rata:</strong> {{ $baseline['average_vacancy_gap_days']===null?'belum ada data':number_format($baseline['average_vacancy_gap_days'],1,',','.').' hari' }}</p><p><strong>Renewal per bulan jatuh tempo:</strong> @forelse($baseline['seasonal_renewal'] as $calendarMonth=>$rate){{ \Carbon\Carbon::createFromFormat('!m',$calendarMonth)->translatedFormat('M') }} {{ $rate===null?'—':number_format($rate*100,0,',','.').'%' }}@if(!$loop->last) · @endif @empty belum ada data @endforelse</p></div>
            @foreach($baseline['warnings'] as $warning)<p class="simulation-disclaimer">{{ $warning }}</p>@endforeach
        </section>

        <section class="panel simulation-panel">
            <div class="panel-heading"><div><h2>{{ ['stress'=>'Stress test','increase'=>'Kenaikan harga sewa','renovation'=>'Biaya renovasi'][$scenario] }}</h2><p>Nilai simulasi tidak mengubah data operasional.</p></div><span class="assumption-label">Asumsi dapat diubah</span></div>
            <form method="POST" action="{{ route('simulations.calculate') }}" class="form-grid simulation-form">
                @csrf<input type="hidden" name="scenario" value="{{ $scenario }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="dataset_id" value="{{ $dataset->id }}">
                @if($scenario==='stress')
                    <label>Okupansi turun (%)<small>Persentase dari baseline</small><input type="number" name="occupancy_drop" min="0" max="100" step="0.1" value="{{ old('occupancy_drop',0) }}"></label>
                    <label>Biaya tetap naik (%)<small>Perubahan bulanan</small><input type="number" name="fixed_increase" min="0" max="300" step="0.1" value="{{ old('fixed_increase',0) }}"></label>
                    <label>Biaya variabel naik (%)<small>Per kamar terisi</small><input type="number" name="variable_increase" min="0" max="300" step="0.1" value="{{ old('variable_increase',0) }}"></label>
                @elseif($scenario==='increase')
                    <label>Kenaikan tarif (%)<small>Batas simulasi 20%</small><input type="number" name="increase" min="0" max="20" step="0.1" value="{{ old('increase',5) }}"></label>
                    <label>Segmen kamar<small>Kamar di luar segmen tetap mengikuti baseline</small><select name="segment"><option value="semua">Semua kamar</option><option>AC</option><option>Non-AC</option></select></label>
                    <label>Respons penghuni<small>Estimasi dari parameter skenario</small><select name="response"><option value="rendah">Rendah</option><option value="basis" selected>Basis</option><option value="tinggi">Tinggi</option></select></label>
                @else
                    <label>Kamar yang direnovasi<small>Pilih kamar aktif dari dataset impor</small><select name="room_id" required><option value="">Pilih kamar</option>@foreach($records['Kamar']??[] as $roomRow)@php($simRoom=$roomRow['data'])@if(($simRoom['status']??'Aktif')==='Aktif')<option value="{{ $simRoom['id_kamar'] }}" @selected(old('room_id')===$simRoom['id_kamar'])>{{ $simRoom['id_kamar'] }} · Rp {{ number_format((int)$simRoom['tarif_normal_per_bulan'],0,',','.') }}/bulan</option>@endif @endforeach</select></label>
                    <label>Paket renovasi<small>Titik awal dari Param_Skenario; dapat disesuaikan</small><select name="package" data-renovation-package>@foreach(['kosmetik'=>'Kosmetik','sedang'=>'Sedang','berat'=>'Berat','tambah_ac'=>'Tambah AC','tambah_kamar_mandi'=>'Tambah kamar mandi dalam'] as $value=>$label)<option value="{{ $value }}" @selected(old('package','kosmetik')===$value)>{{ $label }}</option>@endforeach</select></label>
                    <label>Tingkat diskonto tahunan (%)<small>Untuk perhitungan NPV</small><input type="number" name="discount_rate" min="0" max="100" step="0.1" value="{{ old('discount_rate',8) }}"></label>
                    @foreach(['cost'=>['Biaya renovasi','Rp'],'vacancy'=>['Hari kamar kosong','hari'],'premium'=>['Premi tarif','%']] as $group=>$meta)
                        @foreach(['min'=>'minimum','mode'=>'modus','max'=>'maksimum'] as $suffix=>$label)
                            @php($defaults=$group==='cost'?$renovationDefaults['cost']:($group==='vacancy'?$renovationDefaults['empty_days']:$renovationDefaults['premium']))
                            @php($position=['min'=>0,'mode'=>1,'max'=>2][$suffix])
                            @php($fieldGroup=$group==='vacancy'?'vacancy':$group)
                            <label>{{ $meta[0] }} · {{ $label }} <small>{{ $meta[1] }} · dari Param_Skenario</small><input type="number" name="{{ $fieldGroup }}_{{ $suffix }}" min="0" @if($group==='premium')max="100"@endif step="{{ $group==='premium'?'0.1':'1' }}" data-range="{{ $group }}" data-index="{{ $position }}" value="{{ old($fieldGroup.'_'.$suffix,$group==='premium'?$defaults[$position]*100:$defaults[$position]) }}" required></label>
                        @endforeach
                    @endforeach
                @endif
                <input type="hidden" name="seed" value="{{ config('simulasi.default_seed') }}">
                <div class="span-two form-actions"><button class="button primary" type="submit">Hitung skenario</button><a class="button outline" href="{{ route('simulations.index',['scenario'=>$scenario,'period'=>$period,'dataset_id'=>$dataset->id]) }}">Reset ke baseline</a></div>
            </form>
        </section>

        @isset($result)
            <section class="panel simulation-panel" aria-live="polite">
                <div class="panel-heading"><div><h2>Hasil simulasi</h2><p>Perkiraan berdasarkan baseline {{ $period }} bulan terakhir.</p></div></div>
                @if($scenario==='stress')
                    <div class="simulation-result"><div><span>Laba operasional</span><strong>Rp {{ number_format($result['profit'],0,',','.') }}</strong></div><div><span>Selisih dari baseline</span><strong>Rp {{ number_format($result['delta'],0,',','.') }}</strong></div><div><span>Margin</span><strong>{{ number_format($result['margin']*100,1,',','.') }}%</strong></div><div><span>Kamar minimum titik impas</span><strong>{{ $result['minimum_rooms_to_break_even']??'—' }}</strong></div></div>
                    <h3>Sensitivitas okupansi dan biaya</h3><div class="table-scroll"><table><thead><tr><th>Okupansi turun</th><th>Biaya naik</th><th>Laba perkiraan</th></tr></thead><tbody>@foreach($result['sensitivity'] as $line)<tr><td>{{ number_format($line['occupancy_drop']*100,0) }}%</td><td>{{ number_format($line['cost_increase']*100,0) }}%</td><td>Rp {{ number_format($line['profit'],0,',','.') }}</td></tr>@endforeach</tbody></table></div>
                @elseif($scenario==='increase')
                    <div class="simulation-result"><div><span>Laba bulan ke-12</span><strong>Rp {{ number_format($result['projection'][11]['profit']??0,0,',','.') }}</strong></div><div><span>Kenaikan maksimum yang tetap menguntungkan</span><strong>{{ $result['maximum_profitable_increase']===null?'—':number_format($result['maximum_profitable_increase']*100,1,',','.').'%' }}</strong></div><div><span>Rentang P10</span><strong>Rp {{ number_format($result['range']['p10'],0,',','.') }}</strong></div><div><span>Median P50</span><strong>Rp {{ number_format($result['range']['p50'],0,',','.') }}</strong></div><div><span>Rentang P90</span><strong>Rp {{ number_format($result['range']['p90'],0,',','.') }}</strong></div></div>
                    <p class="simulation-disclaimer">{{ $result['competitor']['warning']??'Harga pembanding tersedia.' }} Tarif rencana: Rp {{ number_format($result['proposed_average_rent'],0,',','.') }}; median kompetitor: {{ $result['competitor']['median']===null?'—':'Rp '.number_format($result['competitor']['median'],0,',','.') }}; Q1–Q3: {{ $result['competitor']['q1']===null?'—':'Rp '.number_format($result['competitor']['q1'],0,',','.') }}–{{ $result['competitor']['q3']===null?'—':'Rp '.number_format($result['competitor']['q3'],0,',','.') }}. {{ $result['assumptions']['jumlah_iterasi'] }} iterasi Monte Carlo, seed {{ $result['assumptions']['seed'] }}.</p>
                    @php($chartMax=max(1,...array_column($result['projection'],'revenue'),...array_column($result['baseline_projection'],'revenue')))
                    <figure class="simulation-chart"><svg viewBox="0 0 600 150" role="img" aria-label="Grafik pendapatan bulanan sebelum dan setelah kenaikan tarif"><line x1="0" y1="130" x2="600" y2="130"/><polyline class="baseline-line" points="{{ collect($result['baseline_projection'])->values()->map(fn($v,$i)=>round($i*600/max(1,count($result['baseline_projection'])-1)).','.round(130-$v['revenue']/$chartMax*120))->implode(' ') }}"/><polyline class="scenario-line" points="{{ collect($result['projection'])->values()->map(fn($v,$i)=>round($i*600/max(1,count($result['projection'])-1)).','.round(130-$v['revenue']/$chartMax*120))->implode(' ') }}"/></svg><figcaption><span><i class="baseline-key"></i>Tanpa kenaikan</span><span><i class="scenario-key"></i>Dengan kenaikan</span></figcaption></figure>
                    <div class="table-scroll"><table><thead><tr><th>Bulan proyeksi</th><th>Okupansi</th><th>Pendapatan tanpa kenaikan</th><th>Pendapatan dengan kenaikan</th><th>Laba tanpa kenaikan</th><th>Laba dengan kenaikan</th></tr></thead><tbody>@foreach($result['projection'] as $i=>$line)@php($before=$result['baseline_projection'][$i])<tr><td>{{ $line['month'] }}</td><td>{{ number_format($line['occupancy']*100,1,',','.') }}%</td><td>Rp {{ number_format($before['revenue'],0,',','.') }}</td><td>Rp {{ number_format($line['revenue'],0,',','.') }}</td><td>Rp {{ number_format($before['profit'],0,',','.') }}</td><td>Rp {{ number_format($line['profit'],0,',','.') }}</td></tr>@endforeach</tbody></table></div>
                @else
                    <div class="simulation-result"><div><span>Biaya renovasi</span><strong>Rp {{ number_format($result['cost'],0,',','.') }}</strong></div><div><span>Pendapatan hilang</span><strong>Rp {{ number_format($result['lost_income'],0,',','.') }}</strong></div><div><span>Tambahan per bulan</span><strong>Rp {{ number_format($result['monthly_gain'],0,',','.') }}</strong></div><div><span>Balik modal</span><strong>{{ $result['payback_months']===null?'—':number_format($result['payback_months'],1,',','.').' bulan' }}</strong></div></div>
                    <p class="simulation-disclaimer">NPV 36 bulan: Rp {{ number_format($result['npv_36'],0,',','.') }} · ROI 12/24/36 bulan: {{ number_format(($result['roi'][12]??0)*100,1,',','.') }}% / {{ number_format(($result['roi'][24]??0)*100,1,',','.') }}% / {{ number_format(($result['roi'][36]??0)*100,1,',','.') }}% · P10/P50/P90 hasil 12 bulan: Rp {{ number_format($result['range']['p10'],0,',','.') }} / Rp {{ number_format($result['range']['p50'],0,',','.') }} / Rp {{ number_format($result['range']['p90'],0,',','.') }}.</p>
                    @if($result['payback_months']!==null && $result['payback_months']>config('simulasi.renovation_payback_warning_months'))<p class="notice danger">Balik modal diperkirakan lebih dari {{ config('simulasi.renovation_payback_warning_months') }} bulan. Tinjau kembali biaya renovasi dan premi tarif.</p>@endif
                @endif
                <details class="simulation-assumptions"><summary>Asumsi dan peringatan</summary><pre>{{ json_encode($result['assumptions']??[],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre><p>Perkiraan bergantung pada histori dan asumsi yang dipilih; hasil bukan jaminan pendapatan.</p></details>
                <form method="POST" action="{{ route('simulations.save') }}" class="form-grid simulation-save">@csrf<input type="hidden" name="scenario" value="{{ $scenario }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="dataset_id" value="{{ $dataset->id }}">@foreach($parameters as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach<label>Nama skenario<input name="name" maxlength="120" placeholder="Contoh: Tarif naik 5%" required></label><div class="form-actions"><button class="button primary">Simpan skenario</button></div></form>
            </section>
        @endisset
    @endif

    @if($saved->isNotEmpty())
        <section class="panel simulation-panel"><div class="panel-heading"><div><h2>Skenario tersimpan</h2><p>Pilih hingga tiga skenario untuk dibandingkan.</p></div></div>
            <form method="GET" action="{{ route('simulations.index') }}"><input type="hidden" name="scenario" value="{{ $scenario }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="dataset_id" value="{{ $dataset?->id }}"><div class="saved-scenarios">@foreach($saved as $item)<label><input type="checkbox" name="compare[]" value="{{ $item->id }}" @checked($compare->contains('id',$item->id))>{{ $item->name }} · {{ ucfirst($item->type) }} · {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y') }} <a href="{{ route('simulations.export',$item->id) }}">CSV</a><a href="{{ route('simulations.export.format',[$item->id,'xlsx']) }}">XLSX</a></label>@endforeach</div><button class="button outline" type="submit">Bandingkan pilihan</button></form>
            @if($compare->isNotEmpty())<div class="table-scroll"><table><thead><tr><th>Skenario</th><th>Jenis</th><th>Asumsi utama</th><th>Hasil</th></tr></thead><tbody>@foreach($compare as $item)<tr><td>{{ $item->name }}</td><td>{{ $item->type }}</td><td>{{ json_encode(json_decode($item->parameters,true),JSON_UNESCAPED_UNICODE) }}</td><td>{{ json_encode(json_decode($item->results,true),JSON_UNESCAPED_UNICODE) }}</td></tr>@endforeach</tbody></table></div>@endif
        </section>
    @endif
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('[data-renovation-package]').forEach((select) => {
            const form = select.closest('form');
            const defaults = @json($renovationOptions);
            select.addEventListener('change', () => {
                const selected = defaults[select.value];
                if (!selected) return;
                form.querySelectorAll('[data-range]').forEach((input) => {
                    const values = input.dataset.range === 'cost' ? selected.cost : (input.dataset.range === 'vacancy' ? selected.empty_days : selected.premium.map((value) => value * 100));
                    input.value = values[Number(input.dataset.index)];
                });
            });
        });
    </script>
@endsection

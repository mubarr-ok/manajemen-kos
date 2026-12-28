@extends('layouts.app', ['title' => 'Simulasi'])

@section('content')
    @php
        $scenarioLabels = ['stress' => 'Uji kondisi sulit', 'increase' => 'Kenaikan tarif', 'renovation' => 'Renovasi'];
        $confidenceBadge = match ($readiness['confidence']) {
            'Tinggi' => 'occupied',
            'Sedang' => 'warning',
            default => 'overdue',
        };
        $activeRooms = collect($records['Kamar'] ?? [])
            ->map(fn ($row) => $row['data'])
            ->filter(fn ($room) => ($room['status'] ?? 'Aktif') === 'Aktif')
            ->values();
        $selectedSegment = old('segment', $parameters['segment'] ?? 'semua');
        $selectedResponse = old('response', $parameters['response'] ?? 'basis');
        $selectedRoomId = old('room_id', $parameters['room_id'] ?? '');
        $selectedPackage = old('package', $parameters['package'] ?? 'kosmetik');
        $segmentLabels = ['semua' => 'Semua kamar'];
        foreach (['AC', 'Non-AC'] as $roomType) {
            if ($activeRooms->contains(fn ($room) => ($room['tipe'] ?? '') === $roomType)) $segmentLabels[$roomType] = 'Kamar '.$roomType;
        }
        $responseLabels = ['rendah' => 'Dampak kecil', 'basis' => 'Dampak sedang', 'tinggi' => 'Dampak besar'];
        $packageLabels = [
            'kosmetik' => 'Kosmetik',
            'sedang' => 'Sedang',
            'berat' => 'Berat',
            'tambah_ac' => 'Tambah AC',
            'tambah_kamar_mandi' => 'Tambah kamar mandi dalam',
        ];
        $priceResponseRows = collect($records['Param_Skenario'] ?? [])
            ->map(fn ($row) => $row['data']['cells'] ?? [])
            ->filter(fn ($cells) => isset($cells[0]) && is_numeric($cells[0]))
            ->sortBy(fn ($cells) => (float) $cells[0])
            ->values();
    @endphp

    <div class="simulation-page">
    <div class="page-heading">
        <div>
            <h1>Simulasi kenaikan tarif sewa</h1>
            <p>Lihat dampak perubahan tarif pada pendapatan, biaya, dan keterisian kamar.</p>
        </div>
        <div class="page-heading-actions">
            <a class="button outline" href="{{ route('simulations.status') }}">Data dan asumsi simulasi</a>
            <a class="button primary" href="{{ route('dashboard') }}">Kembali ke dashboard</a>
        </div>
    </div>

    @if(count(config('simulasi.visible_scenarios', ['increase'])) > 1)
        <nav class="simulation-tabs" aria-label="Pilih skenario">
            @foreach(config('simulasi.visible_scenarios', ['increase']) as $key)
                <a href="{{ route('simulations.index', ['scenario' => $key, 'period' => $period]) }}" @class(['active' => $scenario === $key]) @if($scenario === $key) aria-current="page" @endif>{{ $scenarioLabels[$key] ?? ucfirst($key) }}</a>
            @endforeach
        </nav>
    @endif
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
                <strong>Periksa kembali input:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    @include('simulations.dashboard')

    <details class="simulation-support-details">
        <summary>Data, pengaturan lanjutan, dan rincian hitung</summary>

    <section class="panel simulation-panel simulation-readiness" aria-labelledby="readiness-title">
        <div class="panel-heading">
            <div class="readiness-heading-copy">
                <div class="readiness-title-row">
                    <h2 id="readiness-title">Data dan asumsi simulasi</h2>
                    <span class="status {{ $confidenceBadge }}"><i></i>Keandalan perkiraan: {{ $readiness['confidence'] }}</span>
                </div>
                <p>Perkiraan memakai data kamar, baseline, kontrak, dan biaya. Respons penghuni masih berupa asumsi.</p>
            </div>
            <a class="button outline small" href="{{ route('simulations.status') }}">Atur data dan biaya</a>
        </div>
        @if($readiness['gaps'])
            <ul class="readiness-gap-list">
                @foreach($readiness['gaps'] as $gap)
                    <li>{{ $gap }}</li>
                @endforeach
            </ul>
        @else
            <p class="readiness-ready-note">Data minimum simulasi sudah tersedia.</p>
        @endif
    </section>

    <section class="panel simulation-panel competitor-import-panel" id="data-kompetitor" aria-labelledby="competitor-import-title">
        <div class="panel-heading">
            <div>
                <h2 id="competitor-import-title">Data kos pembanding</h2>
                @if($competitorSnapshot)
                    <p>{{ count($records['Kompetitor_3km'] ?? []) }} data kos dari {{ $competitorSnapshot->filename }} · diperbarui {{ \Carbon\Carbon::parse($competitorSnapshot->imported_at)->translatedFormat('d M Y') }}</p>
                @else
                    <p>Unggah daftar kos lain di sekitar Anda untuk membandingkan tarif sewa.</p>
                @endif
            </div>
            <a class="button outline small" href="{{ route('simulations.competitors.template') }}">Unduh template</a>
        </div>
        <form method="POST" action="{{ route('simulations.competitors.import') }}" enctype="multipart/form-data" class="import-upload-form">
            @csrf
            <label>File kos pembanding
                <input type="file" name="file" accept=".csv,.xlsx" required>
                <small>Kolom wajib: nama_kos, harga_bulanan, ada_ac. Bisa CSV atau Excel dengan sheet Kompetitor_3km, maksimal 5 MB.</small>
                @error('file')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <button class="button primary" type="submit" data-loading-label="Mengimpor...">Unggah data</button>
        </form>
    </section>

    <section class="panel simulation-panel simulation-baseline" aria-labelledby="baseline-title">
        <div class="panel-heading">
            <div>
                <h2 id="baseline-title">Ringkasan {{ $baseline['months'] }} bulan terakhir</h2>
                <p>Riwayat hunian dan tarif kontrak · {{ $costSource }}.</p>
            </div>
            <form method="GET" action="{{ route('simulations.index') }}" class="baseline-period" data-auto-submit-form>
                <input type="hidden" name="scenario" value="{{ $scenario }}">
                <span class="baseline-source-chip">{{ $readiness['synthetic'] ? 'Memakai asumsi sintetis' : 'Data operasional KosKita' }}</span>
                <label id="baseline-period-label" class="baseline-period-control">
                    <span>Periode</span>
                    <div class="select-menu" data-select-menu>
                        <select class="select-native" id="period" name="period" tabindex="-1" aria-hidden="true" data-auto-submit>
                            @foreach([3, 6, 12, 24] as $months)
                                <option value="{{ $months }}" @selected($period === $months)>{{ $months }} bulan</option>
                            @endforeach
                        </select>
                        <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="baseline-period-options" aria-labelledby="baseline-period-label baseline-period-value">
                            <span id="baseline-period-value" data-select-value>{{ $period }} bulan</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="select-options" id="baseline-period-options" role="listbox" aria-label="Pilih lama riwayat data" popover="manual" hidden>
                            @foreach([3, 6, 12, 24] as $months)
                                <button class="select-option" type="button" role="option" data-value="{{ $months }}" aria-selected="{{ $period === $months ? 'true' : 'false' }}">
                                    <span class="option-copy"><span>{{ $months }} bulan</span></span>
                                    <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </label>
            </form>
        </div>

        <div class="simulation-result cols-4">
            <div>
                <span>Rata-rata kamar terisi</span>
                <strong>{{ number_format($baseline['occupancy'] * 100, 1, ',', '.') }}%</strong>
                <small>{{ number_format($baseline['average_occupied'], 1, ',', '.') }} dari {{ $baseline['room_count'] }} kamar</small>
            </div>
            <div>
                <span>Laba operasional</span>
                @if($profile)
                <strong class="{{ $baseline['operating_profit'] < 0 ? 'result-negative' : '' }}">Rp {{ number_format($baseline['operating_profit'], 0, ',', '.') }}</strong>
                <small>Margin {{ number_format($baseline['margin'] * 100, 1, ',', '.') }}%</small>
                @else
                    <strong>Belum tersedia</strong>
                @endif
            </div>
            <div>
                <span>Perpanjangan kontrak</span>
                <strong>{{ $baseline['renewal_rate'] === null ? '—' : number_format($baseline['renewal_rate'] * 100, 1, ',', '.') . '%' }}</strong>
                        <small>{{ $baseline['renewals'] }} dari {{ $baseline['due'] }} kontrak diperpanjang</small>
            </div>
            <div>
                <span>Kamar terisi agar tidak rugi</span>
                <strong>{{ !$profile || $baseline['break_even_occupancy'] === null ? '—' : number_format($baseline['break_even_occupancy'] * 100, 1, ',', '.') . '%' }}</strong>
                <small>Tarif rata-rata Rp {{ number_format($baseline['average_rent'], 0, ',', '.') }}</small>
            </div>
        </div>

        <div class="baseline-detail">
            <div>
                <span>Durasi kontrak</span>
                <strong>
                    @forelse($baseline['contract_duration_distribution'] as $duration => $count)
                        {{ $duration }} bln ({{ $count }})@if(!$loop->last) · @endif
                    @empty
                        Belum ada data
                    @endforelse
                </strong>
            </div>
            <div>
                <span>Jeda kosong rata-rata</span>
                <strong>{{ $baseline['average_vacancy_gap_days'] === null ? 'Belum ada data' : number_format($baseline['average_vacancy_gap_days'], 1, ',', '.') . ' hari' }}</strong>
            </div>
            <div>
                <span>Kontrak diperpanjang menurut bulan jatuh tempo</span>
                <strong>
                    @forelse($baseline['seasonal_renewal'] as $calendarMonth => $rate)
                        {{ \Carbon\Carbon::createFromFormat('!m', $calendarMonth)->translatedFormat('M') }} {{ $rate === null ? '—' : number_format($rate * 100, 0, ',', '.') . '%' }}@if(!$loop->last) · @endif
                    @empty
                        Belum ada data
                    @endforelse
                </strong>
            </div>
        </div>

        @foreach($baseline['warnings'] as $warning)
            <p class="simulation-disclaimer">{{ $warning }}</p>
        @endforeach
    </section>

    <section class="panel simulation-panel" aria-labelledby="scenario-form-title">
        <div class="panel-heading">
            <div>
                <h2 id="scenario-form-title">Atur kenaikan tarif</h2>
                <p>Simulasi hanya membaca riwayat dan tidak mengubah data kamar, penghuni, atau pembayaran.</p>
            </div>
            <span class="assumption-label">Asumsi dapat diubah</span>
        </div>

        <form method="POST" action="{{ route('simulations.calculate') }}" class="form-grid simulation-form {{ $scenario === 'renovation' ? 'is-renovation' : 'cols-3' }}" data-simulation-form>
            @csrf
            <input type="hidden" name="scenario" value="{{ $scenario }}">
            <input type="hidden" name="period" value="{{ $period }}">
            <input type="hidden" name="increase_type" value="{{ $parameters['increase_type'] ?? 'percent' }}">
            <input type="hidden" name="seed" value="{{ old('seed', $parameters['seed'] ?? config('simulasi.default_seed')) }}">

            @if($scenario === 'stress')
                <label>
                    Kamar terisi berkurang (%)
                    <small>Perkiraan penurunan jumlah kamar terisi (0–100%)</small>
                    <input type="number" inputmode="decimal" name="occupancy_drop" min="0" max="100" step="0.1" value="{{ old('occupancy_drop', $parameters['occupancy_drop'] ?? 0) }}">
                </label>
                <label>
                    Biaya tetap naik (%)
                    <small>Kenaikan biaya tetap bulanan (0–300%)</small>
                    <input type="number" inputmode="decimal" name="fixed_increase" min="0" max="300" step="0.1" value="{{ old('fixed_increase', $parameters['fixed_increase'] ?? 0) }}">
                </label>
                <label>
                    Biaya variabel naik (%)
                    <small>Kenaikan biaya per kamar terisi (0–300%)</small>
                    <input type="number" inputmode="decimal" name="variable_increase" min="0" max="300" step="0.1" value="{{ old('variable_increase', $parameters['variable_increase'] ?? 0) }}">
                </label>
            @elseif($scenario === 'increase')
                <label>
                    Kenaikan tarif {{ ($parameters['increase_type'] ?? 'percent') === 'nominal' ? '(Rp per kamar)' : '(%)' }}
                    <small>Batas simulasi 20% dari tarif rata-rata</small>
                    <input type="number" inputmode="decimal" name="increase" min="0" max="{{ ($parameters['increase_type'] ?? 'percent') === 'nominal' ? round(($baseline['average_rent'] ?? 0) * .2) : 20 }}" step="{{ ($parameters['increase_type'] ?? 'percent') === 'nominal' ? '1000' : '0.1' }}" value="{{ old('increase', $parameters['increase'] ?? 10) }}">
                </label>
                <label>
                    Bulan mulai berlaku
                    <small>Tidak bisa memilih bulan yang sudah lewat</small>
                    <input type="month" name="effective_month" min="{{ now('Asia/Jakarta')->format('Y-m') }}" value="{{ old('effective_month', $parameters['effective_month'] ?? now('Asia/Jakarta')->format('Y-m')) }}" required>
                </label>
                <label id="sim-mode-label">
                    Cara menerapkan tarif baru
                    <small>Penghuni lama dapat menunggu sampai kontrak berakhir</small>
                    <select name="application_mode" required>
                        <option value="renewal" @selected(old('application_mode', $parameters['application_mode'] ?? 'renewal') === 'renewal')>Saat kontrak diperpanjang</option>
                        <option value="direct" @selected(old('application_mode', $parameters['application_mode'] ?? 'renewal') === 'direct')>Langsung untuk semua penghuni</option>
                    </select>
                </label>
                <label>
                    Lama kamar kosong (bulan)
                    <small>Perkiraan waktu sebelum kamar yang ditinggalkan terisi lagi</small>
                    <input type="number" name="vacancy_months" min="0" max="24" step="0.5" value="{{ old('vacancy_months', $parameters['vacancy_months'] ?? 1) }}" required>
                </label>
                <label>
                    Lama proyeksi
                    <small>Jumlah bulan yang ditampilkan</small>
                    <select name="horizon" required>
                        @foreach([6, 12, 24] as $horizon)<option value="{{ $horizon }}" @selected((int) old('horizon', $parameters['horizon'] ?? 12) === $horizon)>{{ $horizon }} bulan</option>@endforeach
                    </select>
                </label>
                <label>
                    Pembulatan tarif
                    <small>Tarif baru dibulatkan ke pilihan terdekat</small>
                    <select name="rounding" required>
                        @foreach([0 => 'Tanpa pembulatan', 5000 => 'Rp 5.000 terdekat', 10000 => 'Rp 10.000 terdekat'] as $hStep => $hText)<option value="{{ $hStep }}" @selected((int) old('rounding', $parameters['rounding'] ?? 0) === $hStep)>{{ $hText }}</option>@endforeach
                    </select>
                </label>
                <label>
                    Hitung penurunan penghuni baru
                    <small>Asumsi penurunan dibatasi selama kamar kosong</small>
                    <select name="include_new_tenant_impact" required>
                        <option value="1" @selected(old('include_new_tenant_impact', $parameters['include_new_tenant_impact'] ?? '1') === '1')>Ya</option>
                        <option value="0" @selected(old('include_new_tenant_impact', $parameters['include_new_tenant_impact'] ?? '1') === '0')>Tidak</option>
                    </select>
                </label>
                <label id="sim-segment-label">
                    Jenis kamar
                    <small>Jenis kamar lain mengikuti kondisi saat ini</small>
                    <div class="select-menu" data-select-menu>
                        <select class="select-native" name="segment" tabindex="-1" aria-hidden="true">
                            @foreach($segmentLabels as $val => $text)
                                <option value="{{ $val }}" @selected($selectedSegment === $val)>{{ $text }}</option>
                            @endforeach
                        </select>
                        <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="sim-segment-options" aria-labelledby="sim-segment-label sim-segment-value">
                            <span id="sim-segment-value" data-select-value>{{ $segmentLabels[$selectedSegment] ?? 'Semua kamar' }}</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="select-options" id="sim-segment-options" role="listbox" aria-label="Pilih jenis kamar" popover="manual" hidden>
                            @foreach($segmentLabels as $val => $text)
                                <button class="select-option" type="button" role="option" data-value="{{ $val }}" aria-selected="{{ $selectedSegment === $val ? 'true' : 'false' }}">
                                    <span class="option-copy"><span>{{ $text }}</span></span>
                                    <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </label>
                <label id="sim-response-label">
                    Perkiraan reaksi penghuni
                    <small>Pilih perkiraan pengaruh kenaikan tarif terhadap perpanjangan kontrak dan penghuni baru.</small>
                    <div class="select-menu" data-select-menu>
                        <select class="select-native" name="response" tabindex="-1" aria-hidden="true">
                            @foreach($responseLabels as $val => $text)
                                <option value="{{ $val }}" @selected($selectedResponse === $val)>{{ $text }}</option>
                            @endforeach
                        </select>
                        <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="sim-response-options" aria-labelledby="sim-response-label sim-response-value">
                            <span id="sim-response-value" data-select-value>{{ $responseLabels[$selectedResponse] ?? 'Basis' }}</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="select-options" id="sim-response-options" role="listbox" aria-label="Pilih perkiraan reaksi penghuni" popover="manual" hidden>
                            @foreach($responseLabels as $val => $text)
                                <button class="select-option" type="button" role="option" data-value="{{ $val }}" aria-selected="{{ $selectedResponse === $val ? 'true' : 'false' }}">
                                    <span class="option-copy"><span>{{ $text }}</span></span>
                                    <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </label>
                @if($priceResponseRows->isNotEmpty())
                    <details class="span-two simulation-assumptions price-response-details" open>
                        <summary>Perkiraan pengaruh kenaikan tarif · {{ $parameterSnapshot->filename ?? 'asumsi sintetis bawaan' }}</summary>
                        <p class="simulation-disclaimer">Angka ini adalah perkiraan, bukan catatan perilaku penghuni kos Anda. Perubahan perpanjangan kontrak ditulis dalam poin persentase; perubahan penghuni baru menunjukkan persentase perubahan jumlah orang per bulan.</p>
                        <div class="table-scroll">
                            <table class="sim-compare-table">
                                <thead><tr><th scope="col">Kenaikan tarif</th><th scope="col">Kontrak diperpanjang · dampak kecil</th><th scope="col">Kontrak diperpanjang · dampak sedang</th><th scope="col">Kontrak diperpanjang · dampak besar</th><th scope="col">Penghuni baru · dampak kecil</th><th scope="col">Penghuni baru · dampak sedang</th><th scope="col">Penghuni baru · dampak besar</th></tr></thead>
                                <tbody>
                                    @foreach($priceResponseRows as $cells)
                                        <tr>
                                            <td data-label="Kenaikan tarif">{{ number_format((float) $cells[0] * 100, 1, ',', '.') }}%</td>
                                            @foreach(range(1, 6) as $column)
                                                <td data-label="{{ $column <= 3 ? 'Perpanjangan' : 'Penghuni baru' }}">{{ number_format((float) ($cells[$column] ?? 0) * 100, 1, ',', '.') }}%</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @else
                    <p class="span-two simulation-disclaimer">Belum ada data perkiraan reaksi penghuni. Simulasi memakai perkiraan bawaan aplikasi.</p>
                @endif
            @else
                <div class="span-two form-grid cols-3 renovation-top-fields">
                    <label id="sim-room-label">
                        Kamar yang direnovasi
                        <small>Pilih kamar aktif pada data aplikasi</small>
                        <div class="select-menu" data-select-menu>
                            <select class="select-native" name="room_id" tabindex="-1" aria-hidden="true">
                                <option value="">Pilih kamar</option>
                                @foreach($activeRooms as $simRoom)
                                    <option value="{{ $simRoom['id_kamar'] }}" @selected($selectedRoomId === $simRoom['id_kamar'])>{{ $simRoom['id_kamar'] }} · Rp {{ number_format((int) $simRoom['tarif_normal_per_bulan'], 0, ',', '.') }}/bulan</option>
                                @endforeach
                            </select>
                            <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="sim-room-options" aria-labelledby="sim-room-label sim-room-value" aria-required="true">
                                <span id="sim-room-value" data-select-value>Pilih kamar</span>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="select-options" id="sim-room-options" role="listbox" aria-label="Pilih kamar yang direnovasi" popover="manual" hidden>
                                <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ $selectedRoomId ? 'false' : 'true' }}">
                                    <span class="option-copy"><span>Pilih kamar</span></span>
                                    <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                </button>
                                @foreach($activeRooms as $simRoom)
                                    <button class="select-option" type="button" role="option" data-value="{{ $simRoom['id_kamar'] }}" aria-selected="{{ $selectedRoomId === $simRoom['id_kamar'] ? 'true' : 'false' }}">
                                        <span class="option-copy"><span>{{ $simRoom['id_kamar'] }}</span><small>· Rp {{ number_format((int) $simRoom['tarif_normal_per_bulan'], 0, ',', '.') }}/bulan</small></span>
                                        <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </label>
                    <label id="sim-package-label">
                        Paket renovasi
                        <small>Nilai awal dari data skenario; dapat disesuaikan</small>
                        <div class="select-menu" data-select-menu>
                            <select class="select-native" name="package" tabindex="-1" aria-hidden="true" data-renovation-package>
                                @foreach($packageLabels as $value => $label)
                                    <option value="{{ $value }}" @selected($selectedPackage === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="sim-package-options" aria-labelledby="sim-package-label sim-package-value">
                                <span id="sim-package-value" data-select-value>{{ $packageLabels[$selectedPackage] ?? 'Kosmetik' }}</span>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="select-options" id="sim-package-options" role="listbox" aria-label="Pilih paket renovasi" popover="manual" hidden>
                                @foreach($packageLabels as $value => $label)
                                    <button class="select-option" type="button" role="option" data-value="{{ $value }}" aria-selected="{{ $selectedPackage === $value ? 'true' : 'false' }}">
                                        <span class="option-copy"><span>{{ $label }}</span></span>
                                        <span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </label>
                    <label>
                        Perkiraan kenaikan nilai uang per tahun (%)
                        <small>Dipakai untuk menghitung nilai renovasi selama 36 bulan</small>
                        <input type="number" inputmode="decimal" name="discount_rate" min="0" max="100" step="0.1" value="{{ old('discount_rate', $parameters['discount_rate'] ?? 8) }}">
                    </label>
                </div>

                <div class="span-two renovation-ranges">
                    @foreach(['cost' => ['Biaya renovasi', 'Rp', 'biaya'], 'vacancy' => ['Hari kamar kosong', 'hari', 'lama kamar kosong'], 'premium' => ['Premi tarif', '%', 'premi tarif']] as $group => $meta)
                        @php
                            $defaults = $group === 'cost' ? $renovationDefaults['cost'] : ($group === 'vacancy' ? $renovationDefaults['empty_days'] : $renovationDefaults['premium']);
                            $fieldGroup = $group === 'vacancy' ? 'vacancy' : $group;
                        @endphp
                        <fieldset class="range-group" data-range-group="{{ $group }}">
                            <legend>
                                <span>{{ $meta[0] }}</span>
                                <small>{{ $meta[1] }} · minimum ≤ kemungkinan terbesar ≤ maksimum</small>
                            </legend>
                            <div class="range-group-grid">
                                @foreach(['min' => ['Minimum', 0], 'mode' => ['Modus (paling mungkin)', 1], 'max' => ['Maksimum', 2]] as $suffix => [$label, $position])
                                    @php
                                        $defaultVal = $group === 'premium' ? $defaults[$position] * 100 : $defaults[$position];
                                        $fieldVal = old($fieldGroup . '_' . $suffix, $parameters[$fieldGroup . '_' . $suffix] ?? $defaultVal);
                                    @endphp
                                    <label>
                                        {{ $label }}
                                        @if($group === 'cost')
                                            <div class="input-prefix">
                                                <span>Rp</span>
                                                <input type="number" inputmode="numeric" name="{{ $fieldGroup }}_{{ $suffix }}" min="0" step="1" data-range="{{ $group }}" data-index="{{ $position }}" value="{{ $fieldVal }}" required>
                                            </div>
                                        @else
                                            <input type="number" inputmode="{{ $group === 'premium' ? 'decimal' : 'numeric' }}" name="{{ $fieldGroup }}_{{ $suffix }}" min="0" @if($group === 'premium') max="100" @endif step="{{ $group === 'premium' ? '0.1' : '1' }}" data-range="{{ $group }}" data-index="{{ $position }}" value="{{ $fieldVal }}" required>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                            <p class="field-error range-group-error" data-range-error hidden>Urutan {{ $meta[2] }} harus minimum ≤ kemungkinan terbesar ≤ maksimum.</p>
                        </fieldset>
                    @endforeach
                </div>
            @endif

            <div class="span-two form-actions">
                <a class="button outline" href="{{ route('simulations.index', ['scenario' => $scenario, 'period' => $period]) }}">Kembalikan ke nilai awal</a>
                <button class="button primary" type="submit" data-loading-label="Menghitung...">Hitung dampak</button>
            </div>
        </form>
    </section>

    @if(isset($result))
        <section class="panel simulation-panel" aria-live="polite" aria-labelledby="simulation-result-title">
            <div class="panel-heading">
                <div>
                    <h2 id="simulation-result-title">Hasil simulasi · {{ $scenarioLabels[$scenario] ?? ucfirst($scenario) }}</h2>
                    <p>Perkiraan berdasarkan data {{ $period }} bulan terakhir.</p>
                </div>
                <span class="assumption-label">Keandalan perkiraan: {{ $result['confidence'] ?? $readiness['confidence'] }}</span>
            </div>

            @if($scenario === 'stress')
                <div class="simulation-result cols-4">
                    <div>
                        <span>Laba operasional</span>
                        <strong class="{{ $result['profit'] < 0 ? 'result-negative' : '' }}">Rp {{ number_format($result['profit'], 0, ',', '.') }}</strong>
                        <small>Pendapatan Rp {{ number_format($result['revenue'], 0, ',', '.') }}</small>
                    </div>
                    <div>
                        <span>Selisih dari kondisi saat ini</span>
                        <strong class="{{ $result['delta'] >= 0 ? 'result-positive' : 'result-negative' }}">{{ $result['delta'] >= 0 ? '+' : '−' }}Rp {{ number_format(abs($result['delta']), 0, ',', '.') }}</strong>
                        <small>Dibandingkan dengan data {{ $period }} bulan terakhir</small>
                    </div>
                    <div>
                        <span>Margin laba</span>
                        <strong>{{ number_format($result['margin'] * 100, 1, ',', '.') }}%</strong>
                        <small>Dari total pendapatan skenario</small>
                    </div>
                    <div>
                        <span>Jumlah kamar agar tidak rugi</span>
                        <strong>{{ $result['minimum_rooms_to_break_even'] ?? '—' }}</strong>
                        <small>Jumlah kamar terisi untuk menutup biaya</small>
                    </div>
                </div>

                <h3>Dampak perubahan jumlah kamar terisi dan biaya</h3>
                <div class="table-scroll">
                    <table class="sim-sensitivity-table">
                        <thead>
                            <tr>
                                <th scope="col">Kamar terisi berkurang</th>
                                <th scope="col">Biaya naik</th>
                                <th scope="col">Laba perkiraan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($result['sensitivity'] as $line)
                                <tr>
                                    <td data-label="Kamar terisi berkurang">{{ number_format($line['occupancy_drop'] * 100, 0) }}%</td>
                                    <td data-label="Biaya naik">{{ number_format($line['cost_increase'] * 100, 0) }}%</td>
                                    <td data-label="Laba perkiraan"><b class="amount {{ $line['profit'] < 0 ? 'result-negative' : '' }}">Rp {{ number_format($line['profit'], 0, ',', '.') }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            @elseif($scenario === 'increase')
                @php
                    $firstProjection = $result['projection'][0] ?? [];
                    $lastProjection = $result['projection'][array_key_last($result['projection'])] ?? [];
                    $profitDelta = (int) ($lastProjection['cumulative_delta'] ?? 0);
                    $revenueMax = max(1, ...array_column($result['projection'], 'revenue'), ...array_column($result['projection'], 'base_revenue'));
                    $profitMax = max(1, ...array_map(fn($point) => abs($point['cumulative_delta'] ?? 0), $result['projection']));
                    $occupiedMax = max(1, (float) ($firstProjection['base_occupied'] ?? 1));
                    $competitorPrices = collect($records['Kompetitor_3km'] ?? [])->map(fn($row) => (int) ($row['data']['harga_bulanan'] ?? 0))->filter(fn($price) => $price > 0)->sort()->values();
                @endphp

                <div class="simulation-result cols-4">
                    <div><span>Pendapatan saat ini · akhir proyeksi</span><strong>Rp {{ number_format((int) ($lastProjection['base_revenue'] ?? 0), 0, ',', '.') }}</strong><small>Tanpa perubahan tarif</small></div>
                    <div><span>Pendapatan dengan kenaikan</span><strong>Rp {{ number_format((int) ($lastProjection['revenue'] ?? 0), 0, ',', '.') }}</strong><small>Tarif rata-rata baru Rp {{ number_format((int) ($lastProjection['proposed_rate'] ?? 0), 0, ',', '.') }}</small></div>
                    @if($result['profit_available'] ?? false)
                        <div class="simulation-highlight"><span>Selisih laba kumulatif</span><strong>{{ $profitDelta >= 0 ? '+' : '−' }}Rp {{ number_format(abs($profitDelta), 0, ',', '.') }}</strong><small>Nilai harapan sepanjang {{ count($result['projection']) }} bulan</small></div>
                        <div><span>Batas aman kamar kosong tambahan</span><strong>{{ $result['safe_extra_vacancy'] === null ? '—' : number_format($result['safe_extra_vacancy'], 2, ',', '.') }}</strong><small>Bulan impas: {{ $result['payback_month'] ? 'bulan ke-'.$result['payback_month'] : 'belum tercapai' }}</small></div>
                    @else
                        <div><span>Selisih laba kumulatif</span><strong>Belum tersedia</strong><small>Isi rincian biaya agar laba bisa dihitung.</small><a class="text-link" href="{{ route('simulations.status') }}">Isi rincian biaya</a></div>
                        <div><span>Batas aman kamar kosong tambahan</span><strong>Belum tersedia</strong><small>Perhitungan memerlukan biaya per kamar.</small></div>
                    @endif
                </div>

                <section class="simulation-output-section" aria-labelledby="revenue-projection-title">
                    <h3 id="revenue-projection-title">Proyeksi pendapatan bulanan</h3>
                    <figure class="simulation-chart">
                        <div class="chart-header-meta"><strong>Pendapatan per bulan selama {{ count($result['projection']) }} bulan</strong><span>Sumbu vertikal dalam rupiah</span></div>
                        <svg viewBox="0 0 640 190" role="img" aria-label="Proyeksi pendapatan dasar dan dengan kenaikan tarif. Nilai dalam rupiah.">
                            <text x="4" y="26" class="chart-axis-label">Rp {{ number_format($revenueMax, 0, ',', '.') }}</text>
                            <text x="4" y="133" class="chart-axis-label">Rp 0</text>
                            <line x1="104" y1="20" x2="624" y2="20" class="chart-grid-line"/><line x1="104" y1="130" x2="624" y2="130" class="chart-grid-line"/>
                            <polyline class="baseline-line" points="{{ collect($result['projection'])->values()->map(fn($v, $i) => round(104 + $i * 520 / max(1, count($result['projection']) - 1)) . ',' . round(130 - $v['base_revenue'] / $revenueMax * 100))->implode(' ') }}"/>
                            <polyline class="scenario-line" points="{{ collect($result['projection'])->values()->map(fn($v, $i) => round(104 + $i * 520 / max(1, count($result['projection']) - 1)) . ',' . round(130 - $v['revenue'] / $revenueMax * 100))->implode(' ') }}"/>
                            @foreach($result['projection'] as $i => $line)<text x="{{ round(104 + $i * 520 / max(1, count($result['projection']) - 1)) }}" y="158" text-anchor="middle" class="chart-axis-label">{{ \Carbon\Carbon::createFromFormat('Y-m', $line['month'])->translatedFormat('M y') }}</text>@endforeach
                        </svg>
                        <figcaption><span><i class="baseline-key"></i>Tanpa kenaikan</span><span><i class="scenario-key"></i>Dengan kenaikan</span></figcaption>
                    </figure>
                    <details class="simulation-assumptions"><summary>Buka tabel data grafik pendapatan</summary><div class="table-scroll"><table class="sim-projection-table"><thead><tr><th>Bulan</th><th>Pendapatan tanpa kenaikan</th><th>Pendapatan dengan kenaikan</th><th>Selisih</th></tr></thead><tbody>@foreach($result['projection'] as $line)<tr><td data-label="Bulan">{{ $line['month'] }}</td><td data-label="Tanpa kenaikan">Rp {{ number_format($line['base_revenue'], 0, ',', '.') }}</td><td data-label="Dengan kenaikan">Rp {{ number_format($line['revenue'], 0, ',', '.') }}</td><td data-label="Selisih">{{ $line['revenue'] >= $line['base_revenue'] ? '+' : '−' }}Rp {{ number_format(abs($line['revenue'] - $line['base_revenue']), 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div></details>
                </section>

                @if($result['profit_available'] ?? false)
                <section class="simulation-output-section" aria-labelledby="cumulative-profit-title">
                    <h3 id="cumulative-profit-title">Selisih laba kumulatif</h3>
                    <figure class="simulation-chart">
                        <div class="chart-header-meta"><strong>Dampak laba dibanding tarif tetap</strong><span>Garis nol menunjukkan titik impas</span></div>
                        <svg viewBox="0 0 640 190" role="img" aria-label="Perubahan laba kumulatif dengan garis nol sebagai titik impas.">
                            <text x="4" y="26" class="chart-axis-label">+Rp {{ number_format($profitMax, 0, ',', '.') }}</text><text x="4" y="133" class="chart-axis-label">−Rp {{ number_format($profitMax, 0, ',', '.') }}</text>
                            <line x1="104" y1="80" x2="624" y2="80" class="chart-grid-line"/>
                            <polyline class="scenario-line" points="{{ collect($result['projection'])->values()->map(fn($v, $i) => round(104 + $i * 520 / max(1, count($result['projection']) - 1)) . ',' . round(80 - max(-1, min(1, $v['cumulative_delta'] / $profitMax)) * 54))->implode(' ') }}"/>
                            @foreach($result['projection'] as $i => $line)<text x="{{ round(104 + $i * 520 / max(1, count($result['projection']) - 1)) }}" y="158" text-anchor="middle" class="chart-axis-label">{{ \Carbon\Carbon::createFromFormat('Y-m', $line['month'])->translatedFormat('M y') }}</text>@endforeach
                        </svg>
                        <figcaption><span><i class="scenario-key"></i>Selisih laba kumulatif</span><span>Titik impas: {{ $result['payback_month'] ? 'bulan ke-'.$result['payback_month'] : 'belum tercapai pada periode ini' }}</span></figcaption>
                    </figure>
                    <details class="simulation-assumptions"><summary>Buka tabel selisih laba kumulatif</summary><div class="table-scroll"><table class="sim-projection-table"><thead><tr><th>Bulan</th><th>Selisih laba bulan ini</th><th>Selisih laba kumulatif</th></tr></thead><tbody>@foreach($result['projection'] as $line)<tr><td data-label="Bulan">{{ $line['month'] }}</td><td data-label="Selisih bulan ini">{{ $line['delta_profit'] >= 0 ? '+' : '−' }}Rp {{ number_format(abs($line['delta_profit']), 0, ',', '.') }}</td><td data-label="Selisih kumulatif">{{ $line['cumulative_delta'] >= 0 ? '+' : '−' }}Rp {{ number_format(abs($line['cumulative_delta']), 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div></details>
                </section>

                @endif

                <section class="simulation-output-section" aria-labelledby="occupancy-projection-title">
                    <h3 id="occupancy-projection-title">Perkiraan kamar terisi</h3>
                    <div class="occupancy-projection" role="img" aria-label="Perbandingan kamar terisi tanpa kenaikan dan pada skenario kenaikan.">@foreach($result['projection'] as $line)<div class="occupancy-month"><span>{{ \Carbon\Carbon::createFromFormat('Y-m', $line['month'])->translatedFormat('M y') }}</span><div class="occupancy-bars"><i class="occupancy-base" style="height:{{ max(2, $line['base_occupied'] / $occupiedMax * 100) }}%" aria-label="{{ $line['base_occupied'] }} kamar tanpa kenaikan"></i><i class="occupancy-scenario" style="height:{{ max(2, $line['occupied'] / $occupiedMax * 100) }}%" aria-label="{{ $line['occupied'] }} kamar dengan kenaikan"></i></div></div>@endforeach</div>
                    <p class="chart-legend"><span><i class="baseline-key"></i>Kamar terisi tanpa kenaikan</span><span><i class="scenario-key"></i>Kamar terisi dengan kenaikan</span></p>
                    <details class="simulation-assumptions"><summary>Buka tabel data kamar terisi</summary><div class="table-scroll"><table class="sim-projection-table"><thead><tr><th>Bulan</th><th>Tanpa kenaikan</th><th>Dengan kenaikan</th><th>Kamar kosong tambahan</th></tr></thead><tbody>@foreach($result['projection'] as $line)<tr><td data-label="Bulan">{{ $line['month'] }}</td><td data-label="Tanpa kenaikan">{{ number_format($line['base_occupied'], 2, ',', '.') }}</td><td data-label="Dengan kenaikan">{{ number_format($line['occupied'], 2, ',', '.') }}</td><td data-label="Kamar kosong tambahan">{{ number_format($line['extra_vacancy'], 2, ',', '.') }}</td></tr>@endforeach</tbody></table></div></details>
                </section>

                @if($result['profit_available'] ?? false)
                <section class="simulation-output-section" aria-labelledby="sensitivity-title">
                    <h3 id="sensitivity-title">Perbandingan asumsi reaksi penghuni</h3>
                    <p>Nilai laba berikut menunjukkan perbedaan kumulatif jika asumsi respons diubah.</p>
                    <div class="table-scroll"><table class="sim-sensitivity-table"><thead><tr><th scope="col">Tingkat asumsi</th><th scope="col">Selisih laba kumulatif</th></tr></thead><tbody>@foreach($result['sensitivity'] as $line)<tr><td data-label="Tingkat asumsi">{{ ['rendah' => 'Dampak kecil', 'basis' => 'Dampak sedang', 'tinggi' => 'Dampak besar'][$line['response']] }}</td><td data-label="Selisih laba kumulatif">{{ $line['profit_delta'] >= 0 ? '+' : '−' }}Rp {{ number_format(abs($line['profit_delta']), 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div>
                    <h4>Peta selisih laba menurut kenaikan tarif</h4>
                    <div class="table-scroll"><table class="sim-sensitivity-table"><thead><tr><th scope="col">Kenaikan tarif</th><th scope="col">Dampak kecil</th><th scope="col">Dampak sedang</th><th scope="col">Dampak besar</th></tr></thead><tbody>@foreach($result['sensitivity_matrix'] as $row)<tr><th scope="row">{{ number_format($row['percent'], 1, ',', '.') }}%</th>@foreach(['rendah','basis','tinggi'] as $level)<td data-label="{{ ['rendah'=>'Dampak kecil','basis'=>'Dampak sedang','tinggi'=>'Dampak besar'][$level] }}">{{ $row['values'][$level] >= 0 ? '+' : '−' }}Rp {{ number_format(abs($row['values'][$level]), 0, ',', '.') }}</td>@endforeach</tr>@endforeach</tbody></table></div>
                </section>
                @endif

                @if($competitorPrices->isNotEmpty())
                    <div class="simulation-callout"><strong>Perbandingan dengan kos sekitar</strong><p>Median {{ $competitorPrices->count() }} listing: Rp {{ number_format((int) $competitorPrices->median(), 0, ',', '.') }}. Tarif rata-rata skenario: Rp {{ number_format((int) ($lastProjection['proposed_rate'] ?? 0), 0, ',', '.') }}. Harga listing adalah harga penawaran, bukan transaksi sewa.</p></div>
                @endif

                @if($result['assumptions']['segment_fallback'] ?? false)
                    <p class="simulation-disclaimer">Data tipe kamar belum lengkap. Perhitungan memakai semua kamar yang terdaftar.</p>
                @endif

                <section class="simulation-output-section" aria-labelledby="affected-tenants-title"><h3 id="affected-tenants-title">Penghuni dan kamar terdampak</h3><div class="table-scroll"><table class="sim-projection-table"><thead><tr><th>Penghuni</th><th>Kamar</th><th>Tarif sekarang</th><th>Tarif baru</th><th>Kontrak berakhir</th><th>Tarif berlaku</th></tr></thead><tbody>@forelse($result['affected_tenants'] as $tenant)<tr><td data-label="Penghuni">{{ $tenant['tenant_id'] }}</td><td data-label="Kamar">{{ $tenant['room_id'] }}</td><td data-label="Tarif sekarang">Rp {{ number_format($tenant['rent'], 0, ',', '.') }}</td><td data-label="Tarif baru">Rp {{ number_format($tenant['new_rent'], 0, ',', '.') }}</td><td data-label="Kontrak berakhir">{{ $tenant['contract_ends'] }}</td><td data-label="Tarif berlaku">{{ $tenant['effective_month'] }}</td></tr>@empty<tr><td colspan="6">Belum ada penghuni pada data kontrak yang tersedia.</td></tr>@endforelse</tbody></table></div></section>

            @else
                <div class="simulation-result cols-4">
                    <div>
                        <span>Biaya renovasi</span>
                        <strong>Rp {{ number_format($result['cost'], 0, ',', '.') }}</strong>
                        <small>Perkiraan biaya yang paling mungkin</small>
                    </div>
                    <div>
                        <span>Pendapatan hilang</span>
                        <strong>Rp {{ number_format($result['lost_income'], 0, ',', '.') }}</strong>
                        <small>Selama {{ $result['vacancy_days'] ?? 0 }} hari kamar kosong</small>
                    </div>
                    <div>
                        <span>Tambahan per bulan</span>
                        <strong class="result-positive">+Rp {{ number_format($result['monthly_gain'], 0, ',', '.') }}</strong>
                        <small>Dari kenaikan premi tarif kamar</small>
                    </div>
                    <div>
                        <span>Perkiraan balik modal</span>
                        <strong>{{ $result['payback_months'] === null ? '—' : number_format($result['payback_months'], 1, ',', '.') . ' bulan' }}</strong>
                        <small>Total biaya ÷ tambahan per bulan</small>
                    </div>
                </div>

                <div class="simulation-submetrics cols-3" aria-label="Ringkasan kelayakan finansial">
                    <div>
                        <span>Nilai bersih renovasi · 36 bulan</span>
                        <strong class="{{ $result['npv_36'] >= 0 ? 'result-positive' : 'result-negative' }}">Rp {{ number_format($result['npv_36'], 0, ',', '.') }}</strong>
                        <small>Setelah memperhitungkan perubahan nilai uang dari waktu ke waktu</small>
                    </div>
                    <div>
                        <span title="Persentase hasil dibanding biaya renovasi">Hasil dibanding biaya · 12 / 24 / 36 bulan</span>
                        <strong>{{ number_format(($result['roi'][12] ?? 0) * 100, 1, ',', '.') }}% / {{ number_format(($result['roi'][24] ?? 0) * 100, 1, ',', '.') }}% / {{ number_format(($result['roi'][36] ?? 0) * 100, 1, ',', '.') }}%</strong>
                        <small>Perbandingan hasil dengan biaya renovasi</small>
                    </div>
                    <div>
                        <span>Kisaran hasil rendah / tengah / tinggi · 12 bulan</span>
                        <strong>Rp {{ number_format($result['range']['p10'], 0, ',', '.') }} / {{ number_format($result['range']['p50'], 0, ',', '.') }} / {{ number_format($result['range']['p90'], 0, ',', '.') }}</strong>
                        <small>Perkiraan dari 10%, 50%, dan 90% hasil simulasi</small>
                    </div>
                </div>

                @if($result['payback_months'] !== null && $result['payback_months'] > config('simulasi.renovation_payback_warning_months'))
                    <div class="flash error payback-warning" role="alert">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg>
                        <span>Balik modal diperkirakan lebih dari {{ config('simulasi.renovation_payback_warning_months') }} bulan. Tinjau kembali biaya renovasi dan premi tarif.</span>
                    </div>
                @endif
            @endif

            <details class="simulation-assumptions">
                <summary>Asumsi dan catatan perhitungan</summary>
                <dl class="assumption-grid">
                    @foreach(($result['assumptions'] ?? []) as $key => $value)
                        <div>
                            <dt>{{ match ($key) {
                                    'source' => 'Sumber data',
                                    'synthetic' => 'Asumsi sintetis',
                                    'cost_source' => 'Sumber biaya',
                                    'cost_file' => 'Berkas biaya',
                                    'competitor_file' => 'Berkas pembanding',
                                    'response_file' => 'Berkas asumsi respons',
                                    default => ucfirst(str_replace('_', ' ', (string) $key)),
                                } }}</dt>
                            <dd>
                                @if($key === 'synthetic')
                                    {{ implode(', ', $value) ?: 'Tidak ada' }}
                                @elseif(is_array($value))
                                    {{ json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                @elseif(is_bool($value))
                                    {{ $value ? 'Ya' : 'Tidak' }}
                                @elseif($value === null || $value === '')
                                    —
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
                <p class="simulation-disclaimer">Hasil bergantung pada riwayat dan perkiraan yang dipilih. Angka ini bukan jaminan pendapatan.</p>
            </details>

            <form method="POST" action="{{ route('simulations.save') }}" class="simulation-save">
                @csrf
                <input type="hidden" name="scenario" value="{{ $scenario }}">
                <input type="hidden" name="period" value="{{ $period }}">
                @foreach($parameters as $key => $value)
                    @if(!in_array($key, ['scenario', 'period', 'name'], true) && is_scalar($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label>
                    Nama skenario untuk disimpan
                    <input name="name" maxlength="120" placeholder="Contoh: Tarif kamar AC naik 5%" required>
                </label>
                <button class="button primary" type="submit" data-loading-label="Menyimpan...">Simpan skenario</button>
            </form>
        </section>
    @endif
    </details>

    @if($saved->isNotEmpty())
        <section class="panel simulation-panel" aria-labelledby="saved-scenarios-title">
            <div class="panel-heading">
                <div>
                    <h2 id="saved-scenarios-title">Skenario tersimpan</h2>
                    <p>Pilih hingga tiga skenario untuk dibandingkan atau unduh hasilnya.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('simulations.index') }}" class="saved-scenarios-form">
                <input type="hidden" name="scenario" value="{{ $scenario }}">
                <input type="hidden" name="period" value="{{ $period }}">
                <div class="saved-scenarios">
                    @foreach($saved as $item)
                        <div class="saved-scenario-item">
                            <label class="saved-scenario-check">
                                <input type="checkbox" name="compare[]" value="{{ $item->id }}" @checked($compare->contains('id', $item->id))>
                                <span class="saved-scenario-meta">
                                    <strong>{{ $item->name }}</strong>
                                    <small>{{ $scenarioLabels[$item->type] ?? ucfirst($item->type) }} · {{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('d M Y') }}</small>
                                </span>
                            </label>
                            <div class="saved-scenario-actions">
                                <a class="button outline small" href="{{ route('simulations.index', ['saved_scenario' => $item->id]) }}">Buka hasil</a>
                                <a class="button secondary small" href="{{ route('simulations.export', $item->id) }}">CSV</a>
                                <a class="button secondary small" href="{{ route('simulations.export.format', [$item->id, 'xlsx']) }}">XLSX</a>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="saved-compare-bar">
                    <small class="field-help" data-compare-counter>Maksimal 3 skenario dapat dibandingkan sekaligus.</small>
                    <button class="button outline" type="submit">Bandingkan pilihan</button>
                </div>
            </form>

            @if($compare->isNotEmpty())
                <h3>Perbandingan skenario</h3>
                <div class="table-scroll">
                    <table class="sim-compare-table">
                        <thead>
                            <tr>
                                <th scope="col">Skenario</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Asumsi utama</th>
                                <th scope="col">Ringkasan hasil</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($compare->values() as $scenarioRow)
                                @php
                                    $params = json_decode($scenarioRow->parameters, true) ?: [];
                                    $res = json_decode($scenarioRow->results, true) ?: [];
                                @endphp
                                <tr>
                                    <td data-label="Skenario"><b>{{ $scenarioRow->name }}</b></td>
                                    <td data-label="Jenis"><span class="room-chip">{{ $scenarioLabels[$scenarioRow->type] ?? ucfirst($scenarioRow->type) }}</span></td>
                                    <td data-label="Asumsi utama">
                                        @if($scenarioRow->type === 'stress')
                                            Okupansi -{{ $params['occupancy_drop'] ?? 0 }}% · Biaya tetap +{{ $params['fixed_increase'] ?? 0 }}% · Biaya var. +{{ $params['variable_increase'] ?? 0 }}%
                                        @elseif($scenarioRow->type === 'increase')
                                            Tarif +{{ $params['increase'] ?? 0 }}% · Jenis kamar {{ $params['segment'] ?? 'semua' }} · Reaksi penghuni {{ $params['response'] ?? 'biasa' }}
                                        @else
                                            Kamar {{ $params['room_id'] ?? '—' }} · Paket {{ $packageLabels[$params['package'] ?? 'kosmetik'] ?? ($params['package'] ?? '—') }} · Diskonto {{ $params['discount_rate'] ?? 0 }}%
                                        @endif
                                    </td>
                                    <td data-label="Ringkasan hasil">
                                        @if($scenarioRow->type === 'stress')
                                            Laba Rp {{ number_format((int) ($res['profit'] ?? 0), 0, ',', '.') }} · Margin {{ number_format((float) ($res['margin'] ?? 0) * 100, 1, ',', '.') }}%
                                        @elseif($scenarioRow->type === 'increase')
                                            @php($lastSavedProjection = $res['projection'][array_key_last($res['projection'] ?? [])] ?? [])
                                            @if($res['profit_available'] ?? true)
                                                Selisih laba kumulatif {{ ($lastSavedProjection['cumulative_delta'] ?? 0) >= 0 ? '+' : '−' }}Rp {{ number_format(abs((int) ($lastSavedProjection['cumulative_delta'] ?? 0)), 0, ',', '.') }} ·
                                            @endif
                                            Pendapatan akhir Rp {{ number_format((int) ($lastSavedProjection['revenue'] ?? 0), 0, ',', '.') }}
                                        @else
                                            Biaya Rp {{ number_format((int) ($res['cost'] ?? 0), 0, ',', '.') }} · +Rp {{ number_format((int) ($res['monthly_gain'] ?? 0), 0, ',', '.') }}/bln · Balik modal {{ isset($res['payback_months']) && $res['payback_months'] !== null ? number_format((float) $res['payback_months'], 1, ',', '.') . ' bln' : '—' }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-auto-submit]').forEach((select) => {
                select.addEventListener('change', () => select.form?.submit());
            });

            document.querySelectorAll('[data-renovation-package]').forEach((select) => {
                const form = select.closest('form');
                const defaults = @json($renovationOptions);
                select.addEventListener('change', () => {
                    const selected = defaults[select.value];
                    if (!selected) return;
                    form.querySelectorAll('[data-range]').forEach((input) => {
                        const values = input.dataset.range === 'cost'
                            ? selected.cost
                            : (input.dataset.range === 'vacancy' ? selected.empty_days : selected.premium.map((value) => Number((value * 100).toFixed(1))));
                        input.value = values[Number(input.dataset.index)];
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                });
            });

            const simForm = document.querySelector('[data-simulation-form]');
            if (simForm) {
                const validateRanges = () => {
                    let allValid = true;
                    simForm.querySelectorAll('[data-range-group]').forEach((group) => {
                        const inputs = [...group.querySelectorAll('[data-range]')];
                        const errorEl = group.querySelector('[data-range-error]');
                        if (inputs.length !== 3) return;
                        const [min, mode, max] = inputs.map((el) => Number(el.value));
                        const valid = !inputs.some((el) => el.value === '') && min <= mode && mode <= max;
                        inputs.forEach((el) => el.setAttribute('aria-invalid', String(!valid)));
                        if (errorEl) errorEl.hidden = valid;
                        if (!valid) allValid = false;
                    });
                    return allValid;
                };
                simForm.querySelectorAll('[data-range]').forEach((input) => input.addEventListener('input', validateRanges));
                simForm.addEventListener('submit', (event) => {
                    if (validateRanges()) return;
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    simForm.querySelector('[data-range][aria-invalid="true"]')?.focus();
                });
            }

            const compareBoxes = [...document.querySelectorAll('.saved-scenarios input[name="compare[]"]')];
            const compareCounter = document.querySelector('[data-compare-counter]');
            if (compareBoxes.length) {
                const syncCompareBoxes = () => {
                    const checkedCount = compareBoxes.filter((box) => box.checked).length;
                    compareBoxes.forEach((box) => {
                        box.disabled = !box.checked && checkedCount >= 3;
                    });
                    if (compareCounter) {
                        compareCounter.textContent = checkedCount > 0
                            ? `${checkedCount} dari maksimal 3 skenario dipilih untuk dibandingkan.`
                            : 'Pilih hingga 3 skenario untuk dibandingkan sekaligus.';
                    }
                };
                compareBoxes.forEach((box) => box.addEventListener('change', syncCompareBoxes));
                syncCompareBoxes();
            }

            const quickForm = document.querySelector('[data-quick-simulation-form]');
            if (quickForm) {
                const typeInput = quickForm.querySelector('[data-increase-type]');
                const amountInput = quickForm.querySelector('[data-increase-value]');
                const customInput = quickForm.querySelector('[data-custom-increase]');
                const unit = quickForm.querySelector('[data-increase-unit]');
                const pills = quickForm.querySelector('[data-amount-pills]');
                const averageRent = Number(quickForm.dataset.averageRent || 0);
                const submit = () => quickForm.requestSubmit();
                const renderPills = () => {
                    const nominal = typeInput.value === 'nominal';
                    const maxNominal = Math.max(1000, Math.round(averageRent * .2));
                    const presets = nominal
                        ? [50000, 100000, 150000, 200000].filter((value) => value <= maxNominal)
                        : [5, 10, 15, 20];
                    if (nominal && !presets.length) presets.push(maxNominal);
                    pills.innerHTML = presets.map((value) => `<button type="button" data-amount-preset="${value}" aria-pressed="${Number(amountInput.value) === value}">${nominal ? `+${Math.round(value / 1000).toLocaleString('id-ID')} rb` : `+${value}%`}</button>`).join('');
                };
                const setIncreaseType = (nextType, shouldSubmit = true) => {
                    if (typeInput.value === nextType) return;
                    const current = Number(amountInput.value || 0);
                    const nextValue = nextType === 'nominal'
                        ? Math.round((averageRent * current / 100) / 1000) * 1000
                        : Number((current / Math.max(1, averageRent) * 100).toFixed(1));
                    typeInput.value = nextType;
                    amountInput.value = nextValue;
                    customInput.value = nextValue;
                    customInput.max = nextType === 'nominal' ? Math.round(averageRent * .2) : 20;
                    customInput.step = nextType === 'nominal' ? 1000 : .1;
                    unit.textContent = nextType === 'nominal' ? 'Rp' : '%';
                    quickForm.querySelectorAll('[data-kind]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.kind === nextType)));
                    renderPills();
                    if (shouldSubmit) submit();
                };
                quickForm.addEventListener('click', (event) => {
                    const kind = event.target.closest('[data-kind]');
                    if (kind) { setIncreaseType(kind.dataset.kind); return; }
                    const amount = event.target.closest('[data-amount-preset]');
                    if (amount) {
                        amountInput.value = amount.dataset.amountPreset;
                        customInput.value = amount.dataset.amountPreset;
                        submit();
                        return;
                    }
                    const horizon = event.target.closest('[data-horizon]');
                    if (horizon) { quickForm.querySelector('[data-horizon-value]').value = horizon.dataset.horizon; submit(); return; }
                    const mode = event.target.closest('[data-mode]');
                    if (mode) { quickForm.querySelector('[data-mode-value]').value = mode.dataset.mode; submit(); return; }
                    const response = event.target.closest('[data-response]');
                    if (response) { quickForm.querySelector('[data-response-value]').value = response.dataset.response; submit(); }
                });
                customInput.addEventListener('change', () => { amountInput.value = customInput.value; submit(); });
                renderPills();
            }

            const saveDialog = document.querySelector('[data-save-plan-dialog]');
            if (saveDialog) {
                const name = saveDialog.querySelector('#save-plan-name');
                const error = saveDialog.querySelector('#save-plan-error');
                const clearError = () => {
                    name.removeAttribute('aria-invalid');
                    error.hidden = true;
                };
                document.querySelector('[data-open-save-plan]').addEventListener('click', () => saveDialog.showModal());
                saveDialog.addEventListener('click', (event) => {
                    if (event.target === saveDialog || event.target.closest('[data-close-save-plan]')) saveDialog.close();
                });
                name.addEventListener('invalid', (event) => {
                    event.preventDefault();
                    name.setAttribute('aria-invalid', 'true');
                    error.hidden = false;
                    name.focus();
                });
                name.addEventListener('input', clearError);
                saveDialog.addEventListener('close', clearError);
            }

            document.querySelector('[data-copy-announcement]')?.addEventListener('click', async (event) => {
                const message = event.currentTarget.dataset.copyMessage;
                const status = document.querySelector('[data-copy-status]');
                try {
                    await navigator.clipboard.writeText(message);
                    status.textContent = 'Draf pesan disalin.';
                } catch {
                    const textarea = document.createElement('textarea');
                    textarea.value = message;
                    textarea.setAttribute('readonly', '');
                    textarea.style.position = 'fixed';
                    textarea.style.opacity = '0';
                    document.body.append(textarea);
                    textarea.select();
                    document.execCommand('copy');
                    textarea.remove();
                    status.textContent = 'Draf pesan disalin.';
                }
                status.classList.add('is-visible');
                window.setTimeout(() => status.classList.remove('is-visible'), 2600);
            });
        })();

</script>
@endsection

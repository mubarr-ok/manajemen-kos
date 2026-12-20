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
        $segmentLabels = ['semua' => 'Semua kamar', 'AC' => 'AC', 'Non-AC' => 'Non-AC'];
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

    <div class="page-heading">
        <div>
            <h1>Simulasi dampak</h1>
            <p>Bandingkan hasil dari data kos dan asumsi yang Anda pilih. Hasilnya bukan rekomendasi.</p>
        </div>
        <a class="button outline" href="{{ route('simulations.status') }}">Status data simulasi</a>
    </div>

    @if(count(config('simulasi.visible_scenarios', ['increase'])) > 1)
        <nav class="simulation-tabs" aria-label="Pilih skenario">
            @foreach(config('simulasi.visible_scenarios', ['increase']) as $key)
                <a href="{{ route('simulations.index', ['scenario' => $key, 'period' => $period]) }}" @class(['active' => $scenario === $key]) @if($scenario === $key) aria-current="page" @endif>{{ $scenarioLabels[$key] ?? ucfirst($key) }}</a>
            @endforeach
        </nav>
    @endif
    <p class="simulation-scope-note">Perhitungan memakai data KosKita dan asumsi yang Anda pilih. Hasil simulasi bukan rekomendasi atau jaminan pendapatan.</p>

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

    <section class="panel simulation-panel simulation-readiness" aria-labelledby="readiness-title">
        <div class="panel-heading">
            <div class="readiness-heading-copy">
                <div class="readiness-title-row">
                    <h2 id="readiness-title">Kesiapan data simulasi</h2>
                    <span class="status {{ $confidenceBadge }}"><i></i>Keandalan perkiraan: {{ $readiness['confidence'] }}</span>
                </div>
                <p>Hasil awal dihitung dari data operasional aplikasi. Jika data belum tersedia, simulasi memakai perkiraan bawaan.</p>
            </div>
            <a class="button outline small" href="{{ route('simulations.status') }}">Lengkapi data</a>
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
                <h2 id="baseline-title">Ringkasan {{ $period }} bulan terakhir</h2>
                <p>Data keterisian kamar dan tarif dari aplikasi, serta biaya bulanan yang tersimpan.</p>
            </div>
            <form method="GET" action="{{ route('simulations.index') }}" class="baseline-period" data-auto-submit-form>
                <input type="hidden" name="scenario" value="{{ $scenario }}">
                <span class="baseline-source-chip">Data operasional KosKita</span>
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
                <strong class="{{ $baseline['operating_profit'] < 0 ? 'result-negative' : '' }}">Rp {{ number_format($baseline['operating_profit'], 0, ',', '.') }}</strong>
                <small>Margin {{ number_format($baseline['margin'] * 100, 1, ',', '.') }}%</small>
            </div>
            <div>
                <span>Perpanjangan kontrak</span>
                <strong>{{ $baseline['renewal_rate'] === null ? '—' : number_format($baseline['renewal_rate'] * 100, 1, ',', '.') . '%' }}</strong>
                        <small>{{ $baseline['renewals'] }} dari {{ $baseline['due'] }} kontrak diperpanjang</small>
            </div>
            <div>
                <span>Kamar terisi agar tidak rugi</span>
                <strong>{{ $baseline['break_even_occupancy'] === null ? '—' : number_format($baseline['break_even_occupancy'] * 100, 1, ',', '.') . '%' }}</strong>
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
                <h2 id="scenario-form-title">{{ ['stress' => 'Uji kondisi sulit', 'increase' => 'Uji kenaikan tarif sewa', 'renovation' => 'Uji biaya renovasi'][$scenario] }}</h2>
                <p>Simulasi hanya membaca riwayat dan tidak mengubah data kamar, penghuni, atau pembayaran.</p>
            </div>
            <span class="assumption-label">Asumsi dapat diubah</span>
        </div>

        <form method="POST" action="{{ route('simulations.calculate') }}" class="form-grid simulation-form {{ $scenario === 'renovation' ? 'is-renovation' : 'cols-3' }}" data-simulation-form>
            @csrf
            <input type="hidden" name="scenario" value="{{ $scenario }}">
            <input type="hidden" name="period" value="{{ $period }}">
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
                    Kenaikan tarif (%)
                    <small>Batas simulasi 0–20%</small>
                    <input type="number" inputmode="decimal" name="increase" min="0" max="20" step="0.1" value="{{ old('increase', $parameters['increase'] ?? 5) }}">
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
                        <summary>Perkiraan pengaruh kenaikan tarif · {{ $parameterSnapshot->filename ?? 'file yang diunggah' }}</summary>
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
                <button class="button primary" type="submit" data-loading-label="Menghitung...">Hitung skenario</button>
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
                <div class="simulation-result cols-2">
                    <div>
                        <span>Perkiraan laba pada bulan ke-12</span>
                        <strong class="{{ ($result['projection'][11]['profit'] ?? 0) < 0 ? 'result-negative' : 'result-positive' }}">Rp {{ number_format($result['projection'][11]['profit'] ?? 0, 0, ',', '.') }}</strong>
                        <small>Tarif rencana rata-rata Rp {{ number_format($result['proposed_average_rent'], 0, ',', '.') }}/bulan</small>
                    </div>
                    <div>
                        <span>Kenaikan maks. tetap menguntungkan</span>
                        <strong>{{ $result['maximum_profitable_increase'] === null ? '—' : number_format($result['maximum_profitable_increase'] * 100, 1, ',', '.') . '%' }}</strong>
                        <small>Batas kenaikan sebelum laba lebih rendah dari kondisi saat ini</small>
                    </div>
                </div>

                <div class="simulation-submetrics cols-3" aria-label="Kisaran hasil dari simulasi berulang">
                    <div>
                        <span>Hasil rendah · P10</span>
                        <strong>Rp {{ number_format($result['range']['p10'], 0, ',', '.') }}</strong>
                        <small>10% hasil simulasi berada di angka ini atau lebih rendah</small>
                    </div>
                    <div>
                        <span>Hasil tengah · P50</span>
                        <strong>Rp {{ number_format($result['range']['p50'], 0, ',', '.') }}</strong>
                        <small>Titik tengah dari seluruh hasil simulasi</small>
                    </div>
                    <div>
                        <span>Hasil tinggi · P90</span>
                        <strong>Rp {{ number_format($result['range']['p90'], 0, ',', '.') }}</strong>
                        <small>90% hasil simulasi berada di angka ini atau lebih rendah</small>
                    </div>
                </div>

                <div class="simulation-callout">
                    <strong>Perbandingan tarif kos sekitar</strong>
                    <p>
                        {{ $result['competitor']['warning'] ?? 'Harga pembanding tersedia.' }}
                        Tarif rencana: <b>Rp {{ number_format($result['proposed_average_rent'], 0, ',', '.') }}</b> ·
                        Tarif tengah kos pembanding: <b>{{ $result['competitor']['median'] === null ? '—' : 'Rp ' . number_format($result['competitor']['median'], 0, ',', '.') }}</b> ·
                        Kisaran tarif tengah (25%–75%): <b>{{ $result['competitor']['q1'] === null ? '—' : 'Rp ' . number_format($result['competitor']['q1'], 0, ',', '.') }}–{{ $result['competitor']['q3'] === null ? '—' : 'Rp ' . number_format($result['competitor']['q3'], 0, ',', '.') }}</b> ·
                        Hasil dihitung dari {{ $result['assumptions']['jumlah_iterasi'] }} kali simulasi dengan pola acak yang tetap.
                    </p>
                </div>

                @php
                    $chartMax = max(1, ...array_column($result['projection'], 'revenue'), ...array_column($result['baseline_projection'], 'revenue'));
                    $pointCount = max(1, count($result['projection']) - 1);
                @endphp
                <figure class="simulation-chart">
                    <div class="chart-header-meta">
                        <strong>Proyeksi pendapatan bulanan (12 bulan)</strong>
                        <span>Puncak skala: Rp {{ number_format($chartMax, 0, ',', '.') }}</span>
                    </div>
                    <svg viewBox="0 0 640 170" role="img" aria-label="Grafik pendapatan bulanan sebelum dan setelah kenaikan tarif">
                        <line x1="24" y1="20" x2="624" y2="20" class="chart-grid-line" />
                        <line x1="24" y1="75" x2="624" y2="75" class="chart-grid-line" />
                        <line x1="24" y1="130" x2="624" y2="130" />
                        <polyline class="baseline-line" points="{{ collect($result['baseline_projection'])->values()->map(fn($v, $i) => round(24 + $i * 600 / $pointCount) . ',' . round(130 - $v['revenue'] / $chartMax * 110))->implode(' ') }}" />
                        <polyline class="scenario-line" points="{{ collect($result['projection'])->values()->map(fn($v, $i) => round(24 + $i * 600 / $pointCount) . ',' . round(130 - $v['revenue'] / $chartMax * 110))->implode(' ') }}" />
                        @foreach($result['projection'] as $i => $line)
                            @php
                                $cx = round(24 + $i * 600 / $pointCount);
                                $cy = round(130 - $line['revenue'] / $chartMax * 110);
                            @endphp
                            <text x="{{ $cx }}" y="152" text-anchor="middle" class="chart-axis-label">B{{ $i + 1 }}</text>
                            @if($loop->last)
                                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="4.5" class="scenario-dot" />
                            @endif
                        @endforeach
                    </svg>
                    <figcaption>
                        <span><i class="baseline-key"></i>Tarif tetap</span>
                        <span><i class="scenario-key"></i>Dengan kenaikan</span>
                    </figcaption>
                </figure>

                <div class="table-scroll">
                    <table class="sim-projection-table">
                        <thead>
                            <tr>
                                <th scope="col">Bulan</th>
                                <th scope="col">Okupansi</th>
                                <th scope="col">Pendapatan saat ini</th>
                                <th scope="col">Pendapatan skenario</th>
                                <th scope="col">Laba saat ini</th>
                                <th scope="col">Laba skenario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($result['projection'] as $i => $line)
                                @php
                                    $before = $result['baseline_projection'][$i];
                                @endphp
                                <tr>
                                    <td data-label="Bulan"><b>{{ $line['month'] }}</b></td>
                                    <td data-label="Okupansi">{{ number_format($line['occupancy'] * 100, 1, ',', '.') }}%</td>
                                    <td data-label="Pendapatan saat ini"><span class="amount">Rp {{ number_format($before['revenue'], 0, ',', '.') }}</span></td>
                                    <td data-label="Pendapatan skenario"><b class="amount">Rp {{ number_format($line['revenue'], 0, ',', '.') }}</b></td>
                                    <td data-label="Laba saat ini"><span class="amount">Rp {{ number_format($before['profit'], 0, ',', '.') }}</span></td>
                                    <td data-label="Laba skenario"><b class="amount {{ $line['profit'] >= $before['profit'] ? 'result-positive' : 'result-negative' }}">Rp {{ number_format($line['profit'], 0, ',', '.') }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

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
                            <dt>{{ ucfirst(str_replace('_', ' ', (string) $key)) }}</dt>
                            <dd>
                                @if(is_array($value))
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
                                    Laba bulan ke-12 Rp {{ number_format((int) ($res['projection'][11]['profit'] ?? 0), 0, ',', '.') }} · Hasil tengah Rp {{ number_format((int) ($res['range']['p50'] ?? 0), 0, ',', '.') }}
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
        })();

</script>
@endsection

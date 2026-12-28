@php
    $projection = $result['projection'] ?? [];
    $firstProjection = $projection[0] ?? [];
    $lastProjection = $projection ? $projection[array_key_last($projection)] : [];
    $hasCosts = $result['profit_available'] ?? false;
    $profitDelta = (int) ($lastProjection['cumulative_delta'] ?? 0);
    $baseRevenue = (int) ($lastProjection['base_revenue'] ?? 0);
    $newRevenue = (int) ($lastProjection['revenue'] ?? 0);
    $revenueDiff = $newRevenue - $baseRevenue;
    $revenuePct = $baseRevenue > 0 ? ($revenueDiff / $baseRevenue) * 100 : null;
    $occupied = (float) ($lastProjection['occupied'] ?? 0);
    $roomCount = (int) $baseline['room_count'];
    $occupancyPct = min(100, max(0, ($occupied / max(1, $roomCount)) * 100));
    $safeOccupied = !$hasCosts || $result['safe_extra_vacancy'] === null ? null : max(0, $occupied - $result['safe_extra_vacancy']);
    $safePct = $safeOccupied === null ? null : min(100, max(0, ($safeOccupied / max(1, $roomCount)) * 100));
    $avgNewRent = (int) ($lastProjection['proposed_rate'] ?? 0);
    $competitorPrices = collect($records['Kompetitor_3km'] ?? [])->map(fn ($row) => (int) ($row['data']['harga_bulanan'] ?? 0))->filter(fn ($price) => $price > 0)->sort()->values();
    $competitorMedian = $competitorPrices->isNotEmpty() ? (int) $competitorPrices->median() : null;
    $inferredNominal = ($parameters['increase_type'] ?? 'percent') === 'nominal';
    $increaseValue = (float) ($parameters['increase'] ?? 10);
    $effectiveIncreaseValue = $inferredNominal ? $increaseValue : ($increaseValue / 100 * (float) ($baseline['average_rent'] ?? 0));
    $maxNominal = max(1, (int) round((float) ($baseline['average_rent'] ?? 0) * .2));
    $percentPresets = [5, 10, 15, 20];
    $nominalPresets = array_values(array_filter([50000, 100000, 150000, 200000], fn ($value) => $value <= $maxNominal));
    if (!$nominalPresets) $nominalPresets = [$maxNominal];
    $currentHorizon = (int) ($parameters['horizon'] ?? 12);
    $currentMode = $parameters['application_mode'] ?? 'renewal';
    $currentResponse = $parameters['response'] ?? 'basis';
    $modeHelper = $currentMode === 'direct'
        ? 'Berlaku serentak untuk semua penghuni.'
        : 'Menunggu kontrak lama berakhir.';
    $responseHelpers = [
        'rendah' => 'Asumsi risiko pindah kecil.',
        'basis' => 'Asumsi respons penghuni moderat.',
        'tinggi' => 'Asumsi risiko pindah lebih tinggi.',
    ];
    $responseNames = ['rendah' => 'Tenang', 'basis' => 'Normal', 'tinggi' => 'Sensitif'];
    $activeIncreaseText = $inferredNominal
        ? '+Rp '.number_format((int) $increaseValue, 0, ',', '.')
        : '+'.rtrim(rtrim(number_format($increaseValue, 1, ',', '.'), '0'), ',').'%';
    $chartWidth = 720; $chartHeight = 210; $chartLeft = 38; $chartRight = 12; $chartTop = 12; $chartBottom = 28;
    $chartMaximum = max(1, ...array_column($projection, 'base_revenue'), ...array_column($projection, 'revenue'));
    $chartPlotWidth = $chartWidth - $chartLeft - $chartRight; $chartPlotHeight = $chartHeight - $chartTop - $chartBottom;
    $basePoints = []; $scenarioPoints = [];
    foreach ($projection as $i => $line) {
        $x = $chartLeft + ($i * $chartPlotWidth / max(1, count($projection) - 1));
        $basePoints[] = round($x, 1).','.round($chartTop + $chartPlotHeight * (1 - $line['base_revenue'] / $chartMaximum), 1);
        $scenarioPoints[] = round($x, 1).','.round($chartTop + $chartPlotHeight * (1 - $line['revenue'] / $chartMaximum), 1);
    }
    $nearestTenants = collect($result['affected_tenants'] ?? [])->sortBy(['effective_month', 'contract_ends'])->take(4);
    $increaseDescription = ($parameters['increase_type'] ?? 'percent') === 'nominal'
        ? 'Rp '.number_format((int) $parameters['increase'], 0, ',', '.').' per kamar'
        : number_format((float) $parameters['increase'], 1, ',', '.').'%';
    $message = 'Draf pengumuman: mulai '.$parameters['effective_month'].', tarif sewa akan naik sebesar '.$increaseDescription.'. Tarif tiap kamar mengikuti harga saat ini. Silakan hubungi pengelola jika ada pertanyaan.';
@endphp

<section class="simulation-quick-controls sim-studio" aria-label="Pengaturan simulasi cepat">
    <div class="simulation-dashboard-actions simulation-dashboard-actions-top">
        <div class="sim-studio-summary">
            @include('simulations.plan-summary')
            <p>{{ $result['assumptions']['source'] }} · {{ $costSource }}. Respons penghuni merupakan perkiraan.</p>
        </div>
        <div class="simulation-dashboard-action-buttons">
            <button type="button" class="button outline" data-open-save-plan aria-haspopup="dialog" aria-controls="save-plan-dialog">Simpan rencana</button>
            <button type="button" class="button secondary" data-copy-announcement data-copy-message="{{ $message }}">Salin Pesan WhatsApp</button>
        </div>
    </div>

    <form method="POST" action="{{ route('simulations.calculate') }}" class="sim-studio-form" data-quick-simulation-form data-average-rent="{{ (int) ($baseline['average_rent'] ?? 0) }}">
        @csrf
        <input type="hidden" name="scenario" value="increase">
        <input type="hidden" name="period" value="{{ $period }}">
        <input type="hidden" name="effective_month" value="{{ $parameters['effective_month'] }}">
        <input type="hidden" name="increase_type" value="{{ $parameters['increase_type'] ?? 'percent' }}" data-increase-type>
        <input type="hidden" name="increase" value="{{ $parameters['increase'] }}" data-increase-value>
        <input type="hidden" name="horizon" value="{{ $currentHorizon }}" data-horizon-value>
        <input type="hidden" name="application_mode" value="{{ $currentMode }}" data-mode-value>
        <input type="hidden" name="response" value="{{ $currentResponse }}" data-response-value>
        <input type="hidden" name="vacancy_months" value="{{ $parameters['vacancy_months'] ?? 1 }}">
        <input type="hidden" name="rounding" value="{{ $parameters['rounding'] ?? 0 }}">
        <input type="hidden" name="include_new_tenant_impact" value="{{ $parameters['include_new_tenant_impact'] ?? '1' }}">
        <input type="hidden" name="segment" value="{{ $parameters['segment'] ?? 'semua' }}">

        <div class="sim-row sim-row-increase">
            <div class="sim-row-meta">
                <span class="quick-control-label">1. Besar kenaikan</span>
                <small class="sim-helper">Pilih angka cepat atau ketik nilai kustom</small>
            </div>
            <div class="sim-increase-controls">
                <div class="quick-toggle" role="group" aria-label="Jenis kenaikan">
                    <button type="button" data-kind="percent" aria-pressed="{{ !$inferredNominal ? 'true' : 'false' }}">%</button>
                    <button type="button" data-kind="nominal" aria-pressed="{{ $inferredNominal ? 'true' : 'false' }}">Rp</button>
                </div>
                <div class="quick-pills sim-segmented" data-amount-pills>
                    @foreach($inferredNominal ? $nominalPresets : $percentPresets as $preset)
                        <button type="button" data-amount-preset="{{ $preset }}" aria-pressed="{{ (float) $preset === $increaseValue ? 'true' : 'false' }}">
                            +{{ $inferredNominal ? number_format($preset / 1000, 0, ',', '.') . ' rb' : $preset.'%' }}
                        </button>
                    @endforeach
                </div>
                <span class="sim-or" aria-hidden="true">atau</span>
                <label class="quick-custom-amount sim-custom-inline" aria-label="Atur sendiri besar kenaikan">
                    <span class="quick-input-wrap">
                        <input type="number" inputmode="decimal" min="0" max="{{ $inferredNominal ? $maxNominal : 20 }}" step="{{ $inferredNominal ? '1000' : '0.1' }}" value="{{ $increaseValue }}" data-custom-increase aria-label="Nilai kenaikan kustom">
                        <span data-increase-unit>{{ $inferredNominal ? 'Rp' : '%' }}</span>
                    </span>
                </label>
            </div>
        </div>

        <div class="sim-row-grid">
            <div class="sim-cell">
                <div class="sim-cell-head">
                    <span class="quick-control-label">2. Horizon waktu</span>
                    <small class="sim-helper">Lama proyeksi pendapatan &amp; laba.</small>
                </div>
                <div class="quick-pills sim-segmented sim-seg-3" role="group" aria-label="Lama proyeksi">
                    @foreach([3, 6, 12] as $horizon)
                        <button type="button" data-horizon="{{ $horizon }}" aria-pressed="{{ $currentHorizon === $horizon ? 'true' : 'false' }}">{{ $horizon }} bln</button>
                    @endforeach
                </div>
            </div>

            <div class="sim-cell">
                <div class="sim-cell-head">
                    <span class="quick-control-label">3. Tarif mulai berlaku</span>
                    <small class="sim-helper">{{ $modeHelper }}</small>
                </div>
                <div class="quick-pills sim-segmented sim-seg-2" role="group" aria-label="Cara menerapkan kenaikan">
                    <button type="button" data-mode="renewal" aria-pressed="{{ $currentMode === 'renewal' ? 'true' : 'false' }}">Saat perpanjangan</button>
                    <button type="button" data-mode="direct" aria-pressed="{{ $currentMode === 'direct' ? 'true' : 'false' }}">Langsung</button>
                </div>
            </div>

            <div class="sim-cell">
                <div class="sim-cell-head">
                    <span class="quick-control-label">4. Reaksi penghuni</span>
                    <small class="sim-helper">{{ $responseHelpers[$currentResponse] ?? 'Asumsi respons penghuni.' }}</small>
                </div>
                <div class="quick-pills sim-segmented sim-seg-3" role="group" aria-label="Asumsi reaksi penghuni">
                    @foreach($responseNames as $level => $label)
                        <button type="button" data-response="{{ $level }}" aria-pressed="{{ $currentResponse === $level ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="quick-submit-bar">
            <span class="quick-submit-hint">
                <span class="sim-live-dot" aria-hidden="true"></span>
                Opsi otomatis menghitung ulang saat diklik; gunakan tombol ini bila mengetik angka manual.
            </span>
            <button type="submit" class="button primary quick-submit">Perbarui hasil</button>
        </div>
    </form>
</section>

<section class="simulation-decision-cards sim-kpi-grid" aria-label="Ringkasan keputusan">
    <article class="simulation-decision-primary sim-kpi-card">
        <div class="decision-card-heading">
            <span>Tambahan laba · {{ count($projection) }} bln</span>
            @if($hasCosts)
            <span class="decision-pill">{{ $profitDelta >= 0 ? 'Dampak positif' : 'Perlu ditinjau' }}</span>
            @endif
        </div>
        @if($hasCosts)
        <div class="sim-kpi-value-row">
            <strong>{{ $profitDelta >= 0 ? '+' : '−' }}Rp {{ number_format(abs($profitDelta), 0, ',', '.') }}</strong>
        </div>
        <div class="sim-kpi-foot">
            <p>{{ !empty($result['payback_month']) ? 'Impas kumulatif pada bulan ke-'.$result['payback_month'] : 'Belum impas dalam '.count($projection).' bulan' }}</p>
        </div>
        @else
            <div class="sim-kpi-value-row"><strong>Belum tersedia</strong></div>
            <div class="sim-kpi-foot"><a href="{{ route('simulations.status') }}">Isi biaya untuk menghitung laba</a></div>
        @endif
    </article>

    <article class="simulation-decision-card sim-kpi-card">
        <div class="decision-card-heading">
            <span>Pemasukan per bulan</span>
            <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span>
        </div>
        <div class="sim-kpi-value-row">
            <strong>Rp {{ number_format($newRevenue, 0, ',', '.') }}</strong>
            @if($revenueDiff !== 0)
                <span class="sim-delta {{ $revenueDiff > 0 ? 'is-up' : 'is-down' }}">
                    {{ $revenueDiff > 0 ? '+' : '−' }}{{ $revenuePct !== null ? number_format(abs($revenuePct), 1, ',', '.').'%' : 'Rp '.number_format(abs($revenueDiff), 0, ',', '.') }}
                </span>
            @else
                <span class="sim-delta is-flat">Tetap</span>
            @endif
        </div>
        <div class="sim-kpi-foot">
            <small>{{ $revenueDiff >= 0 ? 'Naik' : 'Turun' }} Rp {{ number_format(abs($revenueDiff), 0, ',', '.') }} dari Rp {{ number_format($baseRevenue, 0, ',', '.') }}</small>
        </div>
    </article>

    <article class="simulation-decision-card sim-kpi-card">
        <div class="decision-card-heading">
            <span>Perkiraan kamar terisi</span>
            <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18M7 14V9h4v5"/></svg></span>
        </div>
        <div class="sim-kpi-value-row">
            <strong>{{ number_format($occupied, 1, ',', '.') }}<span class="sim-kpi-unit"> / {{ $roomCount }}</span></strong>
            <span class="sim-delta is-neutral">{{ number_format($occupancyPct, 0, ',', '.') }}%</span>
        </div>
        <div class="sim-kpi-foot sim-kpi-foot-meter">
            <div class="sim-meter" aria-hidden="true">
                <span class="sim-meter-fill" style="width: {{ round($occupancyPct, 1) }}%"></span>
                @if($safePct !== null)
                    <span class="sim-meter-mark" style="left: {{ round($safePct, 1) }}%" title="Batas aman"></span>
                @endif
            </div>
            <small>Batas aman: {{ $safeOccupied === null ? 'belum dapat dihitung' : number_format($safeOccupied, 1, ',', '.').' kamar terisi' }}</small>
        </div>
    </article>

    <article class="simulation-decision-card sim-kpi-card">
        <div class="decision-card-heading">
            <span>Tarif rata-rata akhir</span>
            <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M7 15l4-4 3 2 5-6"/></svg></span>
        </div>
        <div class="sim-kpi-value-row">
            <strong>Rp {{ number_format($avgNewRent, 0, ',', '.') }}<span class="sim-kpi-unit"> /bln</span></strong>
            @if($competitorMedian && !isset($readiness['synthetic']['competitors']))
                <span class="sim-delta {{ $avgNewRent > $competitorMedian ? 'is-warn' : 'is-up' }}">
                    {{ $avgNewRent > $competitorMedian ? 'Di atas' : 'Bersaing' }}
                </span>
            @endif
        </div>
        <div class="sim-kpi-foot">
            <small>@if($competitorMedian) {{ isset($readiness['synthetic']['competitors']) ? 'Pembanding sintetis' : 'Median sekitar' }} Rp {{ number_format($competitorMedian, 0, ',', '.') }} @else Belum ada harga pembanding @endif</small>
        </div>
    </article>
</section>

<div class="simulation-dashboard-grid">
    <section class="simulation-dashboard-panel simulation-trend-panel" aria-labelledby="simulation-trend-title">
        <header class="simulation-dashboard-panel-heading">
            <div><h2 id="simulation-trend-title">Perbandingan pemasukan {{ count($projection) }} bulan</h2><p>Garis lime menunjukkan pemasukan setelah kenaikan; garis cokelat menunjukkan tarif tetap.</p></div>
            @if($hasCosts)
            <span class="simulation-break-even">@if(!empty($result['payback_month'])) Impas bulan ke-{{ $result['payback_month'] }} @else Belum impas @endif</span>
            @endif
        </header>
        <figure class="simulation-trend-chart">
            <div class="simulation-trend-chart-scroll" tabindex="0" aria-label="Grafik dapat digulir mendatar pada layar sempit">
            <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" role="img" aria-label="Grafik perbandingan pemasukan tanpa kenaikan dan setelah kenaikan tarif">
                @foreach([0, .5, 1] as $grid)
                    <line x1="{{ $chartLeft }}" x2="{{ $chartWidth - $chartRight }}" y1="{{ $chartTop + $chartPlotHeight * $grid }}" y2="{{ $chartTop + $chartPlotHeight * $grid }}" />
                @endforeach
                <polyline class="simulation-trend-base" points="{{ implode(' ', $basePoints) }}" />
                <polyline class="simulation-trend-scenario" points="{{ implode(' ', $scenarioPoints) }}" />
                @foreach($projection as $i => $line)
                    <text x="{{ round($chartLeft + ($i * $chartPlotWidth / max(1, count($projection) - 1)), 1) }}" y="{{ $chartHeight - 5 }}" text-anchor="middle">{{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $line['month'])->translatedFormat('M') }}</text>
                @endforeach
            </svg>
            </div>
            <figcaption><span><i class="trend-key-base"></i>Tarif tetap · Rp {{ number_format($baseRevenue, 0, ',', '.') }}/bln</span><span><i class="trend-key-scenario"></i>Setelah kenaikan</span>@if($hasCosts)<strong>Selisih kumulatif {{ $profitDelta >= 0 ? '+' : '−' }}Rp {{ number_format(abs($profitDelta), 0, ',', '.') }}</strong>@endif</figcaption>
        </figure>
        <details class="simulation-chart-data"><summary>Lihat angka grafik</summary><div class="table-scroll"><table class="sim-projection-table"><thead><tr><th>Bulan</th><th>Tarif tetap</th><th>Setelah kenaikan</th></tr></thead><tbody>@foreach($projection as $line)<tr><td>{{ $line['month'] }}</td><td>Rp {{ number_format($line['base_revenue'], 0, ',', '.') }}</td><td>Rp {{ number_format($line['revenue'], 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div></details>
    </section>

    <section class="simulation-dashboard-panel simulation-tenants-panel" aria-labelledby="simulation-tenants-title">
        <header class="simulation-dashboard-panel-heading"><div><h2 id="simulation-tenants-title">Penghuni terdampak terdekat</h2><p>Tarif baru mengikuti bulan efektif dan jadwal kontrak.</p></div></header>
        <div class="simulation-nearby-tenants">
            @forelse($nearestTenants as $tenant)
                <article><span class="nearby-room-number">{{ $tenant['room_id'] }}</span><div><strong>{{ $tenant['tenant_id'] }}</strong><small>{{ $tenant['synthetic'] ? 'Kontrak sintetis' : ($currentMode === 'renewal' ? ($tenant['estimated_end'] ? 'Perkiraan perpanjangan '.$tenant['effective_month'] : 'Tarif baru saat kontrak berakhir') : 'Tarif baru berlaku mulai '.$tenant['effective_month']) }}</small></div><b>Rp {{ number_format($tenant['new_rent'], 0, ',', '.') }}</b></article>
            @empty
                <p class="simulation-empty-state">
                    @if($currentMode === 'renewal')
                        Tidak ada kontrak aktif yang tercatat berakhir pada
                        {{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $firstProjection['month'])->translatedFormat('M Y') }}
                        sampai {{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $lastProjection['month'])->translatedFormat('M Y') }}.
                        Periksa tanggal akhir kontrak di menu Penghuni.
                    @else
                        Belum ada penghuni aktif untuk tipe kamar ini.
                    @endif
                </p>
            @endforelse
        </div>
        @if($nearestTenants->isNotEmpty())
        <p class="simulation-tenant-count">Menampilkan {{ $nearestTenants->count() }} kontrak dari {{ count($result['affected_tenants'] ?? []) }} penghuni terdampak.</p>
        @endif
    </section>
</div>

<dialog id="save-plan-dialog" class="room-edit-dialog simulation-save-dialog" data-save-plan-dialog
        aria-labelledby="save-plan-title" aria-describedby="save-plan-description">
    <form class="inline-edit" method="POST" action="{{ route('simulations.save') }}">
        @csrf
        <input type="hidden" name="scenario" value="increase">
        <input type="hidden" name="period" value="{{ $period }}">
        @foreach($parameters as $key => $value)
            @if(!in_array($key, ['scenario','period','name'], true) && is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <div class="dialog-heading">
            <div>
                <h2 id="save-plan-title">Simpan rencana</h2>
                <p id="save-plan-description">KosKita menghitung ulang hasil saat disimpan. Tarif kamar tetap sama.</p>
            </div>
            <button type="button" class="icon-button" aria-label="Tutup" data-close-save-plan>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        @include('simulations.plan-summary')
        <label for="save-plan-name">Nama rencana
            <input id="save-plan-name" name="name" maxlength="120" required autofocus pattern=".*\S.*"
                   aria-describedby="save-plan-error" placeholder="Contoh: Tarif baru {{ $activeIncreaseText }}">
            <span class="field-error" id="save-plan-error" role="alert" hidden>Isi nama rencana sebelum menyimpan.</span>
        </label>
        <div class="dialog-actions">
            <button type="button" class="button outline" data-close-save-plan>Batal</button>
            <button type="submit" class="button primary" data-loading-label="Menyimpan…">Simpan rencana</button>
        </div>
    </form>
</dialog>
<div class="simulation-copy-status" role="status" aria-live="polite" data-copy-status></div>

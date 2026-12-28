<ul class="sim-active-chips" aria-label="Ringkasan asumsi aktif">
    <li class="sim-chip sim-chip-accent">{{ $activeIncreaseText }}</li>
    <li class="sim-chip">{{ $currentHorizon }} bulan</li>
    <li class="sim-chip">{{ $currentMode === 'direct' ? 'Langsung berlaku' : 'Saat perpanjangan' }}</li>
    <li class="sim-chip">Reaksi {{ strtolower($responseNames[$currentResponse] ?? 'Normal') }}</li>
</ul>

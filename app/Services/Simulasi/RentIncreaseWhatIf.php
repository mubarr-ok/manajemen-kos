<?php

namespace App\Services\Simulasi;

use Carbon\CarbonImmutable;

/** Deterministic expected-value model for the rent increase SIE feature. */
class RentIncreaseWhatIf
{
    public function calculate(array $base, array $records, array $input): array
    {
        $increaseType = $input['increase_type'] ?? 'percent';
        $increaseValue = (float) $input['increase'];
        $months = (int) $input['horizon'];
        $effective = CarbonImmutable::createFromFormat('!Y-m', $input['effective_month'])->startOfMonth();
        $mode = $input['application_mode'];
        $vacancyMonths = (float) $input['vacancy_months'];
        $includeNewTenantImpact = ($input['include_new_tenant_impact'] ?? '1') === '1';
        $segment = $input['segment'] ?? 'semua';
        $roomRows = array_map(fn ($row) => $row['data'] ?? $row, $records['Kamar'] ?? []);
        $scopedRooms = array_values(array_filter($roomRows, fn ($room) => ($room['status'] ?? 'Aktif') === 'Aktif' && ($segment === 'semua' || ($room['tipe'] ?? '') === $segment)));
        if ($segment !== 'semua' && !$scopedRooms) $scopedRooms = array_values(array_filter($roomRows, fn ($room) => ($room['status'] ?? 'Aktif') === 'Aktif'));
        $scopedRoomIds = array_fill_keys(array_map(fn ($room) => (string) ($room['id_kamar'] ?? ''), $scopedRooms), true);
        $rooms = count($scopedRooms);
        $latestMonth = $base['monthly'] ? end($base['monthly'])['month'] : now('Asia/Jakarta')->format('Y-m');
        // Riwayat bulanan tetap mencakup penghuni yang sudah pindah, proyeksi tidak.
        $records['Kontrak_Penghuni'] = array_filter($records['Kontrak_Penghuni'] ?? [],
            fn ($row) => !(($row['data'] ?? $row)['moved_out'] ?? false));
        $activeContracts = [];
        foreach ($records['Kontrak_Penghuni'] ?? [] as $row) {
            $contract = $row['data'] ?? $row;
            $roomId = (string) ($contract['id_kamar'] ?? '');
            if (!isset($scopedRoomIds[$roomId]) || ($contract['tgl_mulai'] ?? '9999') > CarbonImmutable::parse($latestMonth.'-01')->endOfMonth()->format('Y-m-d') || ($contract['tgl_selesai'] ?? '0000') < $latestMonth.'-01') continue;
            if (!isset($activeContracts[$roomId]) || ($contract['tgl_mulai'] ?? '') > ($activeContracts[$roomId]['tgl_mulai'] ?? '')) $activeContracts[$roomId] = $contract;
        }
        $occupied = (float) count($activeContracts);
        $activeRents = array_map(fn ($contract) => (int) ($contract['tarif_per_bulan'] ?? 0), array_values($activeContracts));
        $averageRent = $activeRents ? array_sum($activeRents) / count($activeRents) : (float) $base['average_rent'];
        $increaseAmount = $increaseType === 'nominal' ? $increaseValue : ($averageRent * $increaseValue / 100);
        $increase = $averageRent > 0 ? $increaseAmount / $averageRent : 0.0;
        $increasePercent = $increase * 100;
        $response = $this->responseDelta($records, $increase, $input['response']);
        $fixed = (float) $base['fixed_cost'] * ($base['room_count'] ? $rooms / $base['room_count'] : 0);
        $variable = (float) $base['variable_cost_per_occupied'];
        $newTenantRate = max(0.0, (float) ($base['new_tenants_per_month'] ?? 0) * ($base['room_count'] ? $rooms / $base['room_count'] : 0));
        $renewalRate = (float) ($base['renewal_rate'] ?? config('simulasi.fallback_renewal_rate'));
        $baselineProfit = $occupied * ($averageRent - $variable) - $fixed;
        $contractEnds = $this->contractEndsByMonth($records, $effective, $months, $scopedRoomIds);
        $scenarioVacancy = 0.0;
        $pendingVacancy = [];
        $cumulativeDelta = 0.0;
        $paybackMonth = null;
        $projection = [];

        for ($index = 0; $index < $months; $index++) {
            $month = $effective->addMonths($index);
            $decisions = $mode === 'direct'
                ? ($index === 0 ? $occupied : 0.0)
                : (float) ($contractEnds[$month->format('Y-m')] ?? 0);
            $extraDepartures = max(0.0, $decisions * min(1.0, max(0.0, abs($response['renewal']))));
            $lostNewTenants = $includeNewTenantImpact ? $newTenantRate * min(1.0, max(0.0, abs($response['new_tenant']))) : 0.0;
            $pendingVacancy[] = $extraDepartures + $lostNewTenants;
            $window = max(1, (int) ceil($vacancyMonths));
            $scenarioVacancy = array_sum(array_slice($pendingVacancy, -$window));
            $scenarioVacancy = min($occupied, $scenarioVacancy);
            $remainingOccupied = max(0.0, $occupied - $scenarioVacancy);

            $newRateShare = $mode === 'direct' ? 1.0 : 0.0;
            if ($mode === 'renewal') {
                $decidedByNow = 0.0;
                foreach ($contractEnds as $contractMonth => $count) if ($contractMonth <= $month->format('Y-m')) $decidedByNow += $count;
                $newRateShare = min(1.0, $decidedByNow / max(1.0, $occupied));
            }

            $proposedRate = $averageRent + $increaseAmount * $newRateShare;
            $proposedRate = $this->roundRent($proposedRate, $input['rounding']);
            $baseRevenue = $occupied * $averageRent;
            $scenarioRevenue = $remainingOccupied * $proposedRate;
            $baseProfit = $baseRevenue - $occupied * $variable - $fixed;
            $scenarioProfit = $scenarioRevenue - $remainingOccupied * $variable - $fixed;
            $deltaProfit = $scenarioProfit - $baseProfit;
            $cumulativeDelta += $deltaProfit;
            if ($paybackMonth === null && $cumulativeDelta >= 0) $paybackMonth = $index + 1;

            $projection[] = [
                'month' => $month->format('Y-m'), 'base_occupied' => round($occupied, 2),
                'occupied' => round($remainingOccupied, 2), 'base_revenue' => (int) round($baseRevenue),
                'revenue' => (int) round($scenarioRevenue), 'base_profit' => (int) round($baseProfit),
                'profit' => (int) round($scenarioProfit), 'delta_profit' => (int) round($deltaProfit),
                'cumulative_delta' => (int) round($cumulativeDelta), 'extra_vacancy' => round($scenarioVacancy, 2),
                'new_rate_share' => round($newRateShare, 3), 'proposed_rate' => (int) round($proposedRate),
            ];
        }

        $scopedIncrease = $averageRent > 0 ? $increaseAmount / $averageRent : 0.0;
        $denominator = $averageRent * (1 + $scopedIncrease) - $variable;
        $safeVacancy = $denominator > 0 ? $occupied * $averageRent * $scopedIncrease / $denominator : null;
        $affected = $this->affectedTenants($records, $increase, $increaseAmount, $input, $effective, $scopedRoomIds);
        $sensitivity = [];
        $sensitivityMatrix = [];
        foreach (['rendah', 'basis', 'tinggi'] as $level) {
            $delta = $this->responseDelta($records, $increase, $level);
            $sensitivityBase = [...$base, 'room_count'=>$rooms, 'average_occupied'=>$occupied, 'average_rent'=>$averageRent, 'fixed_cost'=>$fixed, 'variable_cost_per_occupied'=>$variable, 'new_tenants_per_month'=>$newTenantRate];
            $sensitivity[] = ['response' => $level, 'profit_delta' => $this->sensitivityTotal($sensitivityBase, $increase, $months, $mode, $delta, $vacancyMonths)];
        }
        $sensitivityBase = [...$base, 'room_count'=>$rooms, 'average_occupied'=>$occupied, 'average_rent'=>$averageRent, 'fixed_cost'=>$fixed, 'variable_cost_per_occupied'=>$variable, 'new_tenants_per_month'=>$newTenantRate];
        foreach ([0, 3, 5, 7.5, 10, 15, 20] as $percent) {
            $cells = [];
            foreach (['rendah', 'basis', 'tinggi'] as $level) {
                $delta = $this->responseDelta($records, $percent / 100, $level);
                $cells[$level] = $this->sensitivityTotal($sensitivityBase, $percent / 100, $months, $mode, $delta, $vacancyMonths);
            }
            $sensitivityMatrix[] = ['percent'=>$percent, 'values'=>$cells];
        }

        return [
            'projection' => $projection, 'sensitivity' => $sensitivity, 'sensitivity_matrix'=>$sensitivityMatrix, 'affected_tenants' => $affected,
            'safe_extra_vacancy' => $safeVacancy, 'payback_month' => $paybackMonth,
            'response_delta' => $response, 'assumptions' => [
                'source' => 'Data KosKita untuk kamar, kontrak, dan biaya; tabel respons diberi label asumsi',
                'model' => 'Nilai harapan deterministik, bukan simulasi acak', 'increase_type' => $increaseType,
                'increase_value' => $increaseValue, 'increase_percent' => $increasePercent, 'increase_amount_average' => (int) round($increaseAmount),
                'application_mode' => $mode, 'effective_month' => $effective->format('Y-m'), 'horizon_months' => $months,
                'vacancy_months' => $vacancyMonths, 'include_new_tenant_impact' => $includeNewTenantImpact,
                'rounding' => (int) $input['rounding'], 'response' => $input['response'],
                'segment' => $segment === 'semua' ? 'Semua kamar' : 'Kamar '.$segment,
                'segment_fallback' => $segment !== 'semua' && !array_filter($roomRows, fn ($room) => ($room['tipe'] ?? '') === $segment),
            ],
        ];
    }

    private function responseDelta(array $records, float $increase, string $level): array
    {
        $columns = ['rendah' => [1, 4], 'basis' => [2, 5], 'tinggi' => [3, 6]][$level] ?? [2, 5];
        $points = [];
        foreach ($records['Param_Skenario'] ?? [] as $row) {
            $cells = $row['data']['cells'] ?? $row['cells'] ?? [];
            if (isset($cells[0], $cells[$columns[0]], $cells[$columns[1]]) && is_numeric($cells[0])) {
                $points[] = [(float) $cells[0], (float) $cells[$columns[0]], (float) $cells[$columns[1]]];
            }
        }
        usort($points, fn ($a, $b) => $a[0] <=> $b[0]);
        if (!$points) return ['renewal' => 0.0, 'new_tenant' => 0.0];
        if ($increase <= $points[0][0]) return ['renewal' => $points[0][1], 'new_tenant' => $points[0][2]];
        foreach (array_slice($points, 1) as $index => $upper) {
            $lower = $points[$index];
            if ($increase <= $upper[0]) {
                $fraction = ($increase - $lower[0]) / max(0.000001, $upper[0] - $lower[0]);
                return ['renewal' => $lower[1] + ($upper[1] - $lower[1]) * $fraction, 'new_tenant' => $lower[2] + ($upper[2] - $lower[2]) * $fraction];
            }
        }
        $last = end($points);
        return ['renewal' => $last[1], 'new_tenant' => $last[2]];
    }

    private function contractEndsByMonth(array $records, CarbonImmutable $effective, int $months, array $scopedRoomIds): array
    {
        $counts = [];
        $lastMonth = $effective->addMonths($months - 1)->endOfMonth()->format('Y-m-d');
        foreach ($records['Kontrak_Penghuni'] ?? [] as $row) {
            $data = $row['data'] ?? $row;
            if (!isset($scopedRoomIds[(string) ($data['id_kamar'] ?? '')])) continue;
            $end = $data['tgl_selesai'] ?? null;
            if (!$end || !preg_match('/^\d{4}-\d{2}/', (string) $end) || $end < $effective->format('Y-m-d') || $end > $lastMonth) continue;
            $month = substr((string) $end, 0, 7);
            $counts[$month] = ($counts[$month] ?? 0) + 1;
        }
        return $counts;
    }

    private function roundRent(float $amount, int $nearest): float
    {
        return $nearest > 0 ? round($amount / $nearest) * $nearest : round($amount);
    }

    private function affectedTenants(array $records, float $increase, float $increaseAmount, array $input, CarbonImmutable $effective, array $scopedRoomIds): array
    {
        $rooms = [];
        foreach ($records['Kamar'] ?? [] as $row) {
            $data = $row['data'] ?? $row;
            $rooms[(string) ($data['id_kamar'] ?? '')] = $data;
        }
        $affected = [];
        foreach ($records['Kontrak_Penghuni'] ?? [] as $row) {
            $data = $row['data'] ?? $row;
            $start = (string) ($data['tgl_mulai'] ?? '');
            $end = (string) ($data['tgl_selesai'] ?? '');
            if (!$start || !$end || $end < $effective->format('Y-m-d')) continue;
            $room = $rooms[(string) ($data['id_kamar'] ?? '')] ?? [];
            $roomId = (string) ($data['id_kamar'] ?? '');
            if (!isset($scopedRoomIds[$roomId])) continue;
            if (($input['application_mode'] ?? 'renewal') === 'renewal') {
                $applyMonth = CarbonImmutable::parse($end)->startOfMonth()->max($effective)->format('Y-m');
            } else $applyMonth = $effective->format('Y-m');
            $current = (int) ($data['tarif_per_bulan'] ?? $room['tarif_normal_per_bulan'] ?? 0);
            $newRent = ($input['increase_type'] ?? 'percent') === 'nominal'
                ? $current + (float) $input['increase']
                : $current * (1 + $increase);
            $affected[] = ['tenant_id' => $data['nama_penghuni'] ?? $data['id_penghuni'] ?? '—', 'room_id' => $room['nama'] ?? $room['name'] ?? $roomId, 'rent' => $current,
                'new_rent' => (int) $this->roundRent($newRent, (int) ($input['rounding'] ?? 0)),
                'synthetic' => $data['synthetic'] ?? false, 'estimated_end' => $data['estimated_end'] ?? false,
                'contract_ends' => $end, 'effective_month' => $applyMonth];
        }
        return $affected;
    }

    private function sensitivityTotal(array $base, float $increase, int $months, string $mode, array $delta, float $vacancyMonths): int
    {
        $occupied = (float) $base['average_occupied']; $rent = (float) $base['average_rent'];
        $variable = (float) $base['variable_cost_per_occupied']; $fixed = (float) $base['fixed_cost'];
        $newRentals = (float) ($base['new_tenants_per_month'] ?? 0);
        $baselineProfit = $occupied * ($rent - $variable) - $fixed; $total = 0.0;
        $perMonthLoss = min($occupied, $occupied * abs($delta['renewal']) + $newRentals * abs($delta['new_tenant'])) * min(1.0, $vacancyMonths / max(1, $months));
        for ($month = 1; $month <= $months; $month++) {
            $share = $mode === 'direct' ? 1 : min(1, $month / max(1, $months));
            $o = max(0, $occupied - $perMonthLoss);
            $profit = $o * ($rent * (1 + $increase * $share) - $variable) - $fixed;
            $total += $profit - $baselineProfit;
        }
        return (int) round($total);
    }
}

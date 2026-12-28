<?php

namespace App\Services\Simulasi;

use App\Models\Room;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OperationalSimulationData
{
    public function records(): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
        $synthetic = [];
        $rooms = Room::orderBy('id')->get()->keyBy('id');
        $roomRows = [];
        $contractRows = [];
        if ($rooms->isEmpty()) {
            [$dataset, $roomRows] = $this->sheet('Kamar', ['whatif', 'sintetis']);
            $roomRows = array_values(array_filter($roomRows, fn ($row) => ($row['data']['status'] ?? '') === 'Aktif'));
            if ($roomRows) {
                $ids = array_column(array_column($roomRows, 'data'), 'id_kamar');
                foreach ($this->rows($dataset->id, 'Kontrak_Penghuni') as $row) {
                    if (!in_array($row['data']['id_kamar'] ?? null, $ids, true)) continue;
                    $row['data']['synthetic'] = true;
                    $contractRows[] = $row;
                }
            } else {
                $roomRows = SyntheticSimulationData::rooms();
            }
            $synthetic['rooms'] = 'kamar';
        } else {
            foreach ($rooms as $room) {
                if (!$room->ac_type) $synthetic['rooms'] = 'tipe kamar';
                $roomRows[] = ['row_number' => $room->id, 'data' => [
                    'id_kamar' => (string) $room->id, 'nama' => $room->name, 'tipe' => $room->ac_type ?: 'Non-AC',
                    'estimated_type' => !$room->ac_type, 'kamar_mandi' => $room->bathroom, 'ukuran_m2' => $room->size_m2, 'lantai' => $room->floor,
                    'tarif_normal_per_bulan' => (int) $room->price, 'status' => 'Aktif',
                ]];
            }
            $contractRows = $this->contracts($rooms, $now, $synthetic);
        }
        // Jangan menambah penghuni fiktif pada kamar kosong jika ada riwayat operasional.
        if (!$contractRows) {
            $contractRows = SyntheticSimulationData::contracts($roomRows, $now);
        }
        if ($contractRows[0]['data']['synthetic'] ?? false) $synthetic['contracts'] = 'kontrak';

        $profile = $this->costProfile($synthetic);
        [$monthly, $variable] = $this->monthlyCosts($contractRows, $profile, $now);

        [$competitorDataset, $competitors] = $this->sheet('Kompetitor_3km', ['kompetitor', 'whatif', 'riil', 'sintetis']);
        $competitors = array_values(array_filter($competitors, fn ($row) => (int) ($row['data']['harga_bulanan'] ?? 0) > 0));
        if (!$competitors) {
            $competitorDataset = null;
            $competitors = [['data' => ['harga_bulanan' => 1300000]]];
        }
        if (!$competitorDataset || $competitorDataset->source === 'sintetis') $synthetic['competitors'] = 'harga pembanding';

        [$parameterDataset, $parameters] = $this->sheet('Param_Skenario', ['parameter', 'whatif', 'riil', 'sintetis']);
        $points = [];
        foreach ($parameters as $row) {
            $cells = $row['data']['cells'] ?? [];
            if (!is_numeric($cells[0] ?? null)) continue;
            $points[(string) (float) $cells[0]] = $row;
        }
        foreach (SyntheticSimulationData::responses() as $row) {
            $cells = $row['data']['cells'];
            $key = (string) $cells[0];
            foreach ($cells as $column => $value) {
                if (is_numeric($points[$key]['data']['cells'][$column] ?? null)) continue;
                $points[$key]['data']['cells'][$column] = $value;
                $synthetic['response'] = 'respons penghuni';
            }
        }
        if (in_array($parameterDataset?->source, ['sintetis', 'whatif'], true)) $synthetic['response'] = 'respons penghuni';

        $label = $rooms->isEmpty() ? 'Data sintetis untuk kamar dan kontrak' : 'Data operasional KosKita';
        $extra = $rooms->isEmpty() ? array_diff_key($synthetic, ['rooms' => true, 'contracts' => true]) : $synthetic;
        if ($extra) $label .= ' dengan asumsi sintetis untuk '.implode(', ', $extra);

        return [
            'records' => [
                'Kamar' => $roomRows, 'Kontrak_Penghuni' => $contractRows,
                'Biaya_Tetap' => $monthly, 'Biaya_Variabel' => $variable,
                'Kompetitor_3km' => $competitors, 'Param_Skenario' => array_values($points),
            ],
            'profile' => $profile, 'competitor_snapshot' => $competitorDataset, 'parameter_snapshot' => $parameterDataset,
            'history_months' => count($monthly), 'source_label' => $label, 'synthetic' => $synthetic,
        ];
    }

    private function contracts(Collection $rooms, CarbonImmutable $now, array &$synthetic): array
    {
        $tenants = Tenant::operationalSource()->whereNotNull('room_id')->orderBy('started_at')->get()->keyBy('id');
        $contracts = DB::table('tenant_contracts')->where('source', '!=', 'sintetis')
            ->whereNotNull('room_id')->orderBy('started_at')->get();
        $rows = [];
        $covered = [];
        foreach ($contracts as $contract) {
            $room = $rooms->get($contract->room_id);
            if (!$room) continue;
            $tenant = $tenants->get($contract->tenant_id);
            $current = $tenant && $tenant->started_at->toDateString() === $contract->started_at;
            if ($current) $covered[$tenant->id] = true;
            $rows[] = ['row_number' => $contract->id, 'data' => [
                'moved_out' => $tenant?->moved_out_at !== null,
                'id_kontrak' => (string) $contract->id, 'id_kamar' => (string) $room->id,
                'id_penghuni' => (string) ($contract->tenant_id ?? $contract->tenant_code ?? $contract->imported_code ?? ''),
                'nama_penghuni' => $tenant?->name ?? $contract->tenant_code ?? $contract->imported_code ?? null,
                'tgl_mulai' => $contract->started_at,
                'tgl_selesai' => $contract->ends_at ?? ($current ? ($tenant->moved_out_at ?? $tenant->contract_ends_at)?->toDateString() : null),
                'durasi_bln' => $contract->duration_months ?? ($current ? $tenant->contract_duration_months : null),
                'tarif_per_bulan' => (int) $contract->monthly_rent, 'keputusan' => $contract->decision,
                'jenis_kontrak' => $contract->kind, 'tipe_kamar' => $room->ac_type ?: 'Non-AC',
            ]];
        }
        foreach ($tenants as $tenant) {
            $room = $rooms->get($tenant->room_id);
            if (!$room || isset($covered[$tenant->id])) continue;
            $rows[] = ['row_number' => $tenant->id, 'data' => [
                'moved_out' => $tenant->moved_out_at !== null,
                'id_kontrak' => (string) $tenant->id, 'id_kamar' => (string) $room->id,
                'id_penghuni' => (string) $tenant->id, 'nama_penghuni' => $tenant->name,
                'tgl_mulai' => $tenant->started_at->toDateString(),
                'tgl_selesai' => ($tenant->moved_out_at ?? $tenant->contract_ends_at)?->toDateString(),
                'durasi_bln' => $tenant->contract_duration_months,
                'tarif_per_bulan' => (int) ($tenant->monthly_rent ?? $room->price),
                'keputusan' => $tenant->renewal_decision ?? 'Belum diputuskan', 'jenis_kontrak' => 'Baru',
                'tipe_kamar' => $room->ac_type ?: 'Non-AC',
            ]];
        }
        foreach ($rows as &$row) {
            $contract = &$row['data'];
            $start = CarbonImmutable::parse($contract['tgl_mulai']);
            if (!$contract['tgl_selesai']) {
                $duration = (int) ($contract['durasi_bln'] ?: 12);
                $elapsed = max(0, (int) $start->diffInMonths($now, false));
                $end = $start->addMonthsNoOverflow((intdiv($elapsed, $duration) + 1) * $duration)->subDay();
                $contract['tgl_selesai'] = $end->toDateString();
                $contract['durasi_bln'] = $duration;
                $contract['estimated_end'] = true;
                $synthetic['contracts'] = 'jadwal perpanjangan';
            } elseif (!$contract['durasi_bln']) {
                $end = CarbonImmutable::parse($contract['tgl_selesai'])->addDay();
                $contract['durasi_bln'] = max(1, (int) round($start->diffInMonths($end)));
            }
        }

        return $rows;
    }

    private function costProfile(array &$synthetic): object
    {
        $profile = DB::table('sim_cost_profiles')->whereDate('effective_at', '<=', today())
            ->orderByRaw("case when source = 'sintetis' then 1 else 0 end")
            ->orderByDesc('version')->first();
        $profile ??= (object) ['id' => null, 'source' => 'sintetis', 'version' => null, 'effective_at' => null];
        $missing = [];
        $profile->fixed_costs = $this->completeCosts(
            'Biaya_Tetap', $profile->fixed_costs ?? '{}', SyntheticSimulationData::FIXED, $missing
        );
        $profile->variable_costs = $this->completeCosts(
            'Biaya_Variabel', $profile->variable_costs ?? '{}', SyntheticSimulationData::VARIABLE, $missing
        );
        if ($missing || $profile->source === 'sintetis') $synthetic['costs'] = 'biaya';
        $profile->estimated = $missing;

        return $profile;
    }

    private function completeCosts(string $sheet, string $json, array $defaults, array &$missing): string
    {
        $costs = (array) json_decode($json, true);
        $imported = null;
        foreach ($defaults as $key => [$label, $default]) {
            if (is_numeric($costs[$key] ?? null)) continue;
            if ($imported === null) {
                [, $rows] = $this->sheet($sheet, ['whatif', 'sintetis']);
                $imported = collect($rows)->pluck('data')->sortBy('Bulan')->last() ?? [];
            }
            $costs[$key] = is_numeric($imported[$label] ?? null) ? (int) $imported[$label] : $default;
            $missing[] = $label;
        }

        return json_encode($costs);
    }

    private function monthlyCosts(array $contracts, object $profile, CarbonImmutable $now): array
    {
        $fixed = json_decode($profile->fixed_costs, true);
        $variable = json_decode($profile->variable_costs, true);
        $common = $variable['air'] + $variable['laundry'] + $variable['kebersihan'];
        $start = CarbonImmutable::parse(min(array_column(array_column($contracts, 'data'), 'tgl_mulai')))
            ->startOfMonth()->max($now->subMonths(23))->min($now);
        $monthly = $monthlyVariable = [];
        for ($month = $start; $month <= $now; $month = $month->addMonth()) {
            $occupied = [];
            $label = $month->toDateString();
            $end = $month->endOfMonth()->toDateString();
            foreach ($contracts as $row) {
                $contract = $row['data'];
                if ($contract['tgl_mulai'] <= $end && $contract['tgl_selesai'] >= $label) {
                    $occupied[$contract['id_kamar']] = $contract['tipe_kamar'];
                }
            }
            $ac = count(array_filter($occupied, fn ($type) => $type === 'AC'));
            $nonAc = count($occupied) - $ac;
            $cost = $ac * ($variable['listrik_ac'] + $common) + $nonAc * ($variable['listrik_nonac'] + $common);
            $monthly[] = ['data' => ['Bulan' => $label, 'Total biaya tetap' => array_sum($fixed)]];
            $monthlyVariable[] = ['data' => ['Bulan' => $label, 'Terisi AC' => $ac, 'Terisi Non-AC' => $nonAc, 'Total biaya variabel' => $cost]];
        }

        return [$monthly, $monthlyVariable];
    }

    private function sheet(string $name, array $sources): array
    {
        $dataset = DB::table('sim_datasets')->whereIn('source', $sources)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('sim_records')
                ->whereColumn('sim_records.sim_dataset_id', 'sim_datasets.id')->where('sheet', $name))
            ->orderByRaw("case when source in ('kompetitor', 'parameter') then 0 when source = 'sintetis' then 2 else 1 end")
            ->orderByDesc('imported_at')->orderByDesc('id')->first();

        return [$dataset, $dataset ? $this->rows($dataset->id, $name) : []];
    }

    private function rows(int $datasetId, string $name): array
    {
        return DB::table('sim_records')->where('sim_dataset_id', $datasetId)->where('sheet', $name)
            ->orderBy('row_number')->get()->map(fn ($row) => [
                'row_number' => $row->row_number, 'data' => (array) json_decode($row->data, true),
            ])->all();
    }
}

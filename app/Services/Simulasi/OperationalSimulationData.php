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
        $today = CarbonImmutable::today('Asia/Jakarta');
        $now = $today->startOfMonth();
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
            $contractRows = $this->contracts($rooms, $today, $synthetic);
        }
        // Jangan menambah penghuni fiktif pada kamar kosong jika ada riwayat operasional.
        if (!$contractRows && ($rooms->isEmpty() || (!Tenant::exists() && !DB::table('tenant_contracts')->exists()))) {
            $contractRows = SyntheticSimulationData::contracts($roomRows, $now);
        }
        if ($contractRows[0]['data']['synthetic'] ?? false) $synthetic['contracts'] = 'kontrak';

        $profile = $this->costProfile($today, $synthetic);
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
            'cost_source' => match ($profile->source) {
                'input_manual' => 'Profil biaya manual',
                'whatif', 'impor_excel' => 'Asumsi biaya Excel',
                default => 'Biaya sintetis',
            },
            'history_months' => $contractRows ? count($monthly) : 0, 'source_label' => $label, 'synthetic' => $synthetic,
        ];
    }

    private function contracts(Collection $rooms, CarbonImmutable $today, array &$synthetic): array
    {
        $tenants = Tenant::operationalSource()->orderBy('started_at')->get()->keyBy('id');
        // Older Excel imports also wrote anonymous contracts into tenant_contracts.
        $history = DB::table('tenant_contracts')->where('source', 'aplikasi')
            ->whereIn('tenant_id', $tenants->keys())->orderBy('started_at')->orderBy('id')
            ->get()->groupBy('tenant_id');

        $rows = [];
        foreach ($tenants as $tenant) {
            $started = $tenant->started_at->toDateString();
            $entries = $history->get($tenant->id, collect())->keyBy('started_at');
            // A tenant without a contract record still represents an operational stay.
            if (!$entries->has($started)) {
                $entries->put($started, null);
            }
            foreach ($entries as $start => $entry) {
                $current = $start === $started;
                $room = $rooms->get($current ? $tenant->room_id : $entry->room_id);
                if (!$room || $start > $today->toDateString()) {
                    continue;
                }
                $end = $entry?->ends_at ?? ($current ? $tenant->contract_ends_at?->toDateString() : null);
                if ($tenant->moved_out_at) {
                    $end = min($end ?? '9999-12-31', $tenant->moved_out_at->toDateString());
                }
                $duration = $entry?->duration_months ?? ($current ? $tenant->contract_duration_months : null);
                $estimated = $current && !$end;
                if ($estimated) {
                    $duration = (int) ($duration ?: 12);
                    $begin = CarbonImmutable::parse($start);
                    $elapsed = max(0, (int) $begin->diffInMonths($today, false));
                    $end = $begin->addMonthsNoOverflow((intdiv($elapsed, $duration) + 1) * $duration)->subDay()->toDateString();
                    $synthetic['contracts'] = 'jadwal perpanjangan';
                }
                if (!$duration && $end) {
                    $duration = max(1, (int) CarbonImmutable::parse($start)->diffInMonths(CarbonImmutable::parse($end)->addDay()));
                }
                $rows[] = ['row_number' => count($rows) + 1, 'data' => [
                    'id_kontrak' => (string) ($entry?->id ?? 'tenant-'.$tenant->id),
                    'id_penghuni' => (string) $tenant->id, 'nama_penghuni' => $tenant->name,
                    'id_kamar' => (string) $room->id, 'tipe_kamar' => $room->ac_type ?: 'Non-AC',
                    'tgl_mulai' => $start, 'tgl_selesai' => $end ?? '9999-12-31',
                    'durasi_bln' => $duration, 'estimated_end' => $estimated,
                    'tarif_per_bulan' => (int) ($entry?->monthly_rent ?? $tenant->monthly_rent ?? $room->price),
                    'keputusan' => $entry?->decision ?? $tenant->renewal_decision ?? 'Belum diputuskan',
                    'jenis_kontrak' => $entry?->kind ?? 'Baru',
                    'aktif' => $current && !$tenant->moved_out_at,
                ]];
            }
        }

        // Riwayat impor hanya melengkapi periode sebelum catatan operasional tiap kamar.
        $firstStay = collect($rows)->groupBy('data.id_kamar')->map(fn ($stays) => $stays->min('data.tgl_mulai'));
        $imports = DB::table('tenant_contracts')->where('source', 'impor_excel')->whereNull('tenant_id')
            ->whereIn('room_id', $rooms->keys())->where('ends_at', '<', $today->toDateString())
            ->whereColumn('started_at', '<=', 'ends_at')->orderBy('started_at')->get();
        foreach ($imports as $entry) {
            if ($entry->ends_at >= $firstStay->get($entry->room_id, $today->toDateString())) {
                continue;
            }
            $room = $rooms->get($entry->room_id);
            $rows[] = ['row_number' => count($rows) + 1, 'data' => [
                'id_kontrak' => (string) $entry->id, 'id_kamar' => (string) $room->id,
                'tipe_kamar' => $room->ac_type ?: 'Non-AC', 'aktif' => false,
                'tgl_mulai' => $entry->started_at, 'tgl_selesai' => $entry->ends_at,
                'durasi_bln' => $entry->duration_months, 'tarif_per_bulan' => (int) $entry->monthly_rent,
                'keputusan' => $entry->decision, 'jenis_kontrak' => $entry->kind,
            ]];
        }

        return $rows;
    }

    private function costProfile(CarbonImmutable $today, array &$synthetic): object
    {
        $profiles = DB::table('sim_cost_profiles')->whereDate('effective_at', '<=', $today->toDateString())
            ->orderByDesc('version');
        $profile = (clone $profiles)->where('source', 'input_manual')->first()
            ?? $this->workbookCosts($today)
            ?? (clone $profiles)->where('source', 'impor_excel')->first()
            ?? $profiles->where('source', 'sintetis')->first();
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

    private function workbookCosts(CarbonImmutable $today): ?object
    {
        [$dataset, $rows] = $this->sheet('Biaya_Tetap', ['whatif']);
        if (!$dataset) {
            return null;
        }
        $fixed = collect($rows)->pluck('data')->keyBy('Bulan')->sortKeysDesc();
        $variable = collect($this->rows($dataset->id, 'Biaya_Variabel'))->pluck('data')->keyBy('Bulan');
        foreach ($fixed as $date => $f) {
            $v = $variable->get($date);
            if (!$date || !$v || $date > $today->toDateString()) {
                continue;
            }
            return (object) [
                'id' => null, 'source' => 'whatif', 'filename' => $dataset->filename,
                'version' => 'Excel', 'effective_at' => $date,
                'fixed_costs' => json_encode(array_map(fn ($field) => $f[$field[0]] ?? null, SyntheticSimulationData::FIXED)),
                'variable_costs' => json_encode(array_map(fn ($field) => $v[$field[0]] ?? null, SyntheticSimulationData::VARIABLE)),
            ];
        }

        return null;
    }

    private function completeCosts(string $sheet, string $json, array $defaults, array &$missing): string
    {
        $costs = (array) json_decode($json, true);
        $imported = null;
        foreach ($defaults as $key => [$label, $default]) {
            if (is_numeric($costs[$key] ?? null)) continue;
            if ($imported === null) {
                [, $rows] = $this->sheet($sheet, ['whatif', 'sintetis']);
                $imported = collect($rows)->pluck('data')
                    ->where('Bulan', '<=', today('Asia/Jakarta')->toDateString())->sortBy('Bulan')->last() ?? [];
            }
            $costs[$key] = is_numeric($imported[$label] ?? null) ? (int) $imported[$label] : $default;
            $missing[] = $label;
        }

        return json_encode($costs);
    }

    private function monthlyCosts(array $contracts, ?object $profile, CarbonImmutable $today): array
    {
        $fixed = $profile ? json_decode($profile->fixed_costs, true) : [];
        $variable = $profile ? array_map('intval', json_decode($profile->variable_costs, true)) : [];
        $monthlyFixed = array_sum(array_map('intval', $fixed));
        $shared = ($variable['air'] ?? 0) + ($variable['laundry'] ?? 0) + ($variable['kebersihan'] ?? 0);
        $now = $today->startOfMonth();
        $first = collect($contracts)->min('data.tgl_mulai');
        $start = $first ? CarbonImmutable::parse($first, 'Asia/Jakarta')->startOfMonth()->max($now->subMonths(23)) : $now;
        $fixedRows = $variableRows = [];
        for ($month = $start; $month <= $now; $month = $month->addMonth()) {
            $label = $month->toDateString();
            $end = $month->endOfMonth()->toDateString();
            $occupied = [];
            foreach ($contracts as $row) {
                $contract = $row['data'];
                if ($contract['tgl_mulai'] <= $end && $contract['tgl_selesai'] >= $label) {
                    $occupied[$contract['id_kamar']] = $contract['tipe_kamar'];
                }
            }
            $ac = count(array_filter($occupied, fn ($type) => $type === 'AC'));
            $nonAc = count($occupied) - $ac;
            $total = $ac * ($variable['listrik_ac'] ?? 0) + $nonAc * ($variable['listrik_nonac'] ?? 0)
                + count($occupied) * $shared;
            $fixedRows[] = ['row_number' => count($fixedRows) + 2, 'data' => [
                'Bulan' => $label, 'Total biaya tetap' => $monthlyFixed,
                'Gaji penjaga' => $fixed['gaji_penjaga'] ?? 0, 'Wi-Fi' => $fixed['wifi'] ?? 0,
                'Sampah & keamanan' => $fixed['sampah_keamanan'] ?? 0, 'Listrik area umum' => $fixed['listrik_umum'] ?? 0,
                'Cadangan PBB & perawatan' => $fixed['cadangan_perawatan'] ?? 0,
            ]];
            $variableRows[] = ['row_number' => count($variableRows) + 2, 'data' => [
                'Bulan' => $label, 'Terisi AC' => $ac, 'Terisi Non-AC' => $nonAc, 'Total biaya variabel' => $total,
            ]];
        }

        return [$fixedRows, $variableRows];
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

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
        $rooms = Room::orderBy('id')->get()->keyBy('id');
        $roomRows = $rooms->values()->map(fn ($room) => ['row_number' => $room->id, 'data' => [
            'id_kamar' => (string) $room->id, 'nama' => $room->name, 'tipe' => $room->ac_type ?? '',
            'kamar_mandi' => $room->bathroom ?? '', 'ukuran_m2' => $room->size_m2 ?? 0,
            'lantai' => $room->floor ?? 0, 'tarif_normal_per_bulan' => $room->price, 'status' => 'Aktif',
        ]])->all();
        $contracts = $this->contracts($rooms, $today);
        $profile = $this->costProfile($today);
        [$fixed, $variable] = $this->monthlyCosts($contracts, $profile, $today);

        $competitor = $this->latestDataset('Kompetitor_3km', ['kompetitor', 'whatif', 'riil']);
        $parameters = $this->latestDataset('Param_Skenario', ['parameter', 'whatif', 'riil']);

        return [
            'records' => [
                'Kamar' => $roomRows, 'Kontrak_Penghuni' => $contracts,
                'Biaya_Tetap' => $fixed, 'Biaya_Variabel' => $variable,
                'Kompetitor_3km' => $this->sheet($competitor, 'Kompetitor_3km'),
                'Param_Skenario' => $this->sheet($parameters, 'Param_Skenario'),
            ],
            'profile' => $profile,
            'cost_source' => match ($profile?->source) {
                'input_manual' => 'Profil biaya manual',
                'whatif', 'impor_excel' => 'Asumsi biaya Excel',
                default => 'Biaya belum diisi',
            },
            'competitor_snapshot' => $competitor, 'parameter_snapshot' => $parameters,
            'history_months' => $contracts ? count($fixed) : 0,
        ];
    }

    private function contracts(Collection $rooms, CarbonImmutable $today): array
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
                if (!$duration && $end) {
                    $duration = max(1, (int) CarbonImmutable::parse($start)->diffInMonths(CarbonImmutable::parse($end)->addDay()));
                }
                $rows[] = ['row_number' => count($rows) + 1, 'data' => [
                    'id_kontrak' => (string) ($entry?->id ?? 'tenant-'.$tenant->id),
                    'id_penghuni' => (string) $tenant->id, 'nama_penghuni' => $tenant->name,
                    'id_kamar' => (string) $room->id, 'tipe_kamar' => $room->ac_type,
                    'tgl_mulai' => $start, 'tgl_selesai' => $end ?? '9999-12-31',
                    'durasi_bln' => $duration,
                    'tarif_per_bulan' => (int) ($entry?->monthly_rent ?? $tenant->monthly_rent ?? $room->price),
                    'keputusan' => $entry?->decision ?? $tenant->renewal_decision ?? 'Belum diputuskan',
                    'jenis_kontrak' => $entry?->kind ?? 'Baru',
                    'aktif' => $current && !$tenant->moved_out_at,
                ]];
            }
        }

        return $rows;
    }

    private function latestDataset(string $sheet, array $sources): ?object
    {
        return DB::table('sim_datasets')->whereIn('source', $sources)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('sim_records')
                ->whereColumn('sim_records.sim_dataset_id', 'sim_datasets.id')->where('sheet', $sheet))
            ->orderByDesc('imported_at')->orderByDesc('id')->first();
    }

    private function sheet(?object $dataset, string $sheet): array
    {
        if (!$dataset) {
            return [];
        }

        return DB::table('sim_records')->where('sim_dataset_id', $dataset->id)->where('sheet', $sheet)
            ->orderBy('row_number')->get()->map(fn ($row) => [
                'row_number' => $row->row_number, 'data' => json_decode($row->data, true),
            ])->all();
    }

    private function costProfile(CarbonImmutable $today): ?object
    {
        $profiles = DB::table('sim_cost_profiles')->whereDate('effective_at', '<=', $today->toDateString())
            ->orderByDesc('version');
        $manual = (clone $profiles)->where('source', 'input_manual')->first();
        if ($manual) {
            return $manual;
        }

        $dataset = $this->latestDataset('Biaya_Tetap', ['whatif']);
        $fixed = collect($this->sheet($dataset, 'Biaya_Tetap'))->pluck('data')->keyBy('Bulan')->sortKeysDesc();
        $variable = collect($this->sheet($dataset, 'Biaya_Variabel'))->pluck('data')->keyBy('Bulan');
        foreach ($fixed as $date => $f) {
            $v = $variable->get($date);
            if (!$v || $date > $today->toDateString()) {
                continue;
            }
            return (object) [
                'id' => null, 'source' => 'whatif', 'filename' => $dataset->filename,
                'version' => 'Excel', 'effective_at' => $date,
                'fixed_costs' => json_encode([
                    'gaji_penjaga' => $f['Gaji penjaga'], 'wifi' => $f['Wi-Fi'],
                    'sampah_keamanan' => $f['Sampah & keamanan'], 'listrik_umum' => $f['Listrik area umum'],
                    'cadangan_perawatan' => $f['Cadangan PBB & perawatan'],
                ]),
                'variable_costs' => json_encode([
                    'listrik_ac' => $v['Listrik / kamar AC'], 'listrik_nonac' => $v['Listrik / kamar Non-AC'],
                    'air' => $v['Air / kamar'], 'laundry' => $v['Laundry sprei / kamar'],
                    'kebersihan' => $v['Kebersihan / kamar'],
                ]),
            ];
        }

        return $profiles->where('source', 'impor_excel')->first();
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
}

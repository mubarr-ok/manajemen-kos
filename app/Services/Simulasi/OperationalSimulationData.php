<?php

namespace App\Services\Simulasi;

use App\Models\Room;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class OperationalSimulationData
{
    /** Returns the latest imported simulation workbook without touching operational records. */
    public function latestWhatIfDataset(): ?array
    {
        $dataset = DB::table('sim_datasets')->where('source', 'whatif')->orderByDesc('imported_at')->first();
        if (!$dataset) return null;

        $records = [];
        foreach (DB::table('sim_records')->where('sim_dataset_id', $dataset->id)->orderBy('sheet')->orderBy('row_number')->get() as $row) {
            $records[$row->sheet][] = ['row_number' => $row->row_number, 'data' => (array) json_decode($row->data, true)];
        }
        $hasCosts = !empty($records['Biaya_Tetap']) && !empty($records['Biaya_Variabel']);
        $latestCostMonth = collect($records['Biaya_Tetap'] ?? [])->map(fn ($row) => (string) ($row['data']['Bulan'] ?? ''))->max();
        $profile = $hasCosts ? (object) ['version' => 'Excel', 'effective_at' => $latestCostMonth ?: now('Asia/Jakarta')->toDateString()] : null;

        return [
            'dataset' => $dataset,
            'records' => $records,
            'profile' => $profile,
            'history_months' => count($records['Biaya_Tetap'] ?? []),
            'competitor_snapshot' => !empty($records['Kompetitor_3km']) ? $dataset : null,
            'parameter_snapshot' => !empty($records['Param_Skenario']) ? $dataset : null,
            'warnings' => json_decode($dataset->warnings ?: '[]', true) ?: [],
        ];
    }

    public function records(): array
    {
        $rooms = Room::query()->orderBy('id')->get();
        $tenants = Tenant::where('source', '!=', 'sintetis')->with('room')->orderBy('started_at')->get();
        $tenantNames = $tenants->keyBy('id')->map(fn ($tenant) => $tenant->name);
        $contracts = DB::table('tenant_contracts')->where('source', '!=', 'sintetis')->orderBy('started_at')->get();
        $now = CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
        $first = $tenants->min('started_at');
        $start = $first ? CarbonImmutable::parse($first)->startOfMonth() : $now;
        if ($start->lt($now->subMonths(23))) $start = $now->subMonths(23);

        $roomRows = $rooms->map(fn ($room) => ['row_number'=>$room->id, 'data'=>[
            'id_kamar'=>(string)$room->id, 'nama'=>$room->name, 'tipe'=>$room->ac_type ?? '', 'kamar_mandi'=>$room->bathroom ?? '',
            'ukuran_m2'=>$room->size_m2 ?? 0, 'lantai'=>$room->floor ?? 0,
            'tarif_normal_per_bulan'=>(int)$room->price, 'status'=>'Aktif',
        ]])->all();

        $contractRows = [];
        $coveredTenants=[];
        if ($contracts->isNotEmpty()) {
            foreach ($contracts as $contract) {
                if(!$contract->room_id)continue;
                if ($contract->tenant_id !== null) $coveredTenants[$contract->tenant_id]=true;
                $contractRows[] = ['row_number'=>$contract->id,'data'=>[
                    'id_kontrak'=>(string)$contract->id,'id_kamar'=>(string)$contract->room_id,
                    'id_penghuni'=>(string)($contract->tenant_id ?? $contract->tenant_code ?? $contract->imported_code),'nama_penghuni'=>$tenantNames[$contract->tenant_id] ?? ($contract->tenant_code ?? $contract->imported_code),'tgl_mulai'=>$contract->started_at,
                    'tgl_selesai'=>$contract->ends_at ?? '9999-12-31','durasi_bln'=>$contract->duration_months ?? 12,
                    'tarif_per_bulan'=>(int)$contract->monthly_rent,'keputusan'=>$contract->decision,
                    'jenis_kontrak'=>$contract->kind,'tipe_kamar'=>$rooms->firstWhere('id',(int)$contract->room_id)?->ac_type ?? '',
                ]];
            }
        }
        foreach ($tenants as $tenant) {
                if(isset($coveredTenants[$tenant->id]))continue;
                $end = $tenant->contract_ends_at?->format('Y-m-d') ?? $tenant->moved_out_at?->format('Y-m-d') ?? '9999-12-31';
                $duration = $tenant->contract_duration_months;
                if (!$duration && $tenant->contract_ends_at) $duration = max(1, (int)CarbonImmutable::parse($tenant->started_at)->diffInMonths($tenant->contract_ends_at));
                $contractRows[] = ['row_number'=>$tenant->id,'data'=>[
                    'id_kontrak'=>(string)$tenant->id,'id_kamar'=>(string)$tenant->room_id,'id_penghuni'=>(string)$tenant->id,'nama_penghuni'=>$tenant->name,
                    'tgl_mulai'=>$tenant->started_at->format('Y-m-d'),'tgl_selesai'=>$end,'durasi_bln'=>$duration ?? 12,
                    'tarif_per_bulan'=>(int)($tenant->monthly_rent ?? $tenant->room?->price ?? 0),
                    'keputusan'=>$tenant->renewal_decision ?? 'Belum diputuskan','jenis_kontrak'=>'Baru',
                    'tipe_kamar'=>$tenant->room?->ac_type ?? '',
                ]];
        }

        $profile = DB::table('sim_cost_profiles')->whereDate('effective_at','<=',$now->toDateString())->orderByDesc('version')->first();
        $competitorDataset = DB::table('sim_datasets')->whereIn('source', ['kompetitor', 'whatif', 'riil'])
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('sim_records')->whereColumn('sim_records.sim_dataset_id', 'sim_datasets.id')->where('sheet', 'Kompetitor_3km'))
            ->orderByDesc('imported_at')->first();
        $competitors = $competitorDataset
            ? DB::table('sim_records')->where('sim_dataset_id', $competitorDataset->id)->where('sheet', 'Kompetitor_3km')->orderBy('row_number')->get()->map(fn ($row) => ['row_number' => $row->row_number, 'data' => (array) json_decode($row->data, true)])->all()
            : [];
        $parameterDataset = DB::table('sim_datasets')->whereIn('source', ['parameter', 'whatif', 'riil'])
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('sim_records')->whereColumn('sim_records.sim_dataset_id', 'sim_datasets.id')->where('sheet', 'Param_Skenario'))
            ->orderByDesc('imported_at')->first();
        $scenarioParameters = $parameterDataset
            ? DB::table('sim_records')->where('sim_dataset_id', $parameterDataset->id)->where('sheet', 'Param_Skenario')->orderBy('row_number')->get()->map(fn ($row) => ['row_number' => $row->row_number, 'data' => (array) json_decode($row->data, true)])->all()
            : [];
        $fixed = $profile ? (array)json_decode($profile->fixed_costs, true) : [];
        $variable = $profile ? (array)json_decode($profile->variable_costs, true) : [];
        $monthlyFixed = array_sum(array_map('intval', $fixed));
        $monthly = [];
        for ($month = $start; $month <= $now; $month = $month->addMonth()) {
            $occupied = $nonAc = $ac = 0;
            foreach ($contractRows as $row) {
                $contract = $row['data'];
                if ($contract['tgl_mulai'] <= $month->endOfMonth()->format('Y-m-d') && $contract['tgl_selesai'] >= $month->startOfMonth()->format('Y-m-d')) {
                    $occupied++;
                    if (($contract['tipe_kamar'] ?? '') === 'AC') $ac++; else $nonAc++;
                }
            }
            $variableCost = $ac * ((int)($variable['listrik_ac'] ?? 0) + (int)($variable['air'] ?? 0) + (int)($variable['laundry'] ?? 0) + (int)($variable['kebersihan'] ?? 0))
                + $nonAc * ((int)($variable['listrik_nonac'] ?? 0) + (int)($variable['air'] ?? 0) + (int)($variable['laundry'] ?? 0) + (int)($variable['kebersihan'] ?? 0));
            $label = $month->format('Y-m-d');
            $monthly[] = ['row_number'=>count($monthly)+2,'data'=>['Bulan'=>$label,'Total biaya tetap'=>$monthlyFixed,'Gaji penjaga'=>(int)($fixed['gaji_penjaga']??0),'Wi-Fi'=>(int)($fixed['wifi']??0),'Sampah & keamanan'=>(int)($fixed['sampah_keamanan']??0),'Listrik area umum'=>(int)($fixed['listrik_umum']??0),'Cadangan PBB & perawatan'=>(int)($fixed['cadangan_perawatan']??0)]];
            $monthlyVariable[] = ['row_number'=>count($monthlyVariable ?? [])+2,'data'=>['Bulan'=>$label,'Terisi AC'=>$ac,'Terisi Non-AC'=>$nonAc,'Total biaya variabel'=>$variableCost]];
        }

        $warnings = [];
        if (!$rooms->count()) $warnings[] = 'Tambahkan kamar agar simulasi dapat menghitung kapasitas kos.';
        if ($rooms->contains(fn ($room) => !$room->ac_type || !$room->bathroom)) $warnings[] = 'Lengkapi tipe AC dan kamar mandi pada data kamar.';
        if (!$profile) $warnings[] = 'Profil biaya belum diisi; laba dan titik impas belum dapat dipercaya.';
        if ($contracts->isEmpty() && $tenants->count()) $warnings[] = 'Data awal kontrak penghuni masih terbatas; keputusan perpanjangan historis belum tercatat.';

        return ['records'=>['Kamar'=>$roomRows,'Kontrak_Penghuni'=>$contractRows,'Biaya_Tetap'=>$monthly,'Biaya_Variabel'=>$monthlyVariable ?? [],'Kompetitor_3km'=>$competitors,'Param_Skenario'=>$scenarioParameters], 'warnings'=>$warnings, 'profile'=>$profile, 'competitor_snapshot'=>$competitorDataset, 'parameter_snapshot'=>$parameterDataset, 'history_months'=>count($monthly)];
    }
}

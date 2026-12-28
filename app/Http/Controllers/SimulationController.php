<?php

namespace App\Http\Controllers;

use App\Services\Simulasi\SimulationEngine;
use App\Services\Simulasi\OperationalSimulationData;
use App\Services\Simulasi\ScenarioXlsxExport;
use App\Services\Simulasi\ImportCompetitors;
use App\Services\Simulasi\RentIncreaseWhatIf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimulationController extends Controller
{
    public function index(Request $request, SimulationEngine $engine, OperationalSimulationData $operational, RentIncreaseWhatIf $whatIf): View
    {
        $data = $operational->records();
        $records = $data['records'];
        $visibleScenarios = config('simulasi.visible_scenarios', ['increase']);
        $saved = DB::table('sim_scenarios')->whereNull('sim_dataset_id')->whereIn('type', $visibleScenarios)->latest()->limit(30)->get();
        $reopened=$saved->firstWhere('id',(int)$request->query('saved_scenario'));
        $reopenedParameters=$reopened?json_decode($reopened->parameters,true):null;
        $period = (int) $request->query('period', $reopenedParameters['period']??12);
        abort_unless(in_array($period, [3,6,12,24], true), 404);
        $baseline = $engine->baseline($records, $period);
        $scenario = $request->query('scenario', $reopenedParameters['scenario']??'increase');
        if (!in_array($scenario, $visibleScenarios, true)) $scenario = 'increase';
        $renovationDefaults=$engine->renovationDefaults($records,$request->query('package','kosmetik'));
        $renovationOptions=[];foreach(array_keys(config('simulasi.renovation')) as $package)$renovationOptions[$package]=$engine->renovationDefaults($records,$package);
        $compare = collect($request->query('compare', []))->take(3)->map(fn ($id) => $saved->firstWhere('id', (int) $id))->filter();
        $readiness = $this->readiness($data);
        $competitorSnapshot = $data['competitor_snapshot'];
        $parameterSnapshot = $data['parameter_snapshot'];
        $profile = $data['profile'];
        if (!$reopened) {
            $parameters = ['scenario'=>'increase','period'=>$period,'increase_type'=>'percent','increase'=>10,
                'effective_month'=>now('Asia/Jakarta')->format('Y-m'),'application_mode'=>'renewal','horizon'=>12,
                'vacancy_months'=>1,'rounding'=>0,'include_new_tenant_impact'=>'1','response'=>'basis','segment'=>'semua'];
            $submittedParameters = $request->session()->get('simulation_parameters');
            if (is_array($submittedParameters)
                && ($submittedParameters['scenario'] ?? null) === $scenario
                && (int) ($submittedParameters['period'] ?? 0) === $period) {
                $parameters = array_merge($parameters, $submittedParameters);
            }
        } else {
            $parameters = array_merge([
                'scenario'=>'increase', 'period'=>$period, 'increase_type'=>'percent', 'increase'=>5,
                'effective_month'=>now('Asia/Jakarta')->format('Y-m'), 'application_mode'=>'renewal',
                'horizon'=>12, 'vacancy_months'=>1, 'rounding'=>0,
                'include_new_tenant_impact'=>'1', 'response'=>'basis',
            ], $reopenedParameters ?? []);
        }
        $result = $this->project($whatIf, $baseline, $data, $parameters);
        $result['confidence'] = $readiness['confidence'];
        $costSource = $data['cost_source'];
        return view('simulations.index', compact('records','period','baseline','scenario','saved','compare','renovationDefaults','renovationOptions','readiness','profile','competitorSnapshot','parameterSnapshot','result','parameters','costSource'));
    }

    public function calculate(Request $request, SimulationEngine $engine, OperationalSimulationData $operational)
    {
        $validated = $request->validate([
            'scenario'=>['required',Rule::in(config('simulasi.visible_scenarios', ['increase']))], 'period'=>['required','integer',Rule::in([3,6,12,24])],
            'increase_type'=>['required',Rule::in(['percent','nominal'])], 'increase'=>['required','numeric','min:0'],
            'effective_month'=>['required','date_format:Y-m','after_or_equal:'.now('Asia/Jakarta')->format('Y-m')],
            'application_mode'=>['required',Rule::in(['renewal','direct'])],
            'horizon'=>['required','integer',Rule::in([3,6,12,24])],
            'vacancy_months'=>['required','numeric','between:0,24'],
            'rounding'=>['required','integer',Rule::in([0,5000,10000])],
            'include_new_tenant_impact'=>['required',Rule::in(['0','1'])],
            'occupancy_drop'=>['nullable','numeric','between:0,100'], 'fixed_increase'=>['nullable','numeric','between:0,300'],
            'variable_increase'=>['nullable','numeric','between:0,300'],
            'segment'=>['nullable',Rule::in(['semua','AC','Non-AC'])], 'response'=>['nullable',Rule::in(['rendah','basis','tinggi'])],
            'package'=>['nullable',Rule::in(['kosmetik','sedang','berat','tambah_ac','tambah_kamar_mandi'])],
            'discount_rate'=>['nullable','numeric','between:0,100'], 'seed'=>['nullable','integer','min:1','max:2147483647'],
            'room_id'=>['required_if:scenario,renovation','nullable','string','max:80'],
            'cost_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'vacancy_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'premium_min'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_mode'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_max'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],
        ], [], ['occupancy_drop'=>'penurunan jumlah kamar terisi','fixed_increase'=>'kenaikan biaya tetap','variable_increase'=>'kenaikan biaya per kamar','increase'=>'kenaikan tarif','discount_rate'=>'perkiraan kenaikan nilai uang per tahun']);
        $data=$operational->records(); $records=$data['records'];
        $base=$engine->baseline($records,(int) $validated['period']);
        $this->validateIncreaseValue($validated, $base);
        return redirect()->route('simulations.index', [
            'scenario' => $validated['scenario'],
            'period' => $validated['period'],
        ])->with('simulation_parameters', $validated);
    }

    public function competitorTemplate()
    {
        return response("nama_kos,harga_bulanan,ada_ac,jarak_km\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=template-kompetitor-koskita.csv',
        ]);
    }

    public function importCompetitors(Request $request, ImportCompetitors $importer)
    {
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120']]);
        try {
            $result = $importer->import($validated['file']->getRealPath(), $validated['file']->getClientOriginalExtension());
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()])->withInput();
        }
        $message = $result['unchanged']
            ? 'File kos pembanding ini sudah pernah diimpor; tidak ada data baru.'
            : $result['count'].' data kos pembanding berhasil diimpor.';
        return redirect()->route('simulations.index')->with('status', $message);
    }

    public function save(Request $request, SimulationEngine $engine, OperationalSimulationData $operational, RentIncreaseWhatIf $whatIf)
    {
        $data=$request->validate([
            'name'=>['required','string','max:120'],'scenario'=>['required',Rule::in(config('simulasi.visible_scenarios', ['increase']))],
            'period'=>['required','integer',Rule::in([3,6,12,24])],
            'increase_type'=>['required',Rule::in(['percent','nominal'])], 'increase'=>['required','numeric','min:0'],
            'effective_month'=>['required','date_format:Y-m','after_or_equal:'.now('Asia/Jakarta')->format('Y-m')],
            'application_mode'=>['required',Rule::in(['renewal','direct'])],
            'horizon'=>['required','integer',Rule::in([3,6,12,24])],
            'vacancy_months'=>['required','numeric','between:0,24'],
            'rounding'=>['required','integer',Rule::in([0,5000,10000])],
            'include_new_tenant_impact'=>['required',Rule::in(['0','1'])],
            'response'=>['required',Rule::in(['rendah','basis','tinggi'])],
            'segment'=>['required',Rule::in(['semua','AC','Non-AC'])],
        ]);
        $simulationData=$operational->records(); $records=$simulationData['records'];
        $base=$engine->baseline($records,(int)$data['period']);
        $this->validateIncreaseValue($data, $base);
        $result = $this->project($whatIf, $base, $simulationData, $data);
        DB::table('sim_scenarios')->insert(['sim_dataset_id'=>null,'sim_cost_profile_id'=>$simulationData['profile']?->id,'user_id'=>auth()->id(),'name'=>$data['name'],'type'=>'increase','parameters'=>json_encode($data),'results'=>json_encode($result),'created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('simulations.index', [
            'scenario' => $data['scenario'],
            'period' => $data['period'],
        ])->with('simulation_parameters', $data)->with('status', 'Skenario disimpan.');
    }

    private function project(RentIncreaseWhatIf $whatIf, array $baseline, array $data, array $parameters): array
    {
        $result = $whatIf->calculate($baseline, $data['records'], $parameters);
        $result['profit_available'] = (bool) $data['profile'];
        $result['assumptions']['source'] = $data['source_label'];
        $result['assumptions']['synthetic'] = $data['synthetic'];
        $result['assumptions']['cost_source'] = $data['cost_source'];
        $result['assumptions']['cost_file'] = $data['profile']->filename ?? null;
        $result['assumptions']['competitor_file'] = $data['competitor_snapshot']?->filename;
        $result['assumptions']['response_file'] = $data['parameter_snapshot']?->filename;

        // Keep cost-dependent estimates out of saved plans and exports when there is no cost basis.
        if (!$result['profit_available']) {
            $result['safe_extra_vacancy'] = $result['payback_month'] = null;
            $result['sensitivity'] = $result['sensitivity_matrix'] = [];
            foreach ($result['projection'] as $index => $month) {
                $result['projection'][$index] = array_diff_key($month, array_flip([
                    'base_profit', 'profit', 'delta_profit', 'cumulative_delta',
                ]));
            }
        }

        return $result;
    }

    public function status(OperationalSimulationData $operational): View
    {
        $data=$operational->records();$readiness=$this->readiness($data);$profile=$data['profile'];
        return view('simulations.status',compact('readiness','profile','data'));
    }

    public function saveCostProfile(Request $request): \Illuminate\Http\RedirectResponse
    {
        $rules = array_fill_keys(['gaji_penjaga','wifi','sampah_keamanan','listrik_umum','cadangan_perawatan','listrik_ac','listrik_nonac','air','laundry','kebersihan'], ['required','integer','min:0','max:1000000000']);
        $rules['effective_at'] = ['required','date'];
        $values = $request->validate($rules, [], ['effective_at'=>'tanggal berlaku']);
        DB::transaction(function () use ($values) {
            $version = (int)DB::table('sim_cost_profiles')->max('version') + 1;
            $fixed = array_intersect_key($values, array_flip(['gaji_penjaga','wifi','sampah_keamanan','listrik_umum','cadangan_perawatan']));
            $variable = array_intersect_key($values, array_flip(['listrik_ac','listrik_nonac','air','laundry','kebersihan']));
            DB::table('sim_cost_profiles')->insert(['version'=>$version,'fixed_costs'=>json_encode($fixed),'variable_costs'=>json_encode($variable),'effective_at'=>$values['effective_at'],'source'=>'input_manual','created_at'=>now(),'updated_at'=>now()]);
        });
        return redirect()->route('simulations.status')->with('status','Rincian biaya baru disimpan. Versi sebelumnya tetap tersimpan.');
    }

    public function exportCsv(int $scenario): StreamedResponse
    {
        return $this->export($scenario,'csv',app(ScenarioXlsxExport::class));
    }

    public function export(int $scenario,string $format,ScenarioXlsxExport $xlsx): StreamedResponse
    {
        $row=DB::table('sim_scenarios')->find($scenario);
        abort_unless($row && in_array($row->type, config('simulasi.visible_scenarios', ['increase']), true), 404);
        $results=json_decode($row->results,true); $name='skenario-'.$row->id.'.csv';
        if($format==='xlsx')return response()->streamDownload(function()use($row,$results,$xlsx){
            $path=tempnam(sys_get_temp_dir(),'koskita-scenario-');
            try{$xlsx->write([['Skenario',$row->name],['Jenis',$row->type],['Dibuat',$row->created_at],[],['Parameter','Nilai'],...array_map(fn($k,$v)=>[$k,is_scalar($v)?$v:json_encode($v,JSON_UNESCAPED_UNICODE)],array_keys(json_decode($row->parameters,true)),json_decode($row->parameters,true)),[],['Hasil','Nilai'],...array_map(fn($k,$v)=>[$k,is_scalar($v)?$v:json_encode($v,JSON_UNESCAPED_UNICODE)],array_keys($results),$results)],$path);readfile($path);}finally{@unlink($path);}
        },'skenario-'.$row->id.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        return response()->streamDownload(function() use($row,$results){
            $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,['Skenario','Jenis','Dibuat'], ';'); fputcsv($out,[$row->name,$row->type,$row->created_at],';');
            fputcsv($out,['Parameter','Nilai'],';'); foreach(json_decode($row->parameters,true) as $k=>$v) fputcsv($out,[$k,is_scalar($v)?$v:json_encode($v,JSON_UNESCAPED_UNICODE)],';');
            fputcsv($out,['Hasil','Nilai'],';'); foreach($results as $k=>$v) fputcsv($out,[$k,is_scalar($v)?$v:json_encode($v,JSON_UNESCAPED_UNICODE)],';'); fclose($out);
        },$name,['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    private function storeScenario(SimulationEngine $engine,array $data,array $records):void
    {
        $base=$engine->baseline($records,(int)$data['period']); $seed=(int)($data['seed']??config('simulasi.default_seed'));
        $result=match($data['scenario']){
            'stress'=>$engine->stress($base,(float)($data['occupancy_drop']??0)/100,(float)($data['fixed_increase']??0)/100,(float)($data['variable_increase']??0)/100),
            'increase'=>$engine->rentIncrease($base,$records,(float)($data['increase']??0)/100,$data['segment']??'semua',$data['response']??'basis',$seed),
            'renovation'=>$engine->renovation($base,$records,$data,$seed,(float)($data['discount_rate']??0)/100),
        };
        $profileId=DB::table('sim_cost_profiles')->whereDate('effective_at','<=',now('Asia/Jakarta')->toDateString())->orderByDesc('version')->value('id');
        $result['assumptions']=['sumber'=>'Aplikasi','versi_profil_biaya'=>$this->currentCostProfileVersion(),...($result['assumptions']??[])];
        DB::table('sim_scenarios')->insert(['sim_dataset_id'=>null,'sim_cost_profile_id'=>$profileId,'user_id'=>auth()->id(),'name'=>$data['name'],'type'=>$data['scenario'],'parameters'=>json_encode($data),'results'=>json_encode($result),'created_at'=>now(),'updated_at'=>now()]);
    }

    private function validateDistributions(array $data):void
    {
        if(($data['scenario']??null)!=='renovation')return;
        foreach([['cost_min','cost_mode','cost_max','biaya'],['vacancy_min','vacancy_mode','vacancy_max','lama kamar kosong'],['premium_min','premium_mode','premium_max','premi tarif']] as [$min,$mode,$max,$label]) {
            if($data[$min]>$data[$mode]||$data[$mode]>$data[$max])throw ValidationException::withMessages([$mode=>"Urutan {$label} harus minimum ≤ modus ≤ maksimum."]);
        }
    }

    private function validateDatasetRoom(array $data,array $records):void
    {
        if(($data['scenario']??null)!=='renovation')return;
        $valid=collect($records['Kamar']??[])->contains(fn($row)=>($row['data']['id_kamar']??null)===$data['room_id']&&($row['data']['status']??'Aktif')==='Aktif');
        if(!$valid)throw ValidationException::withMessages(['room_id'=>'Pilih kamar aktif dari data KosKita.']);
    }

    private function readiness(array $data): array
    {
        $rooms = collect($data['records']['Kamar'] ?? []);
        $contracts = collect($data['records']['Kontrak_Penghuni'] ?? [])->map(fn ($row) => $row['data'] ?? $row);
        $validContracts = $contracts->filter(fn ($contract) => !empty($contract['id_kamar']) && !empty($contract['tgl_mulai']) && !empty($contract['tgl_selesai']))->count();
        $roomComplete = $rooms->reject(fn ($row) => $row['data']['estimated_type'] ?? false)->count();
        $months = (int) ($data['history_months'] ?? 0);
        $profile = $data['profile'];
        $synthetic = $data['synthetic'];
        $estimatedEnds = $contracts->where('estimated_end', true)->count();
        $contractSource = match ($synthetic['contracts'] ?? null) {
            'kontrak' => 'Data sintetis',
            'jadwal perpanjangan' => 'KosKita dan jadwal sintetis',
            default => 'Data operasional KosKita',
        };
        $responsePoints = collect($data['records']['Param_Skenario'] ?? [])
            ->filter(fn ($row) => is_numeric(($row['data'] ?? $row)['cells'][0] ?? null))->count();
        $roomCount = $rooms->count();
        $roomTypesReady = $roomCount > 0 && $roomComplete === $roomCount;
        $groups = [
            [
                'label' => 'Kamar dan tipe',
                'ready' => $roomTypesReady,
                'partial' => $roomComplete > 0,
                'detail' => $roomComplete.' dari '.$roomCount.' kamar memiliki tipe AC atau Non-AC.',
                'source' => match ($synthetic['rooms'] ?? null) {
                    'kamar' => 'Data sintetis',
                    'tipe kamar' => 'KosKita dan tipe sintetis',
                    default => 'Data operasional KosKita',
                },
                'assumption' => isset($synthetic['rooms']),
            ],
            [
                'label' => 'Cakupan baseline bulanan',
                'ready' => $months >= 12,
                'partial' => $months > 0,
                'detail' => $months.' bulan tersedia untuk menghitung kondisi awal.',
                'source' => $contractSource,
                'assumption' => ($synthetic['contracts'] ?? null) === 'kontrak',
            ],
            [
                'label' => 'Data kontrak',
                'ready' => $validContracts > 0 && $validContracts === $contracts->count(),
                'partial' => $validContracts > 0,
                'detail' => $validContracts.' dari '.$contracts->count().' catatan kontrak dapat dihitung.'
                    .($estimatedEnds ? " Ada $estimatedEnds kontrak aktif tanpa tanggal akhir. Jadwal perpanjangan diperkirakan dari durasi sewa atau asumsi 12 bulan." : ''),
                'source' => $contractSource,
                'assumption' => isset($synthetic['contracts']),
            ],
            [
                'label' => 'Respons penghuni',
                'ready' => false,
                'partial' => $responsePoints > 0,
                'assumption' => true,
                'detail' => $responsePoints.' tingkat kenaikan tarif digunakan untuk memperkirakan perubahan jumlah penghuni.',
                'source' => (isset($synthetic['response']) ? 'Asumsi sintetis' : 'Asumsi impor')
                    .($data['parameter_snapshot'] ? ' · '.$data['parameter_snapshot']->filename : ''),
            ],
            [
                'label' => 'Rincian biaya',
                'ready' => true,
                'assumption' => $profile->source !== 'input_manual' || isset($synthetic['costs']),
                'detail' => $profile->effective_at
                    ? ($profile->filename ?? 'Versi '.$profile->version).' · berlaku sejak '.Carbon::parse($profile->effective_at)->translatedFormat('d M Y').'.'
                        .($profile->estimated ? ' Estimasi untuk '.implode(', ', $profile->estimated).'.' : '')
                    : 'Biaya tetap dan biaya per kamar memakai asumsi hingga Anda menyimpan rincian biaya.',
                'source' => $data['cost_source'].($profile->source !== 'sintetis' && $profile->estimated ? ' dan data sintetis' : ''),
            ],
            [
                'label' => 'Harga pembanding',
                'ready' => true,
                'assumption' => isset($synthetic['competitors']),
                'detail' => isset($synthetic['competitors'])
                    ? 'Harga ilustrasi untuk simulasi. Unggah data kos sekitar untuk membandingkan tarif pasar.'
                    : count($data['records']['Kompetitor_3km']).' tarif kos pembanding.',
                'source' => $data['competitor_snapshot']->filename ?? 'Data sintetis',
            ],
        ];

        $confidence = $roomTypesReady && $months >= 12 && $validContracts > 0
            && !array_intersect_key($synthetic, array_flip(['rooms', 'contracts', 'costs'])) ? 'Sedang' : 'Rendah';
        $gaps = [];
        if (!$roomCount) $gaps[] = 'Tambahkan data kamar untuk menghitung kapasitas kos.';
        if ($months < 6) $gaps[] = 'Cakupan baseline kurang dari enam bulan.';
        if ($validContracts === 0) $gaps[] = 'Lengkapi tanggal mulai dan akhir pada data kontrak agar dampak saat perpanjangan dapat dihitung.';
        if (isset($synthetic['rooms'])) $gaps[] = 'Lengkapi data kamar. Jika tipe belum diisi, simulasi mengasumsikan Non-AC.';
        if (($synthetic['contracts'] ?? null) === 'kontrak') $gaps[] = 'Masukkan kontrak penghuni untuk mengganti kontrak sintetis.';
        if ($estimatedEnds) $gaps[] = 'Lengkapi tanggal akhir pada '.$estimatedEnds.' kontrak agar jadwal perpanjangan lebih akurat.';
        if (isset($synthetic['costs'])) $gaps[] = 'Periksa dan simpan rincian biaya untuk mengganti asumsi sintetis.';

        foreach ($groups as &$group) {
            $group['status'] = ($group['assumption'] ?? false)
                ? 'Asumsi'
                : ($group['ready'] ? 'Siap' : ($group['partial'] ? 'Sebagian' : 'Belum'));
        }
        unset($group);

        return [
            'groups' => $groups,
            'synthetic' => $synthetic,
            'confidence' => $confidence,
            'contract_count' => $validContracts,
            'months' => $months,
            'gaps' => array_values(array_unique($gaps)),
        ];
    }

    private function currentCostProfileVersion(): ?int
    {
        return DB::table('sim_cost_profiles')->whereDate('effective_at','<=',now('Asia/Jakarta')->toDateString())->orderByDesc('version')->value('version');
    }

    private function validateIncreaseValue(array $input, array $baseline): void
    {
        $value = (float) $input['increase'];
        $nominal = ($input['increase_type'] ?? 'percent') === 'nominal';
        $maximum = $nominal ? (float) $baseline['average_rent'] * 0.20 : 20.0;
        if ($value > $maximum) {
            throw ValidationException::withMessages(['increase' => $nominal
                ? 'Kenaikan nominal tidak boleh melebihi 20% dari tarif rata-rata.'
                : 'Kenaikan tarif tidak boleh melebihi 20%.']);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Simulasi\SimulationEngine;
use App\Services\Simulasi\OperationalSimulationData;
use App\Services\Simulasi\ScenarioXlsxExport;
use App\Services\Simulasi\ImportCompetitors;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimulationController extends Controller
{
    public function index(Request $request, SimulationEngine $engine, OperationalSimulationData $operational): View
    {
        $data = $operational->records();
        $records = $data['records'];
        $saved = DB::table('sim_scenarios')->whereNull('sim_dataset_id')->latest()->limit(30)->get();
        $reopened=$saved->firstWhere('id',(int)$request->query('saved_scenario'));
        $reopenedParameters=$reopened?json_decode($reopened->parameters,true):null;
        $period = (int) $request->query('period', $reopenedParameters['period']??12);
        abort_unless(in_array($period, [3,6,12,24], true), 404);
        $baseline = $engine->baseline($records, $period);
        $scenario = $request->query('scenario', $reopenedParameters['scenario']??'stress');
        abort_unless(in_array($scenario, ['stress','increase','renovation'], true), 404);
        $renovationDefaults=$engine->renovationDefaults($records,$request->query('package','kosmetik'));
        $renovationOptions=[];foreach(array_keys(config('simulasi.renovation')) as $package)$renovationOptions[$package]=$engine->renovationDefaults($records,$package);
        $compare = collect($request->query('compare', []))->take(3)->map(fn ($id) => $saved->firstWhere('id', (int) $id))->filter();
        $readiness = $this->readiness($data, $baseline);
        $competitorSnapshot = $data['competitor_snapshot'];
        $parameterSnapshot = $data['parameter_snapshot'];
        $profile = $data['profile'];
        $result=$reopened?json_decode($reopened->results,true):null;$parameters=$reopenedParameters;
        return view('simulations.index', compact('records','period','baseline','scenario','saved','compare','renovationDefaults','renovationOptions','readiness','profile','competitorSnapshot','parameterSnapshot','result','parameters'));
    }

    public function calculate(Request $request, SimulationEngine $engine, OperationalSimulationData $operational)
    {
        $validated = $request->validate([
            'scenario'=>['required',Rule::in(['stress','increase','renovation'])], 'period'=>['required','integer',Rule::in([3,6,12,24])],
            'occupancy_drop'=>['nullable','numeric','between:0,100'], 'fixed_increase'=>['nullable','numeric','between:0,300'],
            'variable_increase'=>['nullable','numeric','between:0,300'], 'increase'=>['nullable','numeric','between:0,20'],
            'segment'=>['nullable',Rule::in(['semua','AC','Non-AC'])], 'response'=>['nullable',Rule::in(['rendah','basis','tinggi'])],
            'package'=>['nullable',Rule::in(['kosmetik','sedang','berat','tambah_ac','tambah_kamar_mandi'])],
            'discount_rate'=>['nullable','numeric','between:0,100'], 'seed'=>['nullable','integer','min:1','max:2147483647'],
            'room_id'=>['required_if:scenario,renovation','nullable','string','max:80'],
            'cost_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'vacancy_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'premium_min'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_mode'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_max'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],
        ], [], ['occupancy_drop'=>'penurunan okupansi','fixed_increase'=>'kenaikan biaya tetap','variable_increase'=>'kenaikan biaya variabel','increase'=>'kenaikan tarif','discount_rate'=>'tingkat diskonto']);
        $this->validateDistributions($validated);
        $data=$operational->records(); $records=$data['records'];
        $base=$engine->baseline($records,$validated['period']);
        $this->validateDatasetRoom($validated,$records);
        $seed=(int)($validated['seed']??config('simulasi.default_seed'));
        $result=match($validated['scenario']) {
            'stress'=>$engine->stress($base,((float)($validated['occupancy_drop']??0))/100,((float)($validated['fixed_increase']??0))/100,((float)($validated['variable_increase']??0))/100),
            'increase'=>$engine->rentIncrease($base,$records,(float)($validated['increase']??0)/100,$validated['segment']??'semua',$validated['response']??'basis',$seed),
            'renovation'=>$engine->renovation($base,$records,$validated,$seed,(float)($validated['discount_rate']??0)/100),
        };
        $readiness=$this->readiness($data,$base);$profile=$data['profile'];$competitorSnapshot=$data['competitor_snapshot'];$parameterSnapshot=$data['parameter_snapshot'];
        $result['confidence']=$readiness['confidence'];
        $result['assumptions']=['sumber'=>'Data operasional aplikasi','respons_harga'=>$data['parameter_snapshot']?->filename ? 'Parameter impor: '.$data['parameter_snapshot']->filename.' (asumsi workbook)' : 'Asumsi bawaan aplikasi','keyakinan'=>$readiness['confidence'],...($result['assumptions']??[])];
        return view('simulations.index', ['records'=>$records,'period'=>$validated['period'],'baseline'=>$base,
            'scenario'=>$validated['scenario'],'saved'=>DB::table('sim_scenarios')->whereNull('sim_dataset_id')->latest()->limit(30)->get(),'compare'=>collect(),'renovationDefaults'=>$engine->renovationDefaults($records,$validated['package']??'kosmetik'),
            'readiness'=>$readiness,'profile'=>$profile,'competitorSnapshot'=>$competitorSnapshot,'parameterSnapshot'=>$parameterSnapshot,
            'renovationOptions'=>collect(array_keys(config('simulasi.renovation')))->mapWithKeys(fn($package)=>[$package=>$engine->renovationDefaults($records,$package)])->all(),
            'result'=>$result,'parameters'=>$validated]);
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
            ? 'File kompetitor ini sudah pernah diimpor; tidak ada data baru.'
            : $result['count'].' data kompetitor berhasil diimpor.';
        return redirect()->route('simulations.index')->with('status', $message);
    }

    public function save(Request $request, SimulationEngine $engine, OperationalSimulationData $operational)
    {
        $data=$request->validate([
            'name'=>['required','string','max:120'],'scenario'=>['required',Rule::in(['stress','increase','renovation'])],
            'period'=>['required','integer',Rule::in([3,6,12,24])], 'occupancy_drop'=>['nullable','numeric','between:0,100'],
            'fixed_increase'=>['nullable','numeric','between:0,300'],'variable_increase'=>['nullable','numeric','between:0,300'],
            'increase'=>['nullable','numeric','between:0,20'],'segment'=>['nullable',Rule::in(['semua','AC','Non-AC'])],
            'response'=>['nullable',Rule::in(['rendah','basis','tinggi'])],'package'=>['nullable',Rule::in(['kosmetik','sedang','berat','tambah_ac','tambah_kamar_mandi'])],
            'discount_rate'=>['nullable','numeric','between:0,100'],'seed'=>['nullable','integer','min:1','max:2147483647'],
            'room_id'=>['required_if:scenario,renovation','nullable','string','max:80'],
            'cost_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'vacancy_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'premium_min'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_mode'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_max'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],
        ]);
        $this->validateDistributions($data);
        $records=$operational->records()['records'];
        $this->validateDatasetRoom($data,$records);
        $this->storeScenario($engine,$data,$records);
        return redirect()->route('simulations.index',['scenario'=>$data['scenario']])->with('status','Skenario disimpan.');
    }

    public function status(OperationalSimulationData $operational, SimulationEngine $engine): View
    {
        $data=$operational->records();$baseline=$engine->baseline($data['records'],12);$readiness=$this->readiness($data,$baseline);$profile=$data['profile'];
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
        return redirect()->route('simulations.status')->with('status','Versi profil biaya baru disimpan. Versi sebelumnya tetap tersimpan.');
    }

    public function exportCsv(int $scenario): StreamedResponse
    {
        return $this->export($scenario,'csv',app(ScenarioXlsxExport::class));
    }

    public function export(int $scenario,string $format,ScenarioXlsxExport $xlsx): StreamedResponse
    {
        $row=DB::table('sim_scenarios')->find($scenario); abort_unless($row,404);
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

    private function readiness(array $data, array $baseline): array
    {
        $rooms = collect($data['records']['Kamar'] ?? []);
        $contracts = collect($data['records']['Kontrak_Penghuni'] ?? [])->pluck('data');
        $decided = $contracts->whereIn('keputusan',['Diperpanjang','Tidak diperpanjang'])->count();
        $roomComplete = $rooms->filter(fn($row)=>!empty($row['data']['tipe'])&&!empty($row['data']['kamar_mandi']))->count();
        $months=(int)$data['history_months'];$profile=(bool)$data['profile'];
        $responsePoints=collect($data['records']['Param_Skenario'] ?? [])->filter(fn($row)=>is_numeric($row['data']['cells'][0] ?? null))->count();
        $groups=[
            ['label'=>'Kamar dan tarif','ready'=>$rooms->count()>0&&$roomComplete===$rooms->count(),'partial'=>$roomComplete>0,'detail'=>$roomComplete.' dari '.$rooms->count().' kamar memiliki tipe dan kamar mandi','source'=>'Aplikasi'],
            ['label'=>'Riwayat okupansi','ready'=>$months>=6,'partial'=>$months>0,'detail'=>$months.' bulan dapat dihitung','source'=>'Aplikasi'],
            ['label'=>'Keputusan kontrak','ready'=>$decided>=10,'partial'=>$decided>0,'detail'=>$decided.' keputusan perpanjangan tercatat','source'=>'Aplikasi'],
            ['label'=>'Respons harga','ready'=>false,'partial'=>$responsePoints>0,'detail'=>$responsePoints ? $responsePoints.' titik kenaikan tarif tersedia dari parameter impor; masih berupa asumsi, belum dikalibrasi dari riwayat kos.':'Belum terkalibrasi dari riwayat kenaikan tarif; parameter bawaan digunakan','source'=>$responsePoints ? 'Impor Excel · asumsi' : 'Asumsi bawaan'],
            ['label'=>'Profil biaya','ready'=>$profile,'partial'=>false,'detail'=>$profile?'Profil v'.$data['profile']->version.' · berlaku sejak '.Carbon::parse($data['profile']->effective_at)->translatedFormat('d M Y'):'Belum diisi','source'=>$profile?'Input manual':'Belum ada'],
            ['label'=>'Data kompetitor','ready'=>count($data['records']['Kompetitor_3km'] ?? [])>0,'partial'=>false,'detail'=>count($data['records']['Kompetitor_3km'] ?? []).' listing pada snapshot terakhir','source'=>'Impor data'],
        ];
        $confidence=$months>=12&&$decided>=20?'Tinggi':($months>=6&&$decided>=10?'Sedang':'Rendah');
        $responseCalibrated=false;
        if(!$profile||$roomComplete!==$rooms->count()||!$rooms->count()||!$responseCalibrated)$confidence='Rendah';
        $gaps=[];foreach($groups as $group)if(!$group['ready']&&!in_array($group['label'],['Data kompetitor'],true))$gaps[]=$group['detail'];
        if(!$profile)$gaps[]='Isi profil biaya agar laba dan titik impas dapat dihitung.';
        if($months<6)$gaps[]='Lengkapi riwayat penghuni; data saat ini kurang dari enam bulan.';
        foreach($groups as &$group)$group['status']=$group['ready']?'Siap':($group['partial']?'Sebagian':'Belum');unset($group);
        return ['groups'=>$groups,'confidence'=>$confidence,'decided_contracts'=>$decided,'months'=>$months,'gaps'=>array_values(array_unique($gaps))];
    }

    private function currentCostProfileVersion(): ?int
    {
        return DB::table('sim_cost_profiles')->whereDate('effective_at','<=',now('Asia/Jakarta')->toDateString())->orderByDesc('version')->value('version');
    }
}

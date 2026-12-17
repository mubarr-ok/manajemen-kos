<?php

namespace App\Http\Controllers;

use App\Services\Simulasi\SimulationEngine;
use App\Services\Simulasi\ScenarioXlsxExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimulationController extends Controller
{
    public function index(Request $request, SimulationEngine $engine): View
    {
        $datasets=DB::table('sim_datasets')->orderBy('id')->get();
        $preferred=$datasets->firstWhere('source','riil')??$datasets->first();
        $dataset=$datasets->firstWhere('id',(int)$request->query('dataset_id'))??$preferred;
        $records = $dataset ? $this->records($dataset->id) : [];
        $period = (int) $request->query('period', 12);
        abort_unless(in_array($period, [3,6,12,24], true), 404);
        $baseline = $engine->baseline($records, $period);
        $scenario = $request->query('scenario', 'stress');
        abort_unless(in_array($scenario, ['stress','increase','renovation'], true), 404);
        $renovationDefaults=$engine->renovationDefaults($records,$request->query('package','kosmetik'));
        $renovationOptions=[];foreach(array_keys(config('simulasi.renovation')) as $package)$renovationOptions[$package]=$engine->renovationDefaults($records,$package);
        $saved = $dataset ? DB::table('sim_scenarios')->where('sim_dataset_id',$dataset->id)->latest()->limit(30)->get() : collect();
        $compare = collect($request->query('compare', []))->take(3)->map(fn ($id) => $saved->firstWhere('id', (int) $id))->filter();
        return view('simulations.index', compact('dataset','datasets','records','period','baseline','scenario','saved','compare','renovationDefaults','renovationOptions'));
    }

    public function calculate(Request $request, SimulationEngine $engine)
    {
        $validated = $request->validate([
            'scenario'=>['required',Rule::in(['stress','increase','renovation'])], 'period'=>['required','integer',Rule::in([3,6,12,24])],
            'occupancy_drop'=>['nullable','numeric','between:0,100'], 'fixed_increase'=>['nullable','numeric','between:0,300'],
            'variable_increase'=>['nullable','numeric','between:0,300'], 'increase'=>['nullable','numeric','between:0,20'],
            'segment'=>['nullable',Rule::in(['semua','AC','Non-AC'])], 'response'=>['nullable',Rule::in(['rendah','basis','tinggi'])],
            'package'=>['nullable',Rule::in(['kosmetik','sedang','berat','tambah_ac','tambah_kamar_mandi'])],
            'discount_rate'=>['nullable','numeric','between:0,100'], 'seed'=>['nullable','integer','min:1','max:2147483647'],
            'room_id'=>['required_if:scenario,renovation','nullable','string','max:80'],
            'dataset_id'=>['required','integer','exists:sim_datasets,id'],
            'cost_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'vacancy_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'premium_min'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_mode'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_max'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],
        ], [], ['occupancy_drop'=>'penurunan okupansi','fixed_increase'=>'kenaikan biaya tetap','variable_increase'=>'kenaikan biaya variabel','increase'=>'kenaikan tarif','discount_rate'=>'tingkat diskonto']);
        $this->validateDistributions($validated);
        $dataset=DB::table('sim_datasets')->find($validated['dataset_id']); abort_unless($dataset, 422, 'Impor dataset simulasi terlebih dahulu.');
        $records=$this->records($dataset->id); $base=$engine->baseline($records,$validated['period']);
        $this->validateDatasetRoom($validated,$records);
        $seed=(int)($validated['seed']??config('simulasi.default_seed'));
        $result=match($validated['scenario']) {
            'stress'=>$engine->stress($base,((float)($validated['occupancy_drop']??0))/100,((float)($validated['fixed_increase']??0))/100,((float)($validated['variable_increase']??0))/100),
            'increase'=>$engine->rentIncrease($base,$records,(float)($validated['increase']??0)/100,$validated['segment']??'semua',$validated['response']??'basis',$seed),
            'renovation'=>$engine->renovation($base,$records,$validated,$seed,(float)($validated['discount_rate']??0)/100),
        };
        return view('simulations.index', ['dataset'=>$dataset,'records'=>$records,'period'=>$validated['period'],'baseline'=>$base,
            'scenario'=>$validated['scenario'],'saved'=>DB::table('sim_scenarios')->where('sim_dataset_id',$dataset->id)->latest()->limit(30)->get(),'compare'=>collect(),'renovationDefaults'=>$engine->renovationDefaults($records,$validated['package']??'kosmetik'),
            'datasets'=>DB::table('sim_datasets')->orderBy('id')->get(),
            'renovationOptions'=>collect(array_keys(config('simulasi.renovation')))->mapWithKeys(fn($package)=>[$package=>$engine->renovationDefaults($records,$package)])->all(),
            'result'=>$result,'parameters'=>$validated]);
    }

    public function save(Request $request, SimulationEngine $engine)
    {
        $data=$request->validate([
            'name'=>['required','string','max:120'],'scenario'=>['required',Rule::in(['stress','increase','renovation'])],
            'period'=>['required','integer',Rule::in([3,6,12,24])], 'occupancy_drop'=>['nullable','numeric','between:0,100'],
            'fixed_increase'=>['nullable','numeric','between:0,300'],'variable_increase'=>['nullable','numeric','between:0,300'],
            'increase'=>['nullable','numeric','between:0,20'],'segment'=>['nullable',Rule::in(['semua','AC','Non-AC'])],
            'response'=>['nullable',Rule::in(['rendah','basis','tinggi'])],'package'=>['nullable',Rule::in(['kosmetik','sedang','berat','tambah_ac','tambah_kamar_mandi'])],
            'discount_rate'=>['nullable','numeric','between:0,100'],'seed'=>['nullable','integer','min:1','max:2147483647'],
            'room_id'=>['required_if:scenario,renovation','nullable','string','max:80'],
            'dataset_id'=>['required','integer','exists:sim_datasets,id'],
            'cost_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'cost_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'vacancy_min'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_mode'=>['required_if:scenario,renovation','nullable','integer','min:0'],'vacancy_max'=>['required_if:scenario,renovation','nullable','integer','min:0'],
            'premium_min'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_mode'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],'premium_max'=>['required_if:scenario,renovation','nullable','numeric','between:0,100'],
        ]);
        $this->validateDistributions($data);
        $dataset=DB::table('sim_datasets')->find($data['dataset_id']); abort_unless($dataset,422);
        $this->validateDatasetRoom($data,$this->records($dataset->id));
        $engine->baseline($this->records($dataset->id),(int)$data['period']);
        $this->storeScenario($engine,$dataset->id,$data);
        return redirect()->route('simulations.index',['scenario'=>$data['scenario']])->with('status','Skenario disimpan.');
    }

    public function status(): View
    {
        $datasets=DB::table('sim_datasets')->orderBy('id')->get();
        $dataset=$datasets->firstWhere('id',(int)request('dataset_id'))??($datasets->firstWhere('source','riil')??$datasets->first());
        $counts=$dataset?DB::table('sim_records')->where('sim_dataset_id',$dataset->id)->selectRaw('sheet, count(*) as total')->groupBy('sheet')->get():collect();
        $ranges=$dataset?DB::table('sim_records')->where('sim_dataset_id',$dataset->id)->whereIn('sheet',['Biaya_Tetap','Biaya_Variabel'])->orderBy('row_number')->get():collect();
        $monthRange=$ranges->groupBy('sheet')->map(function($rows){$months=$rows->map(fn($r)=>substr((string)(json_decode($r->data,true)['Bulan']??''),0,7))->filter()->sort()->values();return $months->isEmpty()?null:['start'=>$months->first(),'end'=>$months->last()];});
        return view('simulations.status',compact('dataset','datasets','counts','ranges','monthRange'));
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

    private function records(int $dataset): array
    {
        return DB::table('sim_records')->where('sim_dataset_id',$dataset)->orderBy('row_number')->get()->groupBy('sheet')
            ->map(fn($rows)=>$rows->map(fn($r)=>['row_number'=>$r->row_number,'data'=>json_decode($r->data,true)])->values()->all())->all();
    }

    private function storeScenario(SimulationEngine $engine,int $dataset,array $data):void
    {
        $records=$this->records($dataset); $base=$engine->baseline($records,(int)$data['period']); $seed=(int)($data['seed']??config('simulasi.default_seed'));
        $result=match($data['scenario']){
            'stress'=>$engine->stress($base,(float)($data['occupancy_drop']??0)/100,(float)($data['fixed_increase']??0)/100,(float)($data['variable_increase']??0)/100),
            'increase'=>$engine->rentIncrease($base,$records,(float)($data['increase']??0)/100,$data['segment']??'semua',$data['response']??'basis',$seed),
            'renovation'=>$engine->renovation($base,$records,$data,$seed,(float)($data['discount_rate']??0)/100),
        };
        DB::table('sim_scenarios')->insert(['sim_dataset_id'=>$dataset,'name'=>$data['name'],'type'=>$data['scenario'],'parameters'=>json_encode($data),'results'=>json_encode($result),'created_at'=>now(),'updated_at'=>now()]);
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
        if(!$valid)throw ValidationException::withMessages(['room_id'=>'Pilih kamar aktif dari dataset simulasi.']);
    }
}

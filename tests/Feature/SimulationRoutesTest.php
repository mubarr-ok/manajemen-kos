<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class SimulationRoutesTest extends TestCase
{
    public function test_simulation_page_requires_owner_login(): void
    {
        $this->get('/simulasi')->assertRedirect('/masuk');
    }

    public function test_owner_can_open_and_submit_a_valid_stress_scenario(): void
    {
        Schema::create('users',function(Blueprint $table){$table->id();$table->string('name');$table->string('email');$table->string('password');$table->rememberToken();$table->timestamps();});
        Schema::create('sim_datasets',function(Blueprint $table){$table->id();$table->string('source');$table->string('filename');$table->char('sha256',64);$table->unsignedInteger('row_count');$table->json('warnings')->nullable();$table->timestamp('imported_at');$table->timestamps();$table->unique(['source','sha256']);});
        Schema::create('sim_records',function(Blueprint $table){$table->id();$table->unsignedBigInteger('sim_dataset_id');$table->string('sheet');$table->unsignedInteger('row_number');$table->json('data');$table->unique(['sim_dataset_id','sheet','row_number']);});
        Schema::create('sim_scenarios',function(Blueprint $table){$table->id();$table->unsignedBigInteger('sim_dataset_id')->nullable();$table->string('name');$table->string('type');$table->json('parameters');$table->json('results');$table->timestamps();});
        DB::table('sim_datasets')->insert(['source'=>'sintetis','filename'=>'fixture.xlsx','sha256'=>str_repeat('a',64),'row_count'=>0,'imported_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $owner=User::create(['name'=>'Pemilik','email'=>'owner@example.test','password'=>'secret']);
        $this->actingAs($owner)->get('/simulasi?dataset_id=1')->assertOk()->assertSee('Stress test');
        $this->actingAs($owner)->post('/simulasi/hitung',['scenario'=>'stress','period'=>12,'dataset_id'=>1,'occupancy_drop'=>10,'fixed_increase'=>5,'variable_increase'=>10])->assertOk()->assertSee('Hasil simulasi');
        $this->actingAs($owner)->post('/simulasi/hitung',['scenario'=>'invalid','period'=>48,'dataset_id'=>1])->assertSessionHasErrors(['scenario','period']);
        DB::table('sim_records')->insert(['sim_dataset_id'=>1,'sheet'=>'Kamar','row_number'=>2,'data'=>json_encode(['id_kamar'=>'R01','tipe'=>'AC','status'=>'Aktif','tarif_normal_per_bulan'=>1000000])]);
        $renovation=['scenario'=>'renovation','period'=>12,'dataset_id'=>1,'room_id'=>'R01','package'=>'kosmetik','discount_rate'=>8,'seed'=>41,'cost_min'=>500000,'cost_mode'=>750000,'cost_max'=>1000000,'vacancy_min'=>2,'vacancy_mode'=>5,'vacancy_max'=>10,'premium_min'=>1,'premium_mode'=>3,'premium_max'=>5];
        $this->actingAs($owner)->post('/simulasi/hitung',$renovation)->assertOk()->assertSee('Hasil simulasi');
        $renovation['cost_mode']=400000;
        $this->actingAs($owner)->post('/simulasi/hitung',$renovation)->assertSessionHasErrors('cost_mode');
        $this->actingAs($owner)->get('/simulasi/data?dataset_id=1')->assertOk()->assertSee('Status data simulasi');
        $this->actingAs($owner)->post('/simulasi/simpan',['name'=>'Uji stres','scenario'=>'stress','period'=>12,'dataset_id'=>1,'occupancy_drop'=>10,'fixed_increase'=>0,'variable_increase'=>0])->assertRedirect();
        $scenarioId=DB::table('sim_scenarios')->value('id');
        $this->actingAs($owner)->get('/simulasi/'.$scenarioId.'/ekspor')->assertOk()->assertHeader('content-type','text/csv; charset=UTF-8');
        $this->actingAs($owner)->get('/simulasi/'.$scenarioId.'/ekspor/xlsx')->assertOk()->assertHeader('content-type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

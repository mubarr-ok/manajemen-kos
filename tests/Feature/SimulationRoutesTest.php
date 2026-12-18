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
        Schema::create('rooms',function(Blueprint $table){$table->id();$table->string('name');$table->unsignedBigInteger('price');$table->string('ac_type')->nullable();$table->string('bathroom')->nullable();$table->decimal('size_m2',7,2)->nullable();$table->unsignedSmallInteger('floor')->nullable();$table->text('description')->nullable();$table->timestamps();});
        Schema::create('tenants',function(Blueprint $table){$table->id();$table->unsignedBigInteger('room_id')->nullable();$table->string('room_name')->nullable();$table->string('name');$table->string('phone');$table->string('email')->nullable();$table->date('started_at');$table->date('moved_out_at')->nullable();$table->date('contract_ends_at')->nullable();$table->unsignedTinyInteger('due_day')->default(5);$table->unsignedBigInteger('monthly_rent')->nullable();$table->unsignedSmallInteger('contract_duration_months')->nullable();$table->string('renewal_decision')->nullable();$table->timestamps();});
        Schema::create('tenant_contracts',function(Blueprint $table){$table->id();$table->unsignedBigInteger('tenant_id');$table->unsignedBigInteger('room_id');$table->date('started_at');$table->date('ends_at')->nullable();$table->unsignedSmallInteger('duration_months')->nullable();$table->unsignedBigInteger('monthly_rent');$table->string('decision');$table->string('kind');$table->string('source');$table->timestamps();});
        Schema::create('sim_cost_profiles',function(Blueprint $table){$table->id();$table->unsignedInteger('version');$table->json('fixed_costs');$table->json('variable_costs');$table->date('effective_at');$table->string('source');$table->timestamps();});
        Schema::create('sim_scenarios',function(Blueprint $table){$table->id();$table->unsignedBigInteger('sim_dataset_id')->nullable();$table->unsignedBigInteger('sim_cost_profile_id')->nullable();$table->unsignedBigInteger('user_id')->nullable();$table->string('name');$table->string('type');$table->json('parameters');$table->json('results');$table->timestamps();});
        $owner=User::create(['name'=>'Pemilik','email'=>'owner@example.test','password'=>'secret']);
        $room=DB::table('rooms')->insertGetId(['name'=>'Kamar 01','price'=>1000000,'ac_type'=>'AC','bathroom'=>'Dalam','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($owner)->get('/simulasi')->assertOk()->assertSee('Stress test')->assertSee('Data operasional KosKita');
        $this->actingAs($owner)->post('/simulasi/hitung',['scenario'=>'stress','period'=>12,'occupancy_drop'=>10,'fixed_increase'=>5,'variable_increase'=>10])->assertOk()->assertSee('Hasil simulasi');
        $this->actingAs($owner)->post('/simulasi/hitung',['scenario'=>'invalid','period'=>48])->assertSessionHasErrors(['scenario','period']);
        $tenant=DB::table('tenants')->insertGetId(['room_id'=>$room,'room_name'=>'Kamar 01','name'=>'Penyewa uji','phone'=>'08120000001','started_at'=>'2026-01-01','monthly_rent'=>1000000,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('tenant_contracts')->insert(['tenant_id'=>$tenant,'room_id'=>$room,'started_at'=>'2026-01-01','ends_at'=>'2026-12-31','duration_months'=>12,'monthly_rent'=>1000000,'decision'=>'Belum diputuskan','kind'=>'Baru','source'=>'aplikasi','created_at'=>now(),'updated_at'=>now()]);
        $renovation=['scenario'=>'renovation','period'=>12,'room_id'=>(string)$room,'package'=>'kosmetik','discount_rate'=>8,'seed'=>41,'cost_min'=>500000,'cost_mode'=>750000,'cost_max'=>1000000,'vacancy_min'=>2,'vacancy_mode'=>5,'vacancy_max'=>10,'premium_min'=>1,'premium_mode'=>3,'premium_max'=>5];
        $this->actingAs($owner)->post('/simulasi/hitung',$renovation)->assertOk()->assertSee('Hasil simulasi');
        $renovation['cost_mode']=400000;
        $this->actingAs($owner)->post('/simulasi/hitung',$renovation)->assertSessionHasErrors('cost_mode');
        $this->actingAs($owner)->get('/simulasi/data')->assertOk()->assertSee('Kesiapan data simulasi');
        $this->actingAs($owner)->post('/simulasi/profil-biaya',['gaji_penjaga'=>100000,'wifi'=>100000,'sampah_keamanan'=>10000,'listrik_umum'=>25000,'cadangan_perawatan'=>50000,'listrik_ac'=>100000,'listrik_nonac'=>50000,'air'=>30000,'laundry'=>20000,'kebersihan'=>10000,'effective_at'=>'2026-12-01'])->assertRedirect();
        $this->actingAs($owner)->post('/simulasi/simpan',['name'=>'Uji stres','scenario'=>'stress','period'=>12,'occupancy_drop'=>10,'fixed_increase'=>0,'variable_increase'=>0])->assertRedirect();
        $scenarioId=DB::table('sim_scenarios')->value('id');
        $this->assertSame(1,DB::table('sim_cost_profiles')->count());
        $this->assertNotNull(DB::table('sim_scenarios')->where('id',$scenarioId)->value('sim_cost_profile_id'));
        $this->actingAs($owner)->get('/simulasi?saved_scenario='.$scenarioId)->assertOk()->assertSee('Uji stres')->assertSee('Keyakinan');
        $this->actingAs($owner)->get('/simulasi/'.$scenarioId.'/ekspor')->assertOk()->assertHeader('content-type','text/csv; charset=UTF-8');
        $this->actingAs($owner)->get('/simulasi/'.$scenarioId.'/ekspor/xlsx')->assertOk()->assertHeader('content-type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

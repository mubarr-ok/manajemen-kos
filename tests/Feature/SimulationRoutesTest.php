<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Simulasi\ImportDataset;
use App\Services\Simulasi\OperationalSimulationData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SimulationRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function loginOwner(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 28));
        $this->actingAs(User::create([
            'name' => 'Pemilik', 'email' => 'owner@example.test', 'password' => 'test-password',
        ]));
    }

    public function test_simulation_page_requires_owner_login(): void
    {
        $this->get('/simulasi')->assertRedirect('/masuk');
    }

    public function test_empty_database_uses_synthetic_inputs_without_creating_operational_records(): void
    {
        $this->loginOwner();
        $page = $this->get('/simulasi')->assertOk()->assertSee('Data sintetis')
            ->assertSee('Pembanding sintetis')->assertSee('Kontrak sintetis');
        $this->assertSame(20, $page->viewData('baseline')['room_count']);
        $this->assertSame(15.0, (float) $page->viewData('result')['projection'][0]['base_occupied']);
        $this->assertSame(-0.08, $page->viewData('result')['response_delta']['renewal']);
        $this->get('/simulasi/data')->assertOk()->assertSee('Memakai biaya sintetis')
            ->assertViewHas('readiness', $page->viewData('readiness'));
        $this->assertDatabaseCount('rooms', 0);
        $this->assertDatabaseCount('tenants', 0);
        $this->assertDatabaseCount('tenant_contracts', 0);
        $this->assertDatabaseCount('sim_cost_profiles', 0);
    }

    public function test_operational_rooms_and_contracts_take_priority_over_the_workbook(): void
    {
        $this->loginOwner();
        app(ImportDataset::class)->import(__DIR__.'/../Fixtures/simulasi-minimal.xlsx', false, 'whatif');
        $room = Room::create(['name' => 'A', 'price' => 950000, 'ac_type' => 'AC']);
        Room::create(['name' => 'B', 'price' => 850000, 'ac_type' => 'Non-AC']);
        Tenant::create([
            'room_id' => $room->id, 'name' => 'Penyewa asli', 'phone' => '08120000001',
            'started_at' => '2026-10-01', 'monthly_rent' => 925000,
        ]);
        DB::table('tenant_contracts')->insert([
            'tenant_id' => null, 'room_id' => $room->id, 'started_at' => '2025-01-01',
            'ends_at' => '2025-12-31', 'monthly_rent' => 900000, 'source' => 'impor_excel',
        ]);
        $page = $this->get('/simulasi')->assertOk()->assertSee('Penyewa asli')->assertSee('jadwal perpanjangan');
        $this->assertSame(2, $page->viewData('baseline')['room_count']);
        $this->assertSame(24, $page->viewData('readiness')['months']);
        $this->assertSame(1.0, (float) $page->viewData('result')['projection'][0]['base_occupied']);
        $this->assertSame(925000, $page->viewData('result')['projection'][0]['base_revenue']);
        $this->assertSame('2027-09-30', $page->viewData('result')['affected_tenants'][0]['contract_ends']);
        $this->assertDatabaseHas('tenants', ['name' => 'Penyewa asli', 'contract_ends_at' => null]);
    }

    public function test_synthetic_workbook_supplies_its_own_rooms_contracts_and_costs_when_empty(): void
    {
        $this->loginOwner();
        app(ImportDataset::class)->import(__DIR__.'/../Fixtures/simulasi-minimal.xlsx', false, 'sintetis');
        $page = $this->get('/simulasi')->assertOk()->assertSee('Data sintetis');
        $baseline = $page->viewData('baseline');
        $this->assertSame(1, $baseline['room_count']);
        $this->assertEquals(180000, $baseline['fixed_cost']);
        $this->assertEquals(60000, $baseline['variable_cost_per_occupied']);
        $this->assertSame(1000000, $page->viewData('result')['projection'][0]['base_revenue']);
        $this->assertDatabaseCount('rooms', 0);
    }

    public function test_a_recorded_move_out_is_not_treated_as_a_missing_contract(): void
    {
        $this->loginOwner();
        $room = Room::create(['name' => 'A', 'price' => 950000, 'ac_type' => 'AC']);
        Tenant::create([
            'room_id' => $room->id, 'name' => 'Sudah pindah', 'phone' => '08120000002',
            'started_at' => '2026-01-01', 'moved_out_at' => '2026-12-18',
        ]);
        $page = $this->get('/simulasi')->assertOk();
        $this->assertArrayNotHasKey('contracts', $page->viewData('readiness')['synthetic']);
        $this->assertEquals(1, $page->viewData('baseline')['average_occupied']);
        $this->assertEquals(0, $page->viewData('result')['projection'][0]['base_occupied']);
        $this->assertSame([], $page->viewData('result')['affected_tenants']);
    }

    public function test_partial_costs_and_responses_keep_explicit_zeros_and_use_defaults_only_for_missing_fields(): void
    {
        $this->loginOwner();
        DB::table('sim_cost_profiles')->insert([
            'version' => 1, 'fixed_costs' => '{"wifi":0,"gaji_penjaga":555000}',
            'variable_costs' => '{"air":0}', 'effective_at' => '2026-12-26',
        ]);
        $id = DB::table('sim_datasets')->insertGetId([
            'source' => 'parameter', 'filename' => 'uji.xlsx', 'imported_at' => now(), 'sha256' => str_repeat('a', 64),
        ]);
        DB::table('sim_records')->insert([
            'sim_dataset_id' => $id, 'sheet' => 'Param_Skenario', 'row_number' => 1,
            'data' => '{"cells":[0.1,0,-0.05]}',
        ]);
        $data = app(OperationalSimulationData::class)->records();
        $fixed = json_decode($data['profile']->fixed_costs, true);
        $variable = json_decode($data['profile']->variable_costs, true);
        $this->assertSame(0, $fixed['wifi']);
        $this->assertSame(555000, $fixed['gaji_penjaga']);
        $this->assertSame(0, $variable['air']);
        $this->assertGreaterThan(0, $variable['listrik_ac']);
        $cells = collect($data['records']['Param_Skenario'])->firstWhere('data.cells.0', 0.1)['data']['cells'];
        $this->assertSame([0.1, 0, -0.05, -0.14, -0.03, -0.07, -0.12], $cells);
    }

    public function test_owner_can_calculate_save_reopen_and_export_an_increase_with_synthetic_inputs(): void
    {
        $this->loginOwner();
        $parameters = [
            'scenario' => 'increase', 'period' => 12, 'increase_type' => 'percent', 'increase' => 10,
            'effective_month' => '2026-12', 'application_mode' => 'renewal', 'horizon' => 12,
            'vacancy_months' => 1, 'rounding' => 0, 'include_new_tenant_impact' => '1',
            'response' => 'tinggi', 'segment' => 'semua',
        ];
        $this->post('/simulasi/hitung', ['scenario' => 'stress', 'period' => 48] + $parameters)
            ->assertSessionHasErrors(['scenario', 'period']);
        $this->post('/simulasi/hitung', ['scenario' => 'renovation'] + $parameters)->assertSessionHasErrors('scenario');
        $this->post('/simulasi/hitung', $parameters)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/simulasi/profil-biaya', [
            'gaji_penjaga' => 100000, 'wifi' => 100000, 'sampah_keamanan' => 10000, 'listrik_umum' => 25000,
            'cadangan_perawatan' => 50000, 'listrik_ac' => 100000, 'listrik_nonac' => 50000, 'air' => 30000,
            'laundry' => 20000, 'kebersihan' => 10000, 'effective_at' => '2026-12-01',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/simulasi/simpan', ['name' => 'Uji tarif'] + $parameters)->assertRedirect()->assertSessionHasNoErrors();
        $scenario = DB::table('sim_scenarios')->sole();
        $this->assertNotNull($scenario->sim_cost_profile_id);
        $results = json_decode($scenario->results, true);
        $this->assertArrayNotHasKey('costs', $results['assumptions']['synthetic']);
        $this->assertArrayHasKey('contracts', $results['assumptions']['synthetic']);
        $page = $this->get('/simulasi?saved_scenario='.$scenario->id)->assertOk()->assertSee('Uji tarif');
        $this->assertEquals($results['projection'], $page->viewData('result')['projection']);
        $this->get('/simulasi/'.$scenario->id.'/ekspor')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/simulasi/'.$scenario->id.'/ekspor/xlsx')->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

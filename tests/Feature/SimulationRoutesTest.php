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

    private const SCENARIO = [
        'scenario' => 'increase', 'period' => 12, 'increase_type' => 'percent', 'increase' => 10,
        'effective_month' => '2026-12', 'application_mode' => 'direct', 'horizon' => 12,
        'vacancy_months' => 1, 'rounding' => 0, 'include_new_tenant_impact' => '1',
        'response' => 'basis', 'segment' => 'semua',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDateTime(2026, 12, 15, 12, 0, 0));
    }

    private function owner(): void
    {
        $this->actingAs(User::create(['name' => 'Pemilik', 'email' => 'owner@example.test', 'password' => 'secret']));
    }

    private function dataset(string $source, array $sheets): void
    {
        $id = DB::table('sim_datasets')->insertGetId([
            'source' => $source, 'filename' => $source.'.xlsx', 'sha256' => hash('sha256', $source),
            'imported_at' => now(),
        ]);
        foreach ($sheets as $sheet => $data) {
            DB::table('sim_records')->insert([
                'sim_dataset_id' => $id, 'sheet' => $sheet, 'row_number' => 1, 'data' => json_encode($data),
            ]);
        }
    }

    private function workbook(): void
    {
        $this->dataset('whatif', [
            'Kamar' => ['id_kamar' => 'K99', 'tipe' => 'AC'],
            'Kontrak_Penghuni' => ['id_kamar' => 'K99', 'id_penghuni' => 'P099',
                'tgl_mulai' => '2026-01-01', 'tgl_selesai' => '2026-12-31', 'tarif_per_bulan' => 9999999],
            'Biaya_Tetap' => ['Bulan' => '2026-11-01', 'Gaji penjaga' => 500000, 'Wi-Fi' => 100000,
                'Sampah & keamanan' => 0, 'Listrik area umum' => 0, 'Cadangan PBB & perawatan' => 0],
            'Biaya_Variabel' => ['Bulan' => '2026-11-01', 'Listrik / kamar AC' => 80000,
                'Listrik / kamar Non-AC' => 30000, 'Air / kamar' => 10000, 'Laundry sprei / kamar' => 0,
                'Kebersihan / kamar' => 0, 'Total biaya variabel' => 9999999, 'Terisi AC' => 99],
            'Kompetitor_3km' => ['harga_bulanan' => 1400000],
            'Param_Skenario' => ['cells' => [0.1, 0, -0.1, -0.2, 0, -0.1, -0.2]],
        ]);
    }

    public function test_simulation_page_requires_owner_login(): void
    {
        $this->get('/simulasi')->assertRedirect('/masuk');
    }

    public function test_workbook_only_supplies_costs_responses_and_market_prices(): void
    {
        $this->owner();
        $this->workbook();
        $room = Room::create(['name' => 'A1', 'price' => 1100000, 'ac_type' => 'AC']);
        $empty = Room::create(['name' => 'B1', 'price' => 800000, 'ac_type' => 'Non-AC']);
        $sample = Tenant::create(['name' => 'Contoh', 'phone' => '123', 'room_id' => $empty->id,
            'started_at' => '2026-01-01', 'source' => 'sintetis']);
        foreach (['sintetis', 'impor_excel', 'aplikasi'] as $source) {
            DB::table('tenant_contracts')->insert([
                'tenant_id' => $source === 'impor_excel' ? null : $sample->id, 'room_id' => $empty->id,
                'started_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'monthly_rent' => 9000000, 'source' => $source,
            ]);
        }
        $this->get('/simulasi')->assertOk()->assertViewHas('baseline', fn ($base) => $base['room_count'] === 2 && !$base['average_occupied']);
        $this->post('/penghuni', [
            'name' => 'Penyewa uji', 'phone' => '08123', 'room_id' => $room->id, 'started_at' => '2026-09-01',
            'contract_ends_at' => '2027-08-31', 'contract_duration_months' => 12, 'monthly_rent' => 1000000, 'due_day' => 5,
        ])->assertSessionHasNoErrors();
        $page = $this->get('/simulasi')->assertOk()->assertSee('Penyewa uji')->assertDontSee('P099')
            ->assertSee('Asumsi biaya Excel')->assertSee('1.400.000');
        $base = $page->viewData('baseline');
        $this->assertSame(4, $base['months']);
        $this->assertEquals(1000000, $base['average_rent']);
        $this->assertEquals(600000, $base['fixed_cost']);
        $this->assertEquals(90000, $base['variable_cost_per_occupied']);
        $this->assertEquals([12], $base['contract_durations']);
        $this->assertEquals(-0.1, $page->viewData('result')['response_delta']['renewal']);
        $this->get('/simulasi/data')->assertOk()->assertSee('1 dari 1 catatan kontrak')->assertSee('Asumsi biaya Excel');

        $this->dataset('kompetitor', ['Kompetitor_3km' => ['harga_bulanan' => 1750000]]);
        $this->get('/simulasi')->assertOk()->assertSee('1.750.000')->assertDontSee('1.400.000');
        $this->post('/simulasi/hitung', self::SCENARIO)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/simulasi/simpan', ['name' => 'Tarif baru'] + self::SCENARIO)->assertRedirect()->assertSessionHasNoErrors();
        $plan = DB::table('sim_scenarios')->sole();
        $result = json_decode($plan->results, true);
        $this->assertNull($plan->sim_cost_profile_id);
        $this->assertSame(1000000, $result['projection'][0]['base_revenue']);
        $this->assertSame('kompetitor.xlsx', $result['assumptions']['competitor_file']);
        $this->assertSame('whatif.xlsx', $result['assumptions']['cost_file']);
        $this->get('/simulasi?saved_scenario='.$plan->id)->assertOk()->assertSee('Tarif baru');
        $this->get('/simulasi/'.$plan->id.'/ekspor')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/simulasi/'.$plan->id.'/ekspor/xlsx')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_today_manual_profile_overrides_excel_and_future_profile_waits(): void
    {
        $this->owner();
        $this->workbook();
        $values = ['gaji_penjaga' => 100000, 'wifi' => 100000, 'sampah_keamanan' => 10000,
            'listrik_umum' => 25000, 'cadangan_perawatan' => 50000, 'listrik_ac' => 100000,
            'listrik_nonac' => 50000, 'air' => 30000, 'laundry' => 20000, 'kebersihan' => 10000];
        foreach (['2026-12-15', '2026-12-16'] as $date) {
            $this->post('/simulasi/profil-biaya', ['effective_at' => $date] + $values)->assertRedirect()->assertSessionHasNoErrors();
        }
        $page = $this->get('/simulasi')->assertOk()->assertSee('Profil biaya manual');
        $this->assertEquals(285000, $page->viewData('baseline')['fixed_cost']);
        $this->post('/simulasi/simpan', ['name' => 'Profil uji'] + self::SCENARIO)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(DB::table('sim_cost_profiles')->where('version', 1)->value('id'), DB::table('sim_scenarios')->value('sim_cost_profile_id'));
    }

    public function test_renewals_preserve_history_but_only_current_contracts_drive_the_projection(): void
    {
        $this->owner();
        $this->workbook();
        $room = Room::create(['name' => 'A1', 'price' => 2000000, 'ac_type' => 'Non-AC']);
        $tenant = Tenant::create(['name' => 'Penghuni A', 'phone' => '123', 'room_id' => $room->id,
            'started_at' => '2026-12-05', 'monthly_rent' => 850000, 'contract_ends_at' => '2027-12-04']);
        $common = ['room_id' => $room->id, 'tenant_id' => $tenant->id, 'source' => 'aplikasi'];
        DB::table('tenant_contracts')->insert($common + [
            'started_at' => '2026-06-05', 'ends_at' => '2026-12-04', 'decision' => 'Diperpanjang',
            'monthly_rent' => 750000, 'kind' => 'Baru',
        ]);
        DB::table('tenant_contracts')->insert($common + [
            'started_at' => '2026-12-05', 'ends_at' => '2027-12-04', 'monthly_rent' => 850000, 'kind' => 'Perpanjangan',
        ]);
        $page = $this->get('/simulasi')->assertOk();
        $base = $page->viewData('baseline');
        $this->assertEquals([6, 12], $base['contract_durations']);
        $this->assertEquals(1, $base['renewal_rate']);
        $this->assertEquals(1 / 7, $base['new_tenants_per_month']);
        $this->assertEquals(40000, $base['variable_cost_per_occupied']);
        $this->assertSame(850000, $page->viewData('result')['projection'][0]['base_revenue']);
        $this->assertEmpty($page->viewData('result')['affected_tenants']);
        $this->post('/simulasi/hitung', ['effective_month' => '2027-01', 'application_mode' => 'renewal'] + self::SCENARIO)
            ->assertSessionHasNoErrors();
        $result = $this->get('/simulasi')->assertOk()->viewData('result');
        $this->assertCount(1, $result['affected_tenants']);
        $this->assertSame('2027-12', $result['affected_tenants'][0]['effective_month']);
    }

    public function test_live_room_changes_and_move_out_without_workbook(): void
    {
        $this->owner();
        $room = Room::create(['name' => 'A1', 'price' => 1000000, 'ac_type' => 'AC']);
        $tenant = Tenant::create(['name' => 'Pemilik kontrak', 'phone' => '123', 'room_id' => $room->id, 'started_at' => '2026-09-01']);
        $this->get('/simulasi')->assertOk()->assertSee('Biaya sintetis')
            ->assertViewHas('result', fn ($result) => $result['profit_available'] && $result['projection'][0]['base_revenue'] === 1000000);
        $this->get('/simulasi/data')->assertOk()->assertSee('1 kontrak aktif tanpa tanggal akhir');
        $this->post('/simulasi/simpan', ['name' => 'Tanpa biaya'] + self::SCENARIO)->assertSessionHasNoErrors();
        $result = json_decode(DB::table('sim_scenarios')->sole()->results, true);
        $this->assertArrayHasKey('profit', $result['projection'][0]);
        $this->assertArrayHasKey('costs', $result['assumptions']['synthetic']);
        $room->update(['price' => 1250000]);
        $this->get('/simulasi')->assertOk()->assertViewHas('result', fn ($result) => $result['projection'][0]['base_revenue'] === 1250000);
        $this->delete('/penghuni/'.$tenant->id)->assertRedirect();
        $this->get('/simulasi')->assertOk()->assertViewHas('result', fn ($result) => $result['projection'][0]['base_revenue'] === 0 && !$result['affected_tenants']);
        $this->post('/simulasi/hitung', ['scenario' => 'invalid', 'period' => 48])->assertSessionHasErrors(['scenario', 'period']);
    }

    private function loginOwner(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 28));
        $this->owner();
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

    public function test_imported_history_does_not_replace_an_overlapping_operational_stay(): void
    {
        $room = Room::create(['name' => 'A', 'price' => 950000, 'ac_type' => 'AC']);
        Tenant::create([
            'room_id' => $room->id, 'name' => 'Penyewa', 'phone' => '08123',
            'started_at' => '2026-10-01', 'monthly_rent' => 925000,
        ]);
        DB::table('tenant_contracts')->insert([
            'room_id' => $room->id, 'source' => 'impor_excel', 'tenant_id' => null,
            'started_at' => '2026-11-01', 'ends_at' => '2026-11-30', 'monthly_rent' => 9000000,
        ]);

        $data = app(OperationalSimulationData::class)->records();
        $contracts = $data['records']['Kontrak_Penghuni'];
        $this->assertCount(1, $contracts);
        $this->assertTrue($contracts[0]['data']['aktif']);
        $this->assertSame(925000, $contracts[0]['data']['tarif_per_bulan']);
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

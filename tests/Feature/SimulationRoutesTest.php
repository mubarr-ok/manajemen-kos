<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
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
        $this->get('/simulasi')->assertOk()->assertSee('Biaya belum diisi')
            ->assertViewHas('result', fn ($result) => !$result['profit_available'] && $result['projection'][0]['base_revenue'] === 1000000);
        $this->get('/simulasi/data')->assertOk()->assertSee('1 kontrak aktif tanpa tanggal akhir');
        $this->post('/simulasi/simpan', ['name' => 'Tanpa biaya'] + self::SCENARIO)->assertSessionHasNoErrors();
        $result = json_decode(DB::table('sim_scenarios')->sole()->results, true);
        $this->assertArrayNotHasKey('profit', $result['projection'][0]);
        $this->assertNull($result['payback_month']);
        $room->update(['price' => 1250000]);
        $this->get('/simulasi')->assertOk()->assertViewHas('result', fn ($result) => $result['projection'][0]['base_revenue'] === 1250000);
        $this->delete('/penghuni/'.$tenant->id)->assertRedirect();
        $this->get('/simulasi')->assertOk()->assertViewHas('result', fn ($result) => $result['projection'][0]['base_revenue'] === 0 && !$result['affected_tenants']);
        $this->post('/simulasi/hitung', ['scenario' => 'invalid', 'period' => 48])->assertSessionHasErrors(['scenario', 'period']);
    }
}

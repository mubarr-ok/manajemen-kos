<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\WarehouseRefresh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentDueDateTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDateTime(2026, 12, 5, 23, 59, 59));
        $this->actingAs(User::create([
            'name' => 'Pemilik', 'email' => 'owner@example.test', 'password' => 'test-password',
        ]));
        $room = Room::create(['name' => 'Kamar 01', 'price' => 850000]);
        $this->tenant = Tenant::create([
            'name' => 'Dina', 'phone' => '0812345678', 'room_id' => $room->id,
            'room_name' => $room->name, 'started_at' => '2026-10-01', 'due_day' => 5,
        ]);
    }

    public function test_unpaid_rent_is_late_only_on_the_next_calendar_day(): void
    {
        $this->get('/dashboard')->assertOk()
            ->assertViewHas('lateCount', 0)
            ->assertViewHas('timelinessTotal', 0)
            ->assertViewHas('unpaidTenants', fn ($tenants) => $tenants->sole()->is_overdue === false)
            ->assertViewHas('dueSoonTenants', fn ($tenants) => $tenants->sole()->next_due_at->isToday());

        $this->travel(1)->second();
        $this->get('/dashboard')->assertOk()
            ->assertViewHas('lateCount', 1)
            ->assertViewHas('onTimePercent', 0)
            ->assertViewHas('unpaidTenants', fn ($tenants) => $tenants->sole()->is_overdue === true);

        $this->get('/dashboard?period=2027-01')->assertOk()
            ->assertViewHas('lateCount', 0)
            ->assertViewHas('unpaidTenants', fn ($tenants) => $tenants->sole()->is_overdue === true);
    }

    public function test_payment_keeps_its_original_deadline_after_a_schedule_change(): void
    {
        $this->post('/pembayaran', [
            'tenant_id' => $this->tenant->id, 'amount' => 850000,
            'period' => '2026-11', 'paid_at' => '2026-11-07', 'due_date' => '2026-11-09',
        ])->assertSessionHasNoErrors();
        $payment = Payment::sole();
        $this->tenant->update(['due_day' => 10]);
        $payment->update(['note' => 'Transfer']);
        $this->assertSame('2026-11-05', $payment->fresh()->due_date->toDateString());

        app(WarehouseRefresh::class)->refresh();
        $this->assertDatabaseHas('dw_fact_pembayaran', [
            'payment_id' => $payment->id, 'selisih_hari_jatuh_tempo' => 2,
        ]);
        $this->get('/dashboard?period=2026-11')->assertOk()
            ->assertViewHas('lateCount', 1)->assertViewHas('onTimeCount', 0);

        $this->post('/pembayaran', [
            'tenant_id' => $this->tenant->id, 'amount' => 850000,
            'period' => '2026-12', 'paid_at' => '2026-12-10',
        ])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-10', Payment::where('period', '2026-12')->sole()->due_date->toDateString());
        $this->get('/dashboard')->assertOk()->assertViewHas('onTimePercent', 100);
    }

    public function test_import_uses_rental_period_even_when_paid_in_another_month(): void
    {
        $batch = ImportBatch::create(['code' => 'test-01', 'filename' => 'test.csv', 'status' => 'review']);
        $batch->rows()->create([
            'row_number' => 2, 'status' => 'valid',
            'raw_data' => [
                'nomor_kamar' => 'Kamar 01', 'nama_penghuni' => 'Dina', 'nominal' => 850000,
                'periode' => '2026-12', 'tanggal_bayar' => '2026-11-30',
            ],
        ]);
        $this->post(route('imports.confirm', $batch))->assertSessionHasNoErrors();
        $this->assertSame('2026-12-05', Payment::sole()->due_date->toDateString());
        $this->assertDatabaseHas('dw_fact_pembayaran', ['selisih_hari_jatuh_tempo' => -5]);
    }

    public function test_migration_backfills_existing_payments_by_rental_period(): void
    {
        $migration = require database_path('migrations/2026_12_28_000001_snapshot_payment_due_dates.php');
        $migration->down();
        DB::table('payments')->insert([
            'tenant_id' => $this->tenant->id, 'period' => '2026-11',
            'paid_at' => '2026-12-01', 'amount' => 850000,
        ]);
        $migration->up();
        $this->assertSame('2026-11-05', Payment::sole()->due_date->toDateString());
    }
}

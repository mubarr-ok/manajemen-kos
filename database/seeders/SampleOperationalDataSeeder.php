<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SampleOperationalDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $samples = [
                ['code' => 'SMPL-T01', 'name' => 'Raka Pradana', 'phone' => '08000000001', 'room' => 'Kamar 09', 'rent_adjustment' => 0],
                ['code' => 'SMPL-T02', 'name' => 'Nadia Permata', 'phone' => '08000000002', 'room' => 'Kamar 10', 'rent_adjustment' => -25000],
                ['code' => 'SMPL-T03', 'name' => 'Dimas Saputra', 'phone' => '08000000003', 'room' => 'Kamar 11', 'rent_adjustment' => 0],
                ['code' => 'SMPL-T04', 'name' => 'Putri Azzahra', 'phone' => '08000000004', 'room' => 'Kamar 12', 'rent_adjustment' => 25000],
            ];

            foreach ($samples as $sample) {
                $room = Room::query()->where('name', $sample['room'])->first();
                if (!$room) throw new RuntimeException('Tambahkan '.$sample['room'].' sebelum mengisi data contoh.');
                $startedAt = '2025-06-01';
                $endsAt = '2025-11-30';
                $movedOutAt = '2025-11-30';
                $rent = (int) $room->price;

                $tenant = Tenant::query()->firstOrCreate(
                    ['phone' => $sample['phone']],
                    [
                        'room_id' => $room->id,
                        'room_name' => $room->name,
                        'name' => $sample['name'].' (Contoh)',
                        'email' => strtolower(str_replace(' ', '.', $sample['name'])).'@example.test',
                        'started_at' => $startedAt,
                        'contract_ends_at' => $endsAt,
                        'moved_out_at' => $movedOutAt,
                        'due_day' => 5,
                        'monthly_rent' => $rent,
                        'contract_duration_months' => 6,
                        'renewal_decision' => 'Tidak diperpanjang',
                        'source' => 'sintetis',
                    ],
                );

                $contractCode = $sample['code'];
                if (!DB::table('tenant_contracts')->where('imported_code', $contractCode)->exists()) {
                    DB::table('tenant_contracts')->insert([
                        'tenant_id' => $tenant->id,
                        'tenant_code' => $contractCode,
                        'imported_code' => $contractCode,
                        'room_id' => $room->id,
                        'started_at' => $startedAt,
                        'ends_at' => $endsAt,
                        'duration_months' => 6,
                        'monthly_rent' => $rent,
                        'decision' => 'Tidak diperpanjang',
                        'kind' => 'Baru',
                        'source' => 'sintetis',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                foreach (['2025-09', '2025-10', '2025-11'] as $index => $period) {
                    $amount = max(1, $rent + $sample['rent_adjustment']);
                    Payment::query()->firstOrCreate(
                        ['tenant_id' => $tenant->id, 'period' => $period],
                        [
                            'amount' => $amount,
                            'paid_at' => CarbonImmutable::createFromFormat('!Y-m-d', $period.'-01')->addDays(4 + $index)->toDateString(),
                            'note' => 'Data contoh sintetis untuk uji tampilan.',
                            'source' => 'sintetis',
                            'tenant_name' => $tenant->name,
                            'room_name' => $room->name,
                        ],
                    );
                }
            }
        });
    }
}

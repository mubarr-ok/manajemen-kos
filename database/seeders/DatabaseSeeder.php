<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roomData = [
            ['Kamar 01', 850000, 'Kamar mandi dalam, lantai 1'],
            ['Kamar 02', 750000, 'Dekat area dapur bersama'],
            ['Kamar 03', 900000, 'Kamar mandi dalam, lantai 2'],
            ['Kamar 04', 700000, 'Kamar nyaman dengan jendela besar'],
            ['Kamar 05', 800000, 'Termasuk lemari pakaian'],
            ['Kamar 06', 950000, 'Kamar paling luas, kamar mandi dalam'],
            ['Kamar 07', 750000, 'Kamar di lantai 2'],
            ['Kamar 08', 800000, 'Kamar dekat area parkir'],
        ];

        $rooms = [];
        foreach ($roomData as [$name, $price, $description]) {
            $rooms[$name] = Room::updateOrCreate(
                ['name' => $name],
                ['price' => $price, 'description' => $description],
            );
        }

        $tenantData = [
            ['Dina Putri', '081234567801', 'dina@example.com', 'Kamar 01', '-3 months', null],
            ['Rizky Pratama', '081234567802', 'rizky@example.com', 'Kamar 02', '-2 months', null],
            ['Siti Rahma', '081234567803', 'siti@example.com', 'Kamar 03', '-5 months', null],
            ['Andi Saputra', '081234567804', null, 'Kamar 05', '-1 month', null],
            ['Nadia Lestari', '081234567805', 'nadia@example.com', 'Kamar 06', '-4 months', null],
            ['Bima Aditya', '081234567806', null, 'Kamar 08', '-2 months', null],
            ['Maya Anggraini', '081234567807', 'maya@example.com', 'Kamar 04', '-8 months', '-1 month'],
        ];

        $tenants = [];
        foreach ($tenantData as [$name, $phone, $email, $roomName, $started, $movedOut]) {
            $tenant = Tenant::updateOrCreate(
                ['phone' => $phone],
                [
                    'room_id' => $rooms[$roomName]->id,
                    'room_name' => $roomName,
                    'name' => $name,
                    'email' => $email,
                    'started_at' => now()->parse($started)->toDateString(),
                    'moved_out_at' => $movedOut ? now()->parse($movedOut)->toDateString() : null,
                    'due_day' => 5,
                ],
            );
            $tenants[$phone] = $tenant;
        }

        $currentPeriod = now()->format('Y-m');
        $previousPeriod = now()->subMonth()->format('Y-m');
        $payments = [
            ['081234567801', $currentPeriod, 850000, now()->startOfMonth()->addDays(1)],
            ['081234567802', $currentPeriod, 750000, now()->startOfMonth()->addDays(2)],
            ['081234567803', $currentPeriod, 900000, now()->startOfMonth()->addDays(3)],
            ['081234567805', $currentPeriod, 950000, now()->startOfMonth()->addDays(4)],
            ['081234567806', $currentPeriod, 800000, now()->startOfMonth()->addDays(5)],
            ['081234567801', $previousPeriod, 850000, now()->subMonth()->startOfMonth()->addDays(1)],
            ['081234567802', $previousPeriod, 750000, now()->subMonth()->startOfMonth()->addDays(2)],
            ['081234567807', $previousPeriod, 700000, now()->subMonth()->startOfMonth()->addDays(3)],
        ];

        foreach ($payments as [$phone, $period, $amount, $paidAt]) {
            Payment::firstOrCreate(
                ['tenant_id' => $tenants[$phone]->id, 'period' => $period],
                ['amount' => $amount, 'paid_at' => $paidAt->toDateString(), 'note' => 'Pembayaran sewa', 'tenant_name' => $tenants[$phone]->name, 'room_name' => $rooms[$tenants[$phone]->room_name]->name, 'source' => 'sintetis'],
            );
        }

        app(\App\Services\WarehouseRefresh::class)->refresh();
    }
}

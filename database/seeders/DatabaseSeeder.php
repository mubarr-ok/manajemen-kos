<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Snapshot of the connected KosKita database on 27 December 2026.
     * Seeding this data does not delete records outside this snapshot.
     */
    public function run(): void
    {
        $roomData = [
            ['Kamar 01', 1300000, 'Kamar mandi dalam, lantai 1', 'AC', 'Dalam', 12, 1],
            ['Kamar 02', 1300000, 'Dekat area dapur bersama', 'AC', 'Dalam', 12, 1],
            ['Kamar 03', 1375000, 'Kamar mandi dalam, lantai 2', 'AC', 'Dalam', 12, 1],
            ['Kamar 04', 1375000, 'Kamar nyaman dengan jendela besar', 'AC', 'Dalam', 16, 1],
            ['Kamar 05', 1300000, 'Termasuk lemari pakaian', 'AC', 'Dalam', 12, 1],
            ['Kamar 06', 1225000, 'Kamar paling luas, kamar mandi dalam', 'AC', 'Dalam', 9, 1],
            ['Kamar 07', 1425000, 'Kamar di lantai 2', 'AC', 'Dalam', 16, 2],
            ['Kamar 08', 1425000, 'Kamar dekat area parkir', 'AC', 'Dalam', 16, 2],
            ['Kamar 09', 1300000, null, 'AC', 'Dalam', 12, 2],
            ['Kamar 10', 1225000, null, 'AC', 'Luar', 9, 2],
            ['Kamar 11', 1375000, null, 'AC', 'Luar', 12, 2],
            ['Kamar 12', 1300000, null, 'AC', 'Luar', 12, 2],
            ['Kamar 13', 600000, null, 'Non-AC', 'Dalam', 9, 1],
            ['Kamar 14', 600000, null, 'Non-AC', 'Dalam', 9, 1],
            ['Kamar 15', 575000, null, 'Non-AC', 'Luar', 9, 1],
            ['Kamar 16', 625000, null, 'Non-AC', 'Luar', 12, 1],
            ['Kamar 17', 600000, null, 'Non-AC', 'Luar', 9, 2],
            ['Kamar 18', 550000, null, 'Non-AC', 'Luar', 9, 2],
            ['Kamar 19', 650000, null, 'Non-AC', 'Luar', 12, 2],
            ['Kamar 20', 600000, null, 'Non-AC', 'Luar', 9, 2],
        ];

        $rooms = [];
        foreach ($roomData as [$name, $price, $description, $acType, $bathroom, $size, $floor]) {
            $rooms[$name] = Room::updateOrCreate(
                ['name' => $name],
                ['price' => $price, 'description' => $description, 'ac_type' => $acType, 'bathroom' => $bathroom, 'size_m2' => $size, 'floor' => $floor],
            );
        }

        // name + room_name avoids collisions in the connected data where multiple
        // historical residents share a phone number.
        $tenantData = [
            ['Dina Putri', '081234567801', 'dina@example.com', 'Kamar 01', '2026-08-25', null, null, 5, 1500000, null, null, 'nyata'],
            ['Rizky Pratama', '081234567802', 'rizky@example.com', 'Kamar 02', '2026-09-25', null, null, 5, 1300000, null, null, 'nyata'],
            ['Siti Rahma', '081234567803', 'siti@example.com', 'Kamar 03', '2026-06-25', null, null, 5, 1575000, null, null, 'nyata'],
            ['Andi Saputra', '081234567804', null, 'Kamar 05', '2026-10-25', null, null, 5, 1500000, null, null, 'nyata'],
            ['Nadia Lestari', '081234567805', 'nadia@example.com', 'Kamar 06', '2026-07-25', null, null, 5, 1425000, null, null, 'nyata'],
            ['Bima Aditya', '081234567806', null, 'Kamar 08', '2026-09-25', null, null, 5, 1425000, null, null, 'nyata'],
            ['Maya Anggraini', '081234567807', 'maya@example.com', 'Kamar 04', '2026-03-25', '2026-10-25', null, 5, null, null, null, 'nyata'],
            ['Raka Pradana (Contoh)', '08000000001', 'raka.pradana@example.test', 'Kamar 09', '2025-06-01', '2026-12-18', null, 5, 1300000, null, 'Diperpanjang', 'sintetis'],
            ['Nadia Permata (Contoh)', '08000000002', 'nadia.permata@example.test', 'Kamar 10', '2025-06-01', '2025-11-30', '2025-11-30', 5, 1225000, 6, 'Tidak diperpanjang', 'sintetis'],
            ['Dimas Saputra (Contoh)', '08000000003', 'dimas.saputra@example.test', 'Kamar 11', '2025-06-01', '2025-11-30', '2025-11-30', 5, 1375000, 6, 'Tidak diperpanjang', 'sintetis'],
            ['Putri Azzahra (Contoh)', '08000000004', 'putri.azzahra@example.test', 'Kamar 12', '2025-06-01', '2025-11-30', '2025-11-30', 5, 1300000, 6, 'Tidak diperpanjang', 'sintetis'],
            ['Rizqi Mubarrok', '082131358611', null, 'Kamar 11', '2026-12-18', '2026-12-18', null, 2, 1375000, null, null, 'nyata'],
            ['Fajar Nugraha', '08000000005', 'fajar.nugraha@example.test', 'Kamar 04', '2026-12-18', null, '2027-12-18', 28, 1575000, 12, 'Belum jatuh tempo', 'nyata'],
            ['Intan Maharani', '08000000006', 'intan.maharani@example.test', 'Kamar 07', '2026-12-18', null, '2027-12-18', 28, 1650000, 12, 'Belum jatuh tempo', 'nyata'],
            ['Fadhil', '08000000099', null, 'Kamar 12', '2026-12-18', null, null, 5, 1500000, null, 'Belum diputuskan', 'nyata'],
            ['Gibran', '082131358611', null, 'Kamar 10', '2026-12-18', null, null, 5, 1425000, null, null, 'nyata'],
            ['Farid', '082131358611', null, 'Kamar 09', '2026-12-18', '2026-12-18', null, 5, 1300000, null, null, 'nyata'],
            ['Mubarrok', '821399999667', null, 'Kamar 20', '2026-12-18', null, null, 5, 600000, null, null, 'nyata'],
            ['Bayu Firmansyah', '08000000007', 'bayu.firmansyah@example.test', 'Kamar 13', '2026-12-18', null, '2027-12-18', 28, 600000, 12, 'Belum jatuh tempo', 'nyata'],
            ['Citra Lestari', '08000000008', 'citra.lestari@example.test', 'Kamar 14', '2026-12-18', null, '2027-12-18', 28, 600000, 12, 'Belum jatuh tempo', 'nyata'],
            ['Doni Kurniawan', '08000000009', 'doni.kurniawan@example.test', 'Kamar 15', '2026-12-18', null, '2027-12-18', 28, 575000, 12, 'Belum jatuh tempo', 'nyata'],
            ['Maya Safitri', '08000000010', 'maya.safitri@example.test', 'Kamar 16', '2026-12-18', null, '2027-12-18', 28, 625000, 12, 'Belum jatuh tempo', 'nyata'],
            ['Rizal Hidayat', '08000000011', 'rizal.hidayat@example.test', 'Kamar 17', '2026-12-18', null, '2027-12-18', 28, 600000, 12, 'Belum jatuh tempo', 'nyata'],
        ];

        $tenants = [];
        foreach ($tenantData as [$name, $phone, $email, $roomName, $startedAt, $movedOutAt, $contractEndsAt, $dueDay, $rent, $duration, $decision, $source]) {
            $tenant = Tenant::updateOrCreate(
                ['name' => $name, 'room_name' => $roomName],
                [
                    'phone' => $phone,
                    'email' => $email,
                    'room_id' => $rooms[$roomName]->id,
                    'started_at' => $startedAt,
                    'moved_out_at' => $movedOutAt,
                    'contract_ends_at' => $contractEndsAt,
                    'due_day' => $dueDay,
                    'monthly_rent' => $rent,
                    'contract_duration_months' => $duration,
                    'renewal_decision' => $decision,
                    'source' => $source,
                ],
            );

            $tenants[$name] = $tenant;
            DB::table('tenant_contracts')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'started_at' => $startedAt],
                [
                    'room_id' => $rooms[$roomName]->id,
                    'ends_at' => $contractEndsAt ?? $movedOutAt,
                    'duration_months' => $duration,
                    'monthly_rent' => $rent ?? $rooms[$roomName]->price,
                    'decision' => $decision ?? ($movedOutAt ? 'Tidak diperpanjang' : 'Belum diputuskan'),
                    'kind' => 'Baru',
                    'source' => $source === 'sintetis' ? 'sintetis' : 'aplikasi',
                    'updated_at' => now(),
                    'created_at' => $tenant->created_at ?? now(),
                ],
            );
        }

        $paymentData = [
            ['Raka Pradana (Contoh)', '2025-09', 1300000, '2025-09-05', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Nadia Permata (Contoh)', '2025-09', 1200000, '2025-09-05', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Dimas Saputra (Contoh)', '2025-09', 1375000, '2025-09-05', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Putri Azzahra (Contoh)', '2025-09', 1325000, '2025-09-05', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Raka Pradana (Contoh)', '2025-10', 1300000, '2025-10-06', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Nadia Permata (Contoh)', '2025-10', 1200000, '2025-10-06', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Dimas Saputra (Contoh)', '2025-10', 1375000, '2025-10-06', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Putri Azzahra (Contoh)', '2025-10', 1325000, '2025-10-06', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Raka Pradana (Contoh)', '2025-11', 1300000, '2025-11-07', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Nadia Permata (Contoh)', '2025-11', 1200000, '2025-11-07', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Dimas Saputra (Contoh)', '2025-11', 1375000, '2025-11-07', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Putri Azzahra (Contoh)', '2025-11', 1325000, '2025-11-07', 'Data contoh sintetis untuk uji tampilan.', 'sintetis'],
            ['Dina Putri', '2026-10', 850000, '2026-10-02', 'Pembayaran sewa', 'nyata'],
            ['Rizky Pratama', '2026-10', 750000, '2026-10-03', 'Pembayaran sewa', 'nyata'],
            ['Maya Anggraini', '2026-10', 700000, '2026-10-04', 'Pembayaran sewa', 'nyata'],
            ['Dina Putri', '2026-11', 850000, '2026-11-02', 'Pembayaran sewa', 'nyata'],
            ['Siti Rahma', '2026-11', 900000, '2026-11-04', 'Pembayaran sewa', 'nyata'],
            ['Nadia Lestari', '2026-11', 950000, '2026-11-05', 'Pembayaran sewa', 'nyata'],
            ['Bima Aditya', '2026-11', 800000, '2026-11-06', 'Pembayaran sewa', 'nyata'],
            ['Dina Putri', '2026-12', 850000, '2026-12-04', null, 'nyata'],
            ['Siti Rahma', '2026-12', 800000, '2026-12-09', null, 'nyata'],
            ['Andi Saputra', '2026-12', 800000, '2026-12-04', null, 'nyata'],
            ['Nadia Lestari', '2026-12', 950000, '2026-12-04', null, 'nyata'],
            ['Bima Aditya', '2026-12', 800000, '2026-12-04', null, 'nyata'],
        ];

        foreach ($paymentData as [$tenantName, $period, $amount, $paidAt, $note, $source]) {
            $tenant = $tenants[$tenantName];
            Payment::updateOrCreate(
                ['tenant_id' => $tenant->id, 'period' => $period],
                [
                    'amount' => $amount,
                    'paid_at' => $paidAt,
                    'note' => $note,
                    'tenant_name' => $tenant->name,
                    'room_name' => $tenant->room_name,
                    'source' => $source,
                ],
            );
        }

        app(\App\Services\WarehouseRefresh::class)->refresh();
    }
}

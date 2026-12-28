<?php

namespace App\Services\Simulasi;

use Carbon\CarbonImmutable;

/** Asumsi simulasi saja. Tidak membuat kamar, penghuni, atau transaksi di database. */
class SyntheticSimulationData
{
    // Tarif dan biaya acuan untuk 20 kamar, serta kurva respons dari workbook simulasi.
    private const RENTS = [
        'AC' => [1300000, 1300000, 1375000, 1375000, 1300000, 1225000, 1425000, 1425000, 1300000, 1225000, 1375000, 1300000],
        'Non-AC' => [600000, 600000, 575000, 625000, 600000, 550000, 650000, 600000],
    ];

    public const FIXED = [
        'gaji_penjaga' => ['Gaji penjaga', 2625000],
        'wifi' => ['Wi-Fi', 1050000],
        'sampah_keamanan' => ['Sampah & keamanan', 475000],
        'listrik_umum' => ['Listrik area umum', 725000],
        'cadangan_perawatan' => ['Cadangan PBB & perawatan', 2100000],
    ];

    public const VARIABLE = [
        'listrik_ac' => ['Listrik / kamar AC', 306000],
        'listrik_nonac' => ['Listrik / kamar Non-AC', 109000],
        'air' => ['Air / kamar', 55000],
        'laundry' => ['Laundry sprei / kamar', 31000],
        'kebersihan' => ['Kebersihan / kamar', 52000],
    ];

    // Kenaikan, perubahan perpanjangan (3 tingkat), perubahan penghuni baru (3 tingkat).
    private const RESPONSES = [
        [0, 0, 0, 0, 0, 0, 0],
        [0.03, -0.01, -0.02, -0.04, 0, -0.01, -0.03],
        [0.05, -0.02, -0.04, -0.07, -0.01, -0.03, -0.06],
        [0.075, -0.03, -0.06, -0.10, -0.02, -0.05, -0.09],
        [0.10, -0.04, -0.08, -0.14, -0.03, -0.07, -0.12],
        [0.15, -0.07, -0.13, -0.22, -0.06, -0.12, -0.20],
        [0.20, -0.10, -0.19, -0.30, -0.09, -0.18, -0.28],
    ];

    public static function rooms(): array
    {
        $rooms = [];
        foreach (self::RENTS as $type => $prices) {
            foreach ($prices as $price) {
                $id = sprintf('K%02d', count($rooms) + 1);
                $rooms[] = ['data' => [
                    'id_kamar' => $id, 'nama' => $id, 'tipe' => $type, 'status' => 'Aktif',
                    'tarif_normal_per_bulan' => $price,
                ]];
            }
        }

        return $rooms;
    }

    public static function contracts(array $rooms, CarbonImmutable $month): array
    {
        // Hunian asumsi 75%, dengan waktu perpanjangan tersebar sepanjang tahun.
        $active = array_values(array_filter($rooms, fn ($row) => $row['data']['status'] === 'Aktif'));
        $contracts = [];
        foreach (array_slice($active, 0, (int) round(count($active) * 0.75)) as $index => $row) {
            $room = $row['data'];
            $start = $month->subMonths(11 - $index % 12);
            $contracts[] = ['data' => [
                'id_kamar' => $room['id_kamar'], 'tipe_kamar' => $room['tipe'],
                'id_penghuni' => 'Simulasi '.($index + 1), 'jenis_kontrak' => 'Baru',
                'tgl_mulai' => $start->toDateString(), 'tgl_selesai' => $start->addYear()->subDay()->toDateString(),
                'durasi_bln' => 12, 'tarif_per_bulan' => $room['tarif_normal_per_bulan'],
                'keputusan' => 'Belum diputuskan', 'synthetic' => true,
            ]];
        }

        return $contracts;
    }

    public static function responses(): array
    {
        return array_map(fn ($cells) => ['data' => ['cells' => $cells]], self::RESPONSES);
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Room;
use App\Models\Tenant;
use App\Services\Simulasi\XlsxReader;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ImportOperationalBaseline extends Command
{
    protected $signature = 'kos:import-baseline {path}';
    protected $description = 'Isi baseline operasional yang belum ada dari workbook Excel.';

    public function handle(XlsxReader $reader): int
    {
        try {
            $sheets = $reader->read($this->argument('path'));
            foreach (['Kamar', 'Kontrak_Penghuni', 'Biaya_Tetap', 'Biaya_Variabel'] as $sheet) {
                if (empty($sheets[$sheet])) throw new RuntimeException("Sheet {$sheet} tidak ditemukan atau kosong.");
            }

            $result = DB::transaction(function () use ($sheets) {
                $rooms = $this->rows($sheets['Kamar']);
                $roomIds = [];
                $addedRooms = $updatedRooms = $keptRoomValues = 0;
                foreach ($rooms as $row) {
                    $code = trim($row['id_kamar'] ?? '');
                    if (!preg_match('/^K(\d+)$/', $code, $match)) continue;
                    $name = 'Kamar '.str_pad($match[1], 2, '0', STR_PAD_LEFT);
                    $room = Room::query()->where('name', $name)->first();
                    $attributes = [
                        'ac_type' => $row['tipe'] ?? null,
                        'bathroom' => $row['kamar_mandi'] ?? null,
                        'size_m2' => $row['ukuran_m2'] ?? null,
                        'floor' => $row['lantai'] ?? null,
                    ];
                    if (!$room) {
                        $room = Room::query()->create([
                            'name' => $name,
                            'price' => (int) ($row['tarif_normal_per_bulan'] ?? 0),
                            ...$attributes,
                        ]);
                        $addedRooms++;
                    } else {
                        $changes = [];
                        foreach ($attributes as $key => $value) {
                            if ($room->{$key} === null && $value !== null && $value !== '') $changes[$key] = $value;
                            elseif ($value !== null && $value !== '' && (string) $room->{$key} !== (string) $value) $keptRoomValues++;
                        }
                        if ($changes) { $room->update($changes); $updatedRooms++; }
                    }
                    $roomIds[$code] = $room->id;
                }

                $tenure = Tenant::query()->where('source', '!=', 'sintetis')->get(['room_id', 'started_at', 'contract_ends_at', 'moved_out_at'])
                    ->groupBy('room_id')->map(fn ($rows) => $rows->map(fn ($tenant) => [
                        CarbonImmutable::parse($tenant->started_at)->toDateString(),
                        ($tenant->contract_ends_at ?? $tenant->moved_out_at)?->toDateString(),
                    ]));
                $addedContracts = $skippedContracts = 0;
                foreach ($this->rows($sheets['Kontrak_Penghuni']) as $row) {
                    $code = trim($row['id_kontrak'] ?? '');
                    $roomId = $roomIds[trim($row['id_kamar'] ?? '')] ?? null;
                    if (!$code || !$roomId || DB::table('tenant_contracts')->where('imported_code', $code)->exists()) { $skippedContracts++; continue; }
                    $start = $this->date($row['tgl_mulai'] ?? '');
                    $end = $this->date($row['tgl_selesai'] ?? '');
                    if (!$start || !$end || $end > now('Asia/Jakarta')->toDateString()) { $skippedContracts++; continue; }
                    $overlap = $tenure->get($roomId, collect())->contains(fn ($period) =>
                        $start <= ($period[1] ?? '9999-12-31') && $end >= $period[0]
                    );
                    if ($overlap) { $skippedContracts++; continue; }
                    DB::table('tenant_contracts')->insert([
                        'tenant_id' => null,
                        'tenant_code' => $row['id_penghuni'] ?? null,
                        'imported_code' => $code,
                        'room_id' => $roomId,
                        'started_at' => $start,
                        'ends_at' => $end,
                        'duration_months' => (int) ($row['durasi_bln'] ?? 0) ?: null,
                        'monthly_rent' => (int) ($row['tarif_per_bulan'] ?? 0),
                        'decision' => $row['keputusan'] ?? 'Belum diputuskan',
                        'kind' => $row['jenis_kontrak'] ?? 'Baru',
                        'source' => 'impor_excel',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $addedContracts++;
                }

                $addedProfiles = 0;
                if (!DB::table('sim_cost_profiles')->exists()) {
                    $fixed = $this->byMonth($sheets['Biaya_Tetap']);
                    $variable = $this->byMonth($sheets['Biaya_Variabel']);
                    $months = array_intersect(array_keys($fixed), array_keys($variable));
                    sort($months);
                    foreach ($months as $index => $month) {
                        $f = $fixed[$month]; $v = $variable[$month];
                        DB::table('sim_cost_profiles')->insert([
                            'version' => $index + 1,
                            'fixed_costs' => json_encode([
                                'gaji_penjaga' => (int) $f['Gaji penjaga'], 'wifi' => (int) $f['Wi-Fi'],
                                'sampah_keamanan' => (int) $f['Sampah & keamanan'], 'listrik_umum' => (int) $f['Listrik area umum'],
                                'cadangan_perawatan' => (int) $f['Cadangan PBB & perawatan'],
                            ]),
                            'variable_costs' => json_encode([
                                'listrik_ac' => (int) $v['Listrik / kamar AC'], 'listrik_nonac' => (int) $v['Listrik / kamar Non-AC'],
                                'air' => (int) $v['Air / kamar'], 'laundry' => (int) $v['Laundry sprei / kamar'],
                                'kebersihan' => (int) $v['Kebersihan / kamar'],
                            ]),
                            'effective_at' => $month.'-01', 'source' => 'impor_excel',
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        $addedProfiles++;
                    }
                }

                return compact('addedRooms', 'updatedRooms', 'keptRoomValues', 'addedContracts', 'skippedContracts', 'addedProfiles');
            });

            $this->info('Baseline operasional berhasil diproses.');
            foreach ($result as $label => $count) $this->line($label.': '.$count);
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    private function rows(array $rows): array
    {
        $header = array_shift($rows);
        $headers = array_map(fn ($value) => trim((string) $value), $header ?? []);
        $items = [];
        foreach ($rows as $row) {
            if (!array_filter($row, fn ($value) => trim((string) $value) !== '')) continue;
            $items[] = array_combine($headers, array_pad($row, count($headers), ''));
        }
        return $items;
    }

    private function date(string $value): ?string
    {
        if ($value === '') return null;
        return is_numeric($value)
            ? CarbonImmutable::create(1899, 12, 30, 0, 0, 0, 'Asia/Jakarta')->addDays((int) $value)->toDateString()
            : CarbonImmutable::parse($value, 'Asia/Jakarta')->toDateString();
    }

    private function byMonth(array $rows): array
    {
        $items = $this->rows($rows);
        $months = [];
        foreach ($items as $row) {
            $month = $this->date($row['Bulan'] ?? '');
            if ($month) $months[substr($month, 0, 7)] = $row;
        }
        return $months;
    }
}

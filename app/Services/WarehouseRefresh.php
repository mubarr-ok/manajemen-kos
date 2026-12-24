<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

class WarehouseRefresh
{
    public function refresh(): array
    {
        $started = microtime(true);
        $runId = DB::table('dw_refresh_runs')->insertGetId(['started_at' => now(), 'status' => 'running', 'created_at' => now(), 'updated_at' => now()]);

        try {
            $counts = DB::transaction(function () {
                DB::table('dw_fact_hunian')->delete();
                DB::table('dw_fact_pembayaran')->delete();
                DB::table('dw_dim_penghuni')->delete();
                DB::table('dw_dim_kamar')->delete();
                DB::table('dw_dim_waktu')->delete();

                $rooms = Room::orderBy('id')->get()->keyBy('id');
                $roomNames = $rooms->pluck('name')->all();
                foreach (Tenant::whereNotNull('room_name')->pluck('room_name') as $name) $roomNames[] = $name;
                foreach (Payment::whereNotNull('room_name')->pluck('room_name') as $name) $roomNames[] = $name;
                $roomNames = array_values(array_unique(array_filter($roomNames)));
                $roomDimensions = [];
                foreach ($roomNames as $name) {
                    $room = $rooms->firstWhere('name', $name);
                    $roomDimensions[$name] = DB::table('dw_dim_kamar')->insertGetId([
                        'room_id' => $room?->id,
                        'nomor_kamar' => $name,
                        'tarif_bulanan' => $room?->price ?? 0,
                    ]);
                }

                $tenantDimensions = [];
                foreach (Tenant::orderBy('id')->get() as $tenant) {
                    $tenantDimensions[$tenant->id] = DB::table('dw_dim_penghuni')->insertGetId([
                        'tenant_id' => $tenant->id,
                        'kode_anonim' => 'P-'.strtoupper(substr(hash_hmac('sha256', (string) $tenant->id, (string) config('app.key')), 0, 12)),
                        'tanggal_mulai' => $tenant->started_at->toDateString(),
                        'aktif' => $tenant->source !== 'sintetis' && $tenant->moved_out_at === null,
                    ]);
                }

                $payments = Payment::with('tenant')->orderBy('id')->get();
                foreach ($payments as $payment) {
                    $date = CarbonImmutable::parse($payment->paid_at);
                    $dateId = DB::table('dw_dim_waktu')->where('tanggal', $date->toDateString())->value('id');
                    if (!$dateId) $dateId = DB::table('dw_dim_waktu')->insertGetId([
                        'tanggal' => $date->toDateString(), 'bulan' => $date->month,
                        'kuartal' => (int) ceil($date->month / 3), 'tahun' => $date->year,
                    ]);
                    $tenant = $payment->tenant;
                    $roomName = $payment->room_name ?: $tenant?->room?->name ?: $tenant?->room_name;
                    $dueDay = $tenant?->due_day;
                    $dueDate = $dueDay ? CarbonImmutable::createFromFormat('!Y-m-d', $payment->period.'-01')->day(min((int) $dueDay, 28)) : null;
                    DB::table('dw_fact_pembayaran')->insert([
                        'payment_id' => $payment->id,
                        'tanggal_id' => $dateId,
                        'kamar_id' => $roomDimensions[$roomName] ?? null,
                        'penghuni_id' => $tenantDimensions[$payment->tenant_id],
                        'nominal' => $payment->amount,
                        'periode' => $payment->period,
                        'selisih_hari_jatuh_tempo' => $dueDate ? $dueDate->diffInDays($date, false) : null,
                        'sumber' => $payment->source ?? 'nyata',
                    ]);
                }

                $occupancyRows = 0;
                $tenants = Tenant::operationalSource()->get(['id', 'room_id', 'started_at', 'moved_out_at']);
                $earliest = $tenants->min('started_at');
                foreach (Payment::select('period')->distinct()->pluck('period') as $paymentPeriod) {
                    $candidate = CarbonImmutable::createFromFormat('!Y-m-d', $paymentPeriod.'-01');
                    if (!$earliest || $candidate->lt(CarbonImmutable::parse($earliest)->startOfMonth())) $earliest = $candidate;
                }
                $snapshot = $earliest ? CarbonImmutable::parse($earliest)->startOfMonth() : now()->subMonths(5)->startOfMonth();
                $lastSnapshot = CarbonImmutable::now()->startOfMonth();
                while ($snapshot->lte($lastSnapshot)) {
                    $period = $snapshot->format('Y-m');
                    $monthStart = $snapshot;
                    $monthEnd = $snapshot->endOfMonth();
                    foreach ($rooms as $room) {
                        $occupied = $tenants->contains(fn ($tenant) => $tenant->room_id === $room->id
                            && $tenant->started_at->lte($monthEnd)
                            && (!$tenant->moved_out_at || $tenant->moved_out_at->gte($monthStart)));
                        DB::table('dw_fact_hunian')->insert([
                            'periode' => $period, 'kamar_id' => $roomDimensions[$room->name],
                            'terisi' => $occupied, 'tarif_bulanan' => $room->price,
                        ]);
                        $occupancyRows++;
                    }
                    $snapshot = $snapshot->addMonth();
                }

                return ['payments' => $payments->count(), 'occupancy' => $occupancyRows];
            });

            DB::table('dw_refresh_runs')->where('id', $runId)->update([
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'payment_rows' => $counts['payments'], 'occupancy_rows' => $counts['occupancy'],
                'status' => 'success', 'updated_at' => now(),
            ]);

            return $counts;
        } catch (Throwable $exception) {
            DB::table('dw_refresh_runs')->where('id', $runId)->update([
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'status' => 'failed', 'message' => mb_substr($exception->getMessage(), 0, 2000), 'updated_at' => now(),
            ]);
            throw $exception;
        }
    }
}

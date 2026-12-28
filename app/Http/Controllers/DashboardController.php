<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\WarehouseRefresh;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __invoke(Request $request, WarehouseRefresh $warehouse): View
    {
        $lastRefresh = DB::table('dw_refresh_runs')->where('status', 'success')->latest('id')->value('updated_at');
        $latestOperationalChange = collect([
            DB::table('rooms')->max('updated_at'),
            DB::table('tenants')->max('updated_at'),
            DB::table('payments')->max('updated_at'),
        ])->filter()->max();
        if (!$lastRefresh || ($latestOperationalChange && CarbonImmutable::parse($latestOperationalChange)->gt(CarbonImmutable::parse($lastRefresh)))) {
            try {
                $warehouse->refresh();
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $latestWarehouseRun = DB::table('dw_refresh_runs')->latest('id')->first();
        $lastSuccessfulWarehouseRun = DB::table('dw_refresh_runs')->where('status', 'success')->latest('id')->first();
        $warehouseRefreshWarning = $latestWarehouseRun && $latestWarehouseRun->status !== 'success'
            ? 'Pembaruan ringkasan data belum berhasil. '.($lastSuccessfulWarehouseRun
                ? 'Angka memakai data terakhir yang berhasil diperbarui pada '.CarbonImmutable::parse($lastSuccessfulWarehouseRun->updated_at)->translatedFormat('d M Y, H.i').'.'
                : 'Belum ada data warehouse yang berhasil dimuat.')
            : null;

        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'room_type' => ['nullable', 'in:AC,Non-AC,unassigned'],
            'bathroom' => ['nullable', 'in:Dalam,Luar,unassigned'],
        ]);
        $today = CarbonImmutable::today();
        $currentPeriod = $today->format('Y-m');
        $period = $filters['period'] ?? $currentPeriod;
        $previousPeriod = CarbonImmutable::createFromFormat('!Y-m-d', $period.'-01')->subMonth()->format('Y-m');
        $roomType = $filters['room_type'] ?? null;
        $bathroom = $filters['bathroom'] ?? null;
        $hasRoomFilter = (bool) ($roomType || $bathroom);
        $selectedRoomIds = Room::query()
            ->when($roomType === 'unassigned', fn ($q) => $q->whereNull('ac_type'))
            ->when(in_array($roomType, ['AC', 'Non-AC'], true), fn ($q) => $q->where('ac_type', $roomType))
            ->when($bathroom === 'unassigned', fn ($q) => $q->whereNull('bathroom'))
            ->when(in_array($bathroom, ['Dalam', 'Luar'], true), fn ($q) => $q->where('bathroom', $bathroom))
            ->pluck('id');
        $roomDimensionIds = DB::table('dw_dim_kamar')
            ->when($hasRoomFilter, fn ($query) => $query->whereIn('room_id', $selectedRoomIds))
            ->pluck('id');

        $roomStats = DB::table('dw_fact_hunian')->where('periode', $period)->whereIn('kamar_id', $roomDimensionIds)
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(terisi), 0) as occupied')->first();
        $roomCount = (int) ($roomStats->total ?? 0);
        $occupiedCount = (int) ($roomStats->occupied ?? 0);
        $incomeFor = fn (string $month) => (int) DB::table('dw_fact_pembayaran')
            ->join('dw_dim_kamar', 'dw_fact_pembayaran.kamar_id', '=', 'dw_dim_kamar.id')
            ->where('dw_fact_pembayaran.periode', $month)
            ->where('dw_fact_pembayaran.sumber', '!=', 'sintetis')
            ->whereIn('dw_fact_pembayaran.kamar_id', $roomDimensionIds)
            ->sum('dw_fact_pembayaran.nominal');
        $income = $incomeFor($period);
        $lastMonthIncome = $incomeFor($previousPeriod);
        // Follow-ups stay anchored to today even when the analytics period is changed.
        $activeTenants = Tenant::with(['room', 'payments' => fn ($q) => $q->where('period', $currentPeriod)->where('source', '!=', 'sintetis')])
            ->operationallyActive()->when($hasRoomFilter, fn ($query) => $query->whereIn('room_id', $selectedRoomIds))->get();
        $unpaidTenants = $activeTenants->filter(fn ($tenant) => !$tenant->payments->isNotEmpty())->values();
        $periodStart = CarbonImmutable::createFromFormat('!Y-m-d', $period.'-01');
        $periodEnd = $periodStart->endOfMonth();
        $periodTenants = Tenant::operationalSource()->whereDate('started_at', '<=', $periodEnd->toDateString())
            ->where(fn ($q) => $q->whereNull('moved_out_at')->orWhereDate('moved_out_at', '>=', $periodStart->toDateString()))
            ->when($hasRoomFilter, fn ($query) => $query->whereIn('room_id', $selectedRoomIds))->with('room')->get();
        $paidTenantIds = Payment::whereIn('tenant_id', $periodTenants->pluck('id'))
            ->where('period', $period)->where('source', '!=', 'sintetis')->pluck('tenant_id')->all();
        $periodUnpaidTenants = $periodTenants->whereNotIn('id', $paidTenantIds);
        $unpaidTotal = (int) $periodUnpaidTenants->sum(fn ($tenant) => $tenant->room?->price ?? 0);
        $dueSoonTenants = collect();
        foreach ($unpaidTenants as $tenant) {
            $dueDate = $tenant->dueDateFor($currentPeriod);
            if (!$dueDate) continue;
            $tenant->setAttribute('is_overdue', $dueDate->lt($today));
            if ($tenant->is_overdue) $dueDate = $dueDate->addMonth();
            if ($dueDate->between($today, $today->addDays(7))) {
                $tenant->setAttribute('next_due_at', $dueDate);
                $dueSoonTenants->push($tenant);
            }
        }
        $contractWindowStart = now()->startOfDay();
        $contractWindowEnd = now()->addDays(30)->endOfDay();
        $endingContracts = $activeTenants->filter(fn ($tenant) => $tenant->contract_ends_at && $tenant->contract_ends_at->between($contractWindowStart, $contractWindowEnd));

        $trendLabels = $incomeTrend = [];
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = CarbonImmutable::createFromFormat('!Y-m-d', $period.'-01')->subMonths($offset);
            $trendLabels[] = $month->translatedFormat('M y');
            $incomeTrend[] = $incomeFor($month->format('Y-m'));
        }

        $periodTenants->load(['payments' => fn ($q) => $q->where('period', $period)->where('source', '!=', 'sintetis')]);
        $onTimeCount = $lateCount = 0;
        $hasMissingDueDay = false;
        foreach ($periodTenants as $tenant) {
            $payment = $tenant->payments->first();
            $dueDate = $payment ? $payment->due_date : $tenant->dueDateFor($period);
            if (!$dueDate) {
                $hasMissingDueDay = true;
                continue;
            }

            if ($dueDate->lt($payment?->paid_at ?? $today)) {
                $lateCount++;
            } elseif ($payment) {
                $onTimeCount++;
            }
        }
        $timelinessTotal = $onTimeCount + $lateCount;
        $onTimePercent = !$hasMissingDueDay && $timelinessTotal ? (int) round($onTimeCount / $timelinessTotal * 100) : null;

        $rooms = Room::with(['tenants' => fn ($q) => $q->operationallyActive()])
            ->withCount(['tenants as active_tenants_count' => fn ($q) => $q->operationallyActive()])
            ->whereIn('id', $selectedRoomIds)
            ->orderBy('name')->get();
        $currentRooms = $rooms;
        $currentRoomCount = $currentRooms->count();
        $currentOccupiedCount = $currentRooms->filter(fn ($room) => $room->active_tenants_count > 0)->count();
        $availableRoomCount = max(0, $currentRoomCount - $currentOccupiedCount);
        $payments = Payment::with('tenant.room')->where('period', $period)->where('source', '!=', 'sintetis')
            ->when($hasRoomFilter, fn ($query) => $query->whereHas('tenant', fn ($tenant) => $tenant->whereIn('room_id', $selectedRoomIds)))
            ->latest('paid_at')->take(5)->get();

        $periodUnpaidCount = $periodUnpaidTenants->count();
        $periodOptions = collect(range(0, 23))->mapWithKeys(function (int $offset): array {
            $month = CarbonImmutable::now()->startOfMonth()->subMonths($offset);
            return [$month->format('Y-m') => $month->translatedFormat('F Y')];
        });
        if (!$periodOptions->has($period)) {
            $selectedMonth = CarbonImmutable::createFromFormat('!Y-m', $period);
            $periodOptions->put($period, $selectedMonth->translatedFormat('F Y'));
        }
        return view('dashboard', compact('period', 'periodOptions', 'roomType', 'bathroom', 'roomCount', 'occupiedCount', 'currentRoomCount', 'currentOccupiedCount', 'availableRoomCount', 'income', 'lastMonthIncome', 'unpaidTenants', 'unpaidTotal', 'periodUnpaidCount', 'activeTenants', 'dueSoonTenants', 'endingContracts', 'rooms', 'payments', 'trendLabels', 'incomeTrend', 'onTimeCount', 'lateCount', 'onTimePercent', 'timelinessTotal', 'lastSuccessfulWarehouseRun', 'warehouseRefreshWarning'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $rooms = Room::with(['tenants' => fn ($query) => $query->whereNull('moved_out_at')])->withCount(['tenants' => fn ($query) => $query->whereNull('moved_out_at')])->orderBy('name')->get();
        $payments = Payment::with('tenant.room')->latest('paid_at')->take(5)->get();
        $month = now()->format('Y-m');
        $activeTenants = Tenant::with('room')->whereNull('moved_out_at')->get();
        $paidKeys = Payment::whereIn('tenant_id', $activeTenants->pluck('id'))->get(['tenant_id', 'period'])->mapWithKeys(fn ($payment) => [$payment->tenant_id.'|'.$payment->period => true]);
        $unpaidTenants = $activeTenants->filter(fn ($tenant) => !$paidKeys->has($tenant->id.'|'.$month))->values();
        $unpaidTotal = $unpaidTenants->sum(fn ($tenant) => (int) $tenant->room->price);
        $dueSoonTenants = collect();
        foreach ($activeTenants as $tenant) {
            $dueDay = min((int) $tenant->due_day, 28);
            $dueDate = now()->copy()->startOfMonth()->day($dueDay);
            if ($dueDate->lt(now()->startOfDay())) $dueDate->addMonth()->day($dueDay);
            $duePeriod = $dueDate->format('Y-m');
            if ($dueDate->between(now()->startOfDay(), now()->addDays(7)->endOfDay()) && !$paidKeys->has($tenant->id.'|'.$duePeriod)) {
                $tenant->setAttribute('next_due_at', $dueDate);
                $dueSoonTenants->push($tenant);
            }
        }
        $endingContracts = $activeTenants->filter(fn ($tenant) => $tenant->contract_ends_at && $tenant->contract_ends_at->between(now(), now()->addDays(30)));
        $lastMonthIncome = Payment::where('period', now()->subMonth()->format('Y-m'))->sum('amount');

        return view('dashboard', [
            'roomCount' => Room::count(),
            'occupiedCount' => Tenant::whereNull('moved_out_at')->distinct('room_id')->count('room_id'),
            'tenantCount' => Tenant::whereNull('moved_out_at')->count(),
            'income' => Payment::where('period', $month)->sum('amount'),
            'rooms' => $rooms,
            'payments' => $payments,
            'activeTenants' => $activeTenants,
            'unpaidTenants' => $unpaidTenants,
            'unpaidTotal' => $unpaidTotal,
            'dueSoonTenants' => $dueSoonTenants,
            'endingContracts' => $endingContracts,
            'lastMonthIncome' => $lastMonthIncome,
        ]);
    }
}

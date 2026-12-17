<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SimulationController extends Controller
{
    public function index(Request $request): View
    {
        $occupied = Tenant::whereNull('moved_out_at')->with('room')->get();
        $data = $request->validate([
            'scenario' => ['nullable', 'in:increase,renovation'],
            'increase' => ['nullable', 'numeric', 'between:0,30'],
            'vacancies' => ['nullable', 'integer', 'min:0', 'max:'.$occupied->count()],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'empty_months' => ['nullable', 'integer', 'min:0', 'max:36'],
            'new_price' => ['nullable', 'integer', 'min:0'],
        ]);
        $scenario = $data['scenario'] ?? 'increase';
        $calculated = $scenario === 'increase'
            ? isset($data['increase'], $data['vacancies'])
            : isset($data['room_id'], $data['cost'], $data['empty_months'], $data['new_price']);
        $baseline = (int) $occupied->sum(fn ($tenant) => $tenant->room?->price ?? 0);
        $average = $occupied->count() ? (int) round($baseline / $occupied->count()) : 0;
        $vacancies = min((int) ($data['vacancies'] ?? 0), $occupied->count());
        $increase = (float) ($data['increase'] ?? 0);
        $increaseAfter = (int) round(($baseline - $vacancies * $average) * (1 + $increase / 100));
        $room = isset($data['room_id']) ? Room::find($data['room_id']) : null;
        $oldPrice = (int) ($room?->price ?? 0);
        $newPrice = (int) ($data['new_price'] ?? $oldPrice);
        $emptyMonths = (int) ($data['empty_months'] ?? 0);
        $renovationCost = (int) ($data['cost'] ?? 0);
        $lostIncome = $oldPrice * $emptyMonths;
        $totalRenovationCost = $renovationCost + $lostIncome;
        $payback = $newPrice > $oldPrice ? (int) ceil($totalRenovationCost / ($newPrice - $oldPrice)) : null;
        $renovationBefore = $baseline;
        $renovationAfter = $room ? max(0, $baseline - $oldPrice + $newPrice) : $baseline;

        return view('simulations.index', compact('scenario', 'data', 'calculated', 'occupied', 'baseline', 'average', 'vacancies', 'increase', 'increaseAfter', 'room', 'oldPrice', 'newPrice', 'emptyMonths', 'renovationCost', 'lostIncome', 'totalRenovationCost', 'payback', 'renovationBefore', 'renovationAfter') + ['rooms' => Room::orderBy('name')->get()]);
    }
}

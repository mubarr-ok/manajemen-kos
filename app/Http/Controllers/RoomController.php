<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'availability' => ['nullable', 'in:available,occupied'],
            'type' => ['nullable', 'in:AC,Non-AC,unassigned'],
            'bathroom' => ['nullable', 'in:Dalam,Luar,unassigned'],
            'room' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);
        $availability = $filters['availability'] ?? null;
        $type = $filters['type'] ?? null;
        $bathroom = $filters['bathroom'] ?? null;
        $roomId = $filters['room'] ?? null;
        $rooms = Room::withCount('tenants')->withCount(['tenants as active_tenants_count' => fn ($q) => $q->operationallyActive()])
            ->when($roomId, fn (Builder $query) => $query->whereKey($roomId))
            ->when($type === 'unassigned', fn (Builder $query) => $query->whereNull('ac_type'))
            ->when(in_array($type, ['AC', 'Non-AC'], true), fn (Builder $query) => $query->where('ac_type', $type))
            ->when($bathroom === 'unassigned', fn (Builder $query) => $query->whereNull('bathroom'))
            ->when(in_array($bathroom, ['Dalam', 'Luar'], true), fn (Builder $query) => $query->where('bathroom', $bathroom))
            ->when($availability === 'available', fn (Builder $query) => $query->having('active_tenants_count', '=', 0))
            ->when($availability === 'occupied', fn (Builder $query) => $query->having('active_tenants_count', '>', 0))
            ->orderBy('name')->get();

        return view('rooms.index', compact('rooms', 'availability', 'type', 'bathroom', 'roomId'));
    }

    public function show(Room $room): View
    {
        $room->loadCount(['tenants as active_tenants_count' => fn ($query) => $query->operationallyActive()])
            ->load(['tenants' => fn ($query) => $query->where(fn ($source) => $source->whereNull('source')->orWhere('source', '!=', 'sintetis'))
                ->with(['payments' => fn ($payments) => $payments->where(fn ($source) => $source->whereNull('source')->orWhere('source', '!=', 'sintetis'))->latest('paid_at')->limit(6)])
            ->orderByRaw('CASE WHEN moved_out_at IS NULL THEN 0 ELSE 1 END')->orderByDesc('started_at')]);

        return view('rooms.show', compact('room'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        Room::create($data);
        return back()->with('success', 'Kamar ditambahkan.');
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate($this->rules($room));
        $room->update($data);
        return back()->with('success', 'Perubahan kamar disimpan.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->tenants()->operationallyActive()->exists()) {
            return back()->with('error', 'Kamar masih ditempati. Tandai penghuni sudah pindah sebelum menghapus kamar.');
        }
        $room->delete();
        return back()->with('success', 'Kamar dihapus.');
    }

    private function rules(?Room $room = null): array
    {
        $ignore = $room ? ','.$room->id : '';
        return ['name'=>['required','string','max:30','unique:rooms,name'.$ignore], 'price'=>['required','integer','min:0'],
            'description'=>['nullable','string','max:500'], 'ac_type'=>['nullable','in:AC,Non-AC'],
            'bathroom'=>['nullable','in:Dalam,Luar'], 'size_m2'=>['nullable','numeric','min:0','max:1000'], 'floor'=>['nullable','integer','min:0','max:100']];
    }
}

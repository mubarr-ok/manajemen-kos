<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        return view('rooms.index', ['rooms' => Room::withCount('tenants')->withCount(['tenants as active_tenants_count' => fn ($q) => $q->whereNull('moved_out_at')])->orderBy('name')->get()]);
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
        if ($room->tenants()->whereNull('moved_out_at')->exists()) {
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

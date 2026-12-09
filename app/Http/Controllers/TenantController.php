<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(): View
    {
        return view('tenants.index', [
            'tenants' => Tenant::with('room')->latest()->paginate(10)->withQueryString(),
            'activeTenantCount' => Tenant::whereNull('moved_out_at')->count(),
            'tenantCount' => Tenant::count(),
            'rooms' => Room::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['room_id' => ['required', 'exists:rooms,id'], 'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:120'], 'started_at' => ['required', 'date'], 'due_day' => ['required', 'integer', 'between:1,28'], 'contract_ends_at' => ['nullable', 'date', 'after_or_equal:started_at']]);
        if (Tenant::where('room_id', $data['room_id'])->whereNull('moved_out_at')->exists()) {
            return back()->withInput()->withErrors(['room_id' => 'Pilih kamar yang belum ditempati.']);
        }
        Tenant::create([...$data, 'room_name' => Room::findOrFail($data['room_id'])->name]);
        return back()->with('success', 'Penghuni ditambahkan.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['room_id' => ['nullable', 'exists:rooms,id'], 'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:120'], 'started_at' => ['required', 'date'], 'moved_out_at' => ['nullable', 'date', 'after_or_equal:started_at'], 'due_day' => ['required', 'integer', 'between:1,28'], 'contract_ends_at' => ['nullable', 'date', 'after_or_equal:started_at']]);
        if (empty($data['room_id']) && empty($data['moved_out_at'])) return back()->withInput()->withErrors(['room_id' => 'Pilih kamar sebelum menandai penghuni masih aktif.']);
        $occupied = !empty($data['room_id']) && Tenant::where('room_id', $data['room_id'])->whereNull('moved_out_at')->where('id', '!=', $tenant->id)->exists();
        if ($occupied && empty($data['moved_out_at'])) return back()->withInput()->withErrors(['room_id' => 'Pilih kamar yang belum ditempati.']);
        if (!empty($data['room_id'])) $data['room_name'] = Room::findOrFail($data['room_id'])->name;
        $tenant->update($data);
        return back()->with('success', 'Perubahan data penghuni disimpan.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['moved_out_at' => now()->toDateString()]);
        return back()->with('success', 'Penghuni ditandai sudah pindah.');
    }
}

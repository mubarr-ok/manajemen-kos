<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $contractFilter = $request->validate(['contract' => ['nullable', 'in:ending']])['contract'] ?? null;
        $tenantsQuery = Tenant::with('room');
        if ($contractFilter === 'ending') {
            $tenantsQuery->operationallyActive()
                ->whereNotNull('contract_ends_at')
                ->whereDate('contract_ends_at', '>=', today())
                ->whereDate('contract_ends_at', '<=', today()->addDays(30))
                ->orderBy('contract_ends_at');
        } else {
            $tenantsQuery->latest();
        }

        return view('tenants.index', [
            'tenants' => $tenantsQuery->paginate(10)->withQueryString(),
            'activeTenantCount' => Tenant::operationallyActive()->count(),
            'tenantCount' => Tenant::count(),
            'rooms' => Room::orderBy('name')->get(),
            'contractFilter' => $contractFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['room_id' => ['required', 'exists:rooms,id'], 'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:120'], 'started_at' => ['required', 'date'], 'due_day' => ['required', 'integer', 'between:1,28'], 'contract_ends_at' => ['nullable', 'date', 'after_or_equal:started_at'], 'monthly_rent'=>['nullable','integer','min:0'], 'contract_duration_months'=>['nullable','integer','min:1','max:120']]);
        if (Tenant::operationallyActive()->where('room_id', $data['room_id'])->exists()) {
            return back()->withInput()->withErrors(['room_id' => 'Pilih kamar yang belum ditempati.']);
        }
        DB::transaction(function () use ($data) {
            $room=Room::findOrFail($data['room_id']);
            $tenant=Tenant::create([...$data, 'monthly_rent'=>$data['monthly_rent']??$room->price, 'room_name' => $room->name]);
            DB::table('tenant_contracts')->insert(['tenant_id'=>$tenant->id,'room_id'=>$room->id,'started_at'=>$tenant->started_at->toDateString(),'ends_at'=>$tenant->contract_ends_at?->toDateString(),'duration_months'=>$tenant->contract_duration_months,'monthly_rent'=>$tenant->monthly_rent,'decision'=>'Belum diputuskan','kind'=>'Baru','source'=>'aplikasi','created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('success', 'Penghuni ditambahkan.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['room_id' => ['nullable', 'exists:rooms,id'], 'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:120'], 'started_at' => ['required', 'date'], 'moved_out_at' => ['nullable', 'date', 'after_or_equal:started_at'], 'due_day' => ['required', 'integer', 'between:1,28'], 'contract_ends_at' => ['nullable', 'date', 'after_or_equal:started_at'], 'monthly_rent'=>['nullable','integer','min:0'], 'contract_duration_months'=>['nullable','integer','min:1','max:120'], 'renewal_decision'=>['nullable','in:Diperpanjang,Tidak diperpanjang,Belum jatuh tempo,Belum diputuskan']]);
        if ($tenant->monthly_rent !== null && isset($data['monthly_rent']) && (int)$data['monthly_rent'] !== (int)$tenant->monthly_rent && $data['started_at'] === $tenant->started_at->toDateString() && (!$tenant->contract_ends_at || $tenant->contract_ends_at->isFuture())) {
            return back()->withInput()->withErrors(['monthly_rent'=>'Tarif kontrak berjalan tidak dapat diubah di tengah periode. Catat tarif baru saat perpanjangan dengan memperbarui tanggal mulai kontrak.']);
        }
        if (empty($data['room_id']) && empty($data['moved_out_at'])) return back()->withInput()->withErrors(['room_id' => 'Pilih kamar sebelum menandai penghuni masih aktif.']);
        $occupied = !empty($data['room_id']) && Tenant::operationallyActive()->where('room_id', $data['room_id'])->where('id', '!=', $tenant->id)->exists();
        if ($occupied && empty($data['moved_out_at'])) return back()->withInput()->withErrors(['room_id' => 'Pilih kamar yang belum ditempati.']);
        if (!empty($data['room_id'])) $data['room_name'] = Room::findOrFail($data['room_id'])->name;
        DB::transaction(function () use ($tenant,$data) {
            $oldStart=$tenant->started_at->toDateString();
            $tenant->update($data);
            $roomId=(int)($data['room_id']??$tenant->room_id);$rent=(int)($data['monthly_rent']??$tenant->monthly_rent??$tenant->room?->price??0);
            $contract=DB::table('tenant_contracts')->where('tenant_id',$tenant->id)->where('started_at',$oldStart)->latest('id')->first();
            if($contract && $oldStart===$tenant->started_at->toDateString()) DB::table('tenant_contracts')->where('id',$contract->id)->update(['room_id'=>$roomId,'ends_at'=>$tenant->contract_ends_at?->toDateString()??$tenant->moved_out_at?->toDateString(),'duration_months'=>$tenant->contract_duration_months,'monthly_rent'=>$rent,'decision'=>$tenant->renewal_decision??'Belum diputuskan','updated_at'=>now()]);
            elseif($contract) {
                DB::table('tenant_contracts')->where('id',$contract->id)->update(['ends_at'=>\Carbon\CarbonImmutable::parse($tenant->started_at)->subDay()->toDateString(),'decision'=>$tenant->renewal_decision??'Diperpanjang','updated_at'=>now()]);
                DB::table('tenant_contracts')->insert(['tenant_id'=>$tenant->id,'room_id'=>$roomId,'started_at'=>$tenant->started_at->toDateString(),'ends_at'=>$tenant->contract_ends_at?->toDateString(),'duration_months'=>$tenant->contract_duration_months,'monthly_rent'=>$rent,'decision'=>'Belum diputuskan','kind'=>'Perpanjangan','source'=>'aplikasi','created_at'=>now(),'updated_at'=>now()]);
            } elseif(!$contract) DB::table('tenant_contracts')->insert(['tenant_id'=>$tenant->id,'room_id'=>$roomId,'started_at'=>$tenant->started_at->toDateString(),'ends_at'=>$tenant->contract_ends_at?->toDateString()??$tenant->moved_out_at?->toDateString(),'duration_months'=>$tenant->contract_duration_months,'monthly_rent'=>$rent,'decision'=>$tenant->renewal_decision??'Belum diputuskan','kind'=>'Baru','source'=>'aplikasi','created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('success', 'Perubahan data penghuni disimpan.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['moved_out_at' => now()->toDateString()]);
        $contractId=DB::table('tenant_contracts')->where('tenant_id',$tenant->id)->orderByDesc('started_at')->value('id');
        if($contractId) DB::table('tenant_contracts')->where('id',$contractId)->update(['ends_at'=>now()->toDateString(),'decision'=>'Tidak diperpanjang','updated_at'=>now()]);
        return back()->with('success', 'Penghuni ditandai sudah pindah.');
    }
}

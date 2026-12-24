<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(): View
    {
        $filters = request()->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tenant' => ['nullable', 'integer', Rule::exists('tenants', 'id')],
            'period' => ['nullable', 'date_format:Y-m'],
            'sort' => ['nullable', Rule::in(['date_desc', 'date_asc', 'name_asc', 'name_desc', 'amount_desc', 'amount_asc', 'period_desc', 'period_asc'])],
        ]);
        $sort = $filters['sort'] ?? 'date_desc';
        $paymentsQuery = Payment::with('tenant.room');

        if (!empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $paymentsQuery->where(function ($query) use ($term) {
                $query->where('note', 'like', $term)
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('room_name', 'like', $term)
                        ->orWhereHas('room', fn ($room) => $room->where('name', 'like', $term)));
            });
        }

        if (!empty($filters['tenant'])) {
            $paymentsQuery->where('tenant_id', $filters['tenant']);
        }

        if (!empty($filters['period'])) {
            $paymentsQuery->where('period', $filters['period']);
        }

        match ($sort) {
            'date_asc' => $paymentsQuery->orderBy('paid_at')->orderBy('id'),
            'name_asc' => $paymentsQuery->orderBy(Tenant::select('name')->whereColumn('tenants.id', 'payments.tenant_id'))->orderByDesc('paid_at'),
            'name_desc' => $paymentsQuery->orderByDesc(Tenant::select('name')->whereColumn('tenants.id', 'payments.tenant_id'))->orderByDesc('paid_at'),
            'amount_desc' => $paymentsQuery->orderByDesc('amount')->orderByDesc('paid_at'),
            'amount_asc' => $paymentsQuery->orderBy('amount')->orderByDesc('paid_at'),
            'period_desc' => $paymentsQuery->orderByDesc('period')->orderByDesc('paid_at'),
            'period_asc' => $paymentsQuery->orderBy('period')->orderByDesc('paid_at'),
            default => $paymentsQuery->orderByDesc('paid_at')->orderByDesc('id'),
        };

        return view('payments.index', [
            'payments' => $paymentsQuery->paginate(10)->withQueryString(),
            'tenants' => Tenant::operationallyActive()->with('room')->orderBy('name')->get(),
            'filterTenants' => Tenant::whereHas('payments')->orderBy('name')->get(),
            'filters' => $filters,
            'sort' => $sort,
            'paymentCount' => Payment::count(),
            'currentMonthIncome' => Payment::where('period', now()->format('Y-m'))->sum('amount'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tenant_id' => ['required', Rule::exists('tenants', 'id')->where(fn ($query) => $query->whereNull('moved_out_at')->where(fn ($source) => $source->whereNull('source')->orWhere('source', '!=', 'sintetis')))],
            'amount' => ['required', 'integer', 'min:1'],
            'period' => ['required', 'date_format:Y-m'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $expectedAmount = 0;
        DB::transaction(function () use ($data, &$expectedAmount) {
            $tenant = Tenant::with('room')->whereKey($data['tenant_id'])->lockForUpdate()->firstOrFail();

            if ($tenant->moved_out_at || $tenant->source === 'sintetis' || !$tenant->room) {
                throw ValidationException::withMessages(['tenant_id' => 'Pilih penghuni aktif dengan kamar yang masih terdaftar.']);
            }

            $alreadyRecorded = Payment::where('tenant_id', $tenant->id)
                ->where('period', $data['period'])
                ->exists();

            if ($alreadyRecorded) {
                throw ValidationException::withMessages(['period' => 'Pembayaran penghuni ini untuk periode tersebut sudah tercatat.']);
            }

            $expectedAmount = (int) ($tenant->monthly_rent ?? $tenant->room->price);
            Payment::create([
                ...$data,
                'source' => 'nyata',
                'tenant_name' => $tenant->name,
                'room_name' => $tenant->room->name,
            ]);
        });

        $redirect = back()->with('success', 'Pembayaran dicatat.');
        if ((int) $data['amount'] !== $expectedAmount) {
            $redirect->with('warning', 'Nominal pembayaran berbeda dari tarif sewa Rp '.number_format($expectedAmount, 0, ',', '.').'. Pastikan jumlah yang dicatat sesuai pembayaran yang diterima.');
        }

        return $redirect;
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $payment->delete();
        return back()->with('success', 'Catatan pembayaran dihapus.');
    }
}

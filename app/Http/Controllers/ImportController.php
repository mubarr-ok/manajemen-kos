<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\PaymentImportReader;
use App\Services\WarehouseRefresh;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ImportController extends Controller
{
    private const MAX_REVIEW_BATCHES = 10;

    public function index(): View
    {
        return view('imports.index', ['batches' => ImportBatch::withCount('rows')->latest()->paginate(10)]);
    }

    public function template()
    {
        return response(implode(',', PaymentImportReader::HEADERS)."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=koskita-template-pembayaran.csv',
        ]);
    }

    public function store(Request $request, PaymentImportReader $reader): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120']]);

        if (ImportBatch::where('user_id', $request->user()->id)->where('status', 'review')->count() >= self::MAX_REVIEW_BATCHES) {
            return back()->withErrors(['file' => 'Selesaikan atau hapus batch impor yang masih menunggu pemeriksaan sebelum mengunggah berkas baru.']);
        }

        try {
            $rows = $reader->read($request->file('file'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()])->withInput();
        }

        $batch = DB::transaction(function () use ($request, $rows) {
            // Serialize batch creation per owner so simultaneous uploads cannot
            // exceed the number of pending review batches.
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            if (ImportBatch::where('user_id', $request->user()->id)->where('status', 'review')->count() >= self::MAX_REVIEW_BATCHES) {
                return null;
            }

            $batch = ImportBatch::create([
                'code' => 'TEMP-'.str()->random(8),
                'user_id' => $request->user()->id,
                'filename' => mb_substr($request->file('file')->getClientOriginalName(), 0, 255),
                'status' => 'review',
            ]);
            $batch->update(['code' => 'IMP-'.str_pad((string) $batch->id, 4, '0', STR_PAD_LEFT)]);

            foreach ($rows as $row) {
                [$status, $reason] = $this->validateRow($row['values']);
                ImportRow::create([
                    'import_batch_id' => $batch->id,
                    'row_number' => $row['row_number'],
                    'raw_data' => $row['values'],
                    'status' => $status,
                    'reason' => $reason,
                ]);
            }

            $batch->update([
                'valid_rows' => $batch->rows()->where('status', 'valid')->count(),
                'skipped_rows' => $batch->rows()->where('status', 'skipped')->count(),
            ]);
            return $batch;
        });

        if (!$batch) {
            return back()->withErrors(['file' => 'Selesaikan atau hapus batch impor yang masih menunggu pemeriksaan sebelum mengunggah berkas baru.']);
        }

        return redirect()->route('imports.show', $batch)->with('success', 'Berkas siap diperiksa sebelum pembayaran ditambahkan.');
    }

    public function show(ImportBatch $batch): View
    {
        return view('imports.show', [
            'batch' => $batch,
            'rows' => $batch->rows()->orderBy('row_number')->paginate(25),
            'validCount' => $batch->rows()->where('status', 'valid')->count(),
            'invalidCount' => $batch->rows()->where('status', 'invalid')->count(),
            'skippedCount' => $batch->rows()->where('status', 'skipped')->count(),
        ]);
    }

    public function cancel(Request $request, ImportBatch $batch): RedirectResponse
    {
        abort_unless($batch->user_id === null || (int) $batch->user_id === (int) $request->user()->id, 404);

        $cancelled = DB::transaction(function () use ($batch) {
            $lockedBatch = ImportBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($lockedBatch->status !== 'review') return false;

            $lockedBatch->update(['status' => 'cancelled']);
            return true;
        });

        if (!$cancelled) return back()->with('error', 'Batch ini sudah selesai atau dibatalkan.');

        return redirect()->route('imports.index')->with('success', 'Pemeriksaan dibatalkan. Tidak ada pembayaran yang ditambahkan.');
    }

    public function confirm(Request $request, ImportBatch $batch, WarehouseRefresh $warehouse): RedirectResponse
    {
        abort_unless($batch->user_id === null || (int) $batch->user_id === (int) $request->user()->id, 404);
        if ($batch->status !== 'review') return back()->with('error', 'Batch ini sudah selesai diproses.');
        if ($batch->rows()->where('status', 'invalid')->exists() && !$request->boolean('skip_invalid')) {
            return back()->withErrors(['import' => 'Lewati baris bermasalah atau unggah ulang berkas sebelum melanjutkan.']);
        }

        try {
            $result = DB::transaction(function () use ($batch) {
                $batch->refresh();
                if ($batch->status !== 'review') throw new RuntimeException('Batch ini sudah diproses.');
                $validRows = $batch->rows()->where('status', 'valid')->orderBy('row_number')->get();
                $inserted = 0;
                $skipped = $batch->rows()->where('status', 'skipped')->count();
                $invalidRows = $batch->rows()->where('status', 'invalid')->get();
                foreach ($invalidRows as $invalidRow) $invalidRow->update(['status' => 'skipped']);
                $skipped += $invalidRows->count();

                foreach ($validRows as $row) {
                    $data = $row->raw_data;
                    $tenant = $this->findTenant($data['nomor_kamar'], $data['nama_penghuni']);
                    if (!$tenant) throw new RuntimeException('Data penghuni berubah setelah pratinjau. Unggah ulang berkas.');
                    if (Payment::where('tenant_id', $tenant->id)->where('period', $data['periode'])->exists()) {
                        $row->update(['status' => 'skipped', 'reason' => 'Pembayaran periode penghuni sudah tercatat.']);
                        $skipped++;
                        continue;
                    }

                    Payment::create([
                        'tenant_id' => $tenant->id,
                        'amount' => (int) $data['nominal'],
                        'period' => $data['periode'],
                        'paid_at' => $data['tanggal_bayar'],
                        'note' => 'Diimpor dari '.$batch->code,
                        'import_batch_id' => $batch->id,
                        'source' => 'nyata',
                        'tenant_name' => $tenant->name,
                        'room_name' => $data['nomor_kamar'],
                    ]);
                    $inserted++;
                }

                $batch->update(['status' => 'completed', 'valid_rows' => $inserted, 'skipped_rows' => $skipped]);
                return compact('inserted', 'skipped');
            });
        } catch (Throwable $exception) {
            Log::error('Batch pembayaran gagal diproses.', ['batch' => $batch->code, 'exception' => $exception]);
            return back()->with('import_error', 'Data belum disimpan. Periksa kembali file atau coba proses batch ini lagi. Jika masalah berlanjut, hubungi administrator.');
        }

        try {
            $warehouse->refresh();
        } catch (Throwable) {
            return redirect()->route('imports.show', $batch)->with('success', "Impor selesai: {$result['inserted']} pembayaran ditambahkan, {$result['skipped']} dilewati. Pembaruan analitik tertunda; jalankan php artisan dw:refresh.");
        }

        return redirect()->route('imports.show', $batch)->with('success', "Impor selesai: {$result['inserted']} baris ditambahkan, {$result['skipped']} dilewati.");
    }

    private function validateRow(array $data): array
    {
        $dateValid = $this->validDate($data['tanggal_bayar'] ?? '');
        $periodValid = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) ($data['periode'] ?? '')) === 1;
        $amountValid = ctype_digit((string) ($data['nominal'] ?? '')) && (int) $data['nominal'] > 0;
        if (!$dateValid) return ['invalid', 'Tanggal pembayaran kosong atau formatnya tidak valid.'];
        if (trim((string) ($data['nomor_kamar'] ?? '')) === '') return ['invalid', 'Nomor kamar wajib diisi sesuai nama kamar di aplikasi.'];
        if (!$periodValid) return ['invalid', 'Periode harus memakai format YYYY-MM.'];
        if (!$amountValid) return ['invalid', 'Nominal harus berupa bilangan bulat lebih dari nol.'];
        $tenant = $this->findTenant($data['nomor_kamar'], $data['nama_penghuni']);
        if (!$tenant) return ['invalid', 'Nama penghuni tidak cocok dengan kamar tersebut.'];
        if (Payment::where('tenant_id', $tenant->id)->where('period', $data['periode'])->exists()) return ['skipped', 'Pembayaran untuk penghuni dan periode ini sudah tercatat.'];
        return ['valid', null];
    }

    private function validDate(string $value): bool
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            return $date !== false && $date->format('Y-m-d') === $value;
        } catch (\Throwable) {
            return false;
        }
    }

    private function findTenant(string $roomName, string $tenantName): ?Tenant
    {
        return Tenant::where('name', trim($tenantName))
            ->where(function ($query) use ($roomName) {
                $query->where('room_name', trim($roomName))->orWhereHas('room', fn ($room) => $room->where('name', trim($roomName)));
            })->orderByDesc('id')->first();
    }
}

@extends('layouts.app', ['title' => $batch->code])

@section('content')
    @if(session('import_error'))
        <dialog class="room-edit-dialog confirm-dialog import-error-dialog" aria-labelledby="import-error-title">
            <div class="confirm-content"><span class="confirm-mark error-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8v5m0 4h.01M10 3h4l8 17H2z"/></svg></span><div class="confirm-copy"><h2 id="import-error-title">Impor belum selesai</h2><p>{{ session('import_error') }}</p></div><div class="confirm-actions"><a class="button outline" href="{{ route('imports.index') }}">Tutup</a><form method="POST" action="{{ route('imports.confirm', $batch) }}">@csrf @if($invalidCount)<input type="hidden" name="skip_invalid" value="1">@endif<button class="button primary" type="submit">Coba lagi</button></form></div></div>
        </dialog>
    @endif
    <div class="page-heading">
        <div><a href="{{ route('imports.index') }}" class="text-link">← Kembali ke impor</a><h1>{{ $batch->status === 'completed' ? 'Hasil impor' : ($batch->status === 'cancelled' ? 'Impor dibatalkan' : 'Periksa data') }}</h1><p>{{ $batch->code }} · {{ $batch->filename }}</p></div>
        @if($batch->status === 'review')<div class="page-heading-actions"><a class="button secondary" href="{{ route('imports.template') }}">Unduh template</a><button class="button outline" type="button" onclick="document.getElementById('cancel-import-dialog').showModal()">Batalkan pemeriksaan</button></div>@endif
    </div>

    <section class="import-summary-grid" aria-label="Ringkasan impor">
        <article class="panel"><span>Baris siap ditambahkan</span><strong>{{ $validCount }}</strong></article>
        <article class="panel"><span>Baris bermasalah</span><strong>{{ $invalidCount }}</strong></article>
        <article class="panel"><span>Baris dilewati</span><strong>{{ $skippedCount }}</strong></article>
    </section>

    @if($batch->status === 'completed')
        <section class="panel import-result-panel" role="status"><span class="status occupied"><i></i>Impor selesai</span><h2>{{ $batch->valid_rows }} pembayaran ditambahkan</h2><p>{{ $batch->skipped_rows }} baris dilewati. Sumber pembayaran disimpan sebagai data nyata dengan kode batch {{ $batch->code }}.</p><a class="button primary" href="{{ route('payments.index') }}">Lihat riwayat pembayaran</a></section>
    @elseif($batch->status === 'cancelled')
        <section class="panel import-result-panel" role="status"><span class="status warning"><i></i>Pemeriksaan dibatalkan</span><h2>Tidak ada pembayaran yang ditambahkan</h2><p>Data pratinjau tetap tersimpan di riwayat impor untuk audit.</p><a class="button outline" href="{{ route('imports.index') }}">Kembali ke riwayat impor</a></section>
    @else
        <section class="panel table-panel import-review-panel">
            <div class="panel-heading"><div><h2>Pratinjau baris</h2><p>Baris bermasalah tidak akan disimpan.</p></div></div>
            <div class="table-scroll"><table>
                <thead><tr><th scope="col">Baris</th><th scope="col">Tanggal bayar</th><th scope="col">Kamar</th><th scope="col">Penghuni</th><th scope="col">Periode</th><th scope="col">Nominal</th><th scope="col">Pemeriksaan</th></tr></thead>
                <tbody>@forelse($rows as $row)
                    @php($data = $row->raw_data)
                    <tr><td data-label="Baris">{{ $row->row_number }}</td><td data-label="Tanggal bayar">{{ $data['tanggal_bayar'] ?? '—' }}</td><td data-label="Kamar">{{ $data['nomor_kamar'] ?? '—' }}</td><td data-label="Penghuni">{{ $data['nama_penghuni'] ?? '—' }}</td><td data-label="Periode">{{ $data['periode'] ?? '—' }}</td><td data-label="Nominal">{{ isset($data['nominal']) ? 'Rp '.number_format((int) $data['nominal'], 0, ',', '.') : '—' }}</td><td data-label="Pemeriksaan"><span class="status {{ $row->status === 'valid' ? 'occupied' : ($row->status === 'skipped' ? 'warning' : 'overdue') }}"><i></i>{{ $row->status === 'valid' ? 'Siap' : ($row->status === 'skipped' ? 'Dilewati' : 'Bermasalah') }}</span>@if($row->reason)<small class="import-row-reason">{{ $row->reason }}</small>@endif</td></tr>
                @empty<tr><td colspan="7">File tidak berisi baris pembayaran.</td></tr>@endforelse</tbody>
            </table></div>
            {{ $rows->onEachSide(1)->links('pagination.koskita') }}
        </section>
        <div class="import-confirm-actions">
            <a class="button outline" href="{{ route('imports.index') }}">Unggah ulang</a>
            <form id="confirm-import-form" method="POST" action="{{ route('imports.confirm', $batch) }}">
                @csrf
                @if($invalidCount)<input type="hidden" name="skip_invalid" value="1">@endif
                <button class="button primary" type="button" onclick="document.getElementById('confirm-import-dialog').showModal()">{{ $validCount ? 'Tambahkan '.$validCount.' pembayaran' : 'Selesaikan pemeriksaan' }}</button>
            </form>
        </div>
        @if($invalidCount)<p class="field-help">Baris bermasalah akan dilewati. Pembayaran yang sudah tercatat untuk periode yang sama juga tidak ditambahkan.</p>@endif
        <dialog class="room-edit-dialog confirm-dialog" id="confirm-import-dialog" aria-labelledby="confirm-import-title" aria-describedby="confirm-import-description">
            <div class="confirm-content"><span class="confirm-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span><div class="confirm-copy"><h2 id="confirm-import-title">Konfirmasi impor</h2><p id="confirm-import-description">{{ $validCount }} pembayaran akan ditambahkan ke riwayat. {{ $invalidCount + $skippedCount }} baris akan dilewati. Setelah disimpan, pembayaran dapat dihapus satu per satu dari riwayat.</p></div><div class="confirm-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Periksa lagi</button><button class="button primary" type="submit" form="confirm-import-form">Konfirmasi impor</button></div></div>
        </dialog>
        <dialog class="room-edit-dialog confirm-dialog" id="cancel-import-dialog" aria-labelledby="cancel-import-title" aria-describedby="cancel-import-description">
            <div class="confirm-content"><span class="confirm-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></span><div class="confirm-copy"><h2 id="cancel-import-title">Batalkan pemeriksaan?</h2><p id="cancel-import-description">Pembayaran tidak akan ditambahkan. Data pratinjau tetap ada di riwayat impor.</p></div><div class="confirm-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Lanjut periksa</button><form method="POST" action="{{ route('imports.cancel', $batch) }}">@csrf<button class="button primary" type="submit">Batalkan impor</button></form></div></div>
        </dialog>
    @endif
@endsection

@section('scripts')
    @if(session('import_error'))<script>document.querySelector('.import-error-dialog')?.showModal();</script>@endif
@endsection

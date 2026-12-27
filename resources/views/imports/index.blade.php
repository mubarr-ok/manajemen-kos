@extends('layouts.app', ['title' => 'Impor data'])

@section('content')
    <div class="page-heading">
        <div><h1>Impor pembayaran</h1><p>Tambahkan riwayat pembayaran dari file CSV atau Excel.</p></div>
        <a class="button secondary" href="{{ route('imports.template') }}">Unduh template</a>
    </div>

    <section class="panel import-upload-panel">
        <div class="panel-heading"><div><h2>Unggah berkas</h2><p>Periksa data sebelum menyimpan. Maksimal 5 MB.</p></div></div>
        <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="import-upload-form">
            @csrf
            <label>Berkas pembayaran
                <input type="file" name="file" accept=".csv,.xlsx" required>
                <small>Kolom template: tanggal_bayar, nomor_kamar, nama_penghuni, periode, nominal.</small>
                @error('file')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <button class="button primary" type="submit" data-loading-label="Mengunggah...">Unggah dan periksa</button>
        </form>
    </section>

    <section class="panel table-panel import-batches-panel">
        <div class="panel-heading"><div><h2>Riwayat impor</h2><p>{{ $batches->total() }} batch tercatat</p></div></div>
        @if($batches->isEmpty())
            <div class="empty-state"><b>Belum ada impor</b><p>Unggah file pembayaran untuk memulai.</p></div>
        @else
            <div class="table-scroll"><table>
                <thead><tr><th scope="col">Kode</th><th scope="col">Nama berkas</th><th scope="col">Tanggal</th><th scope="col">Status</th><th scope="col">Baris valid</th><th scope="col">Dilewati</th><th scope="col">Aksi</th></tr></thead>
                <tbody>@foreach($batches as $batch)
                    <tr><td data-label="Kode"><b>{{ $batch->code }}</b></td><td data-label="Nama berkas">{{ $batch->filename }}</td><td data-label="Tanggal">{{ $batch->created_at->translatedFormat('d M Y') }}</td><td data-label="Status"><span class="status {{ $batch->status === 'completed' ? 'occupied' : ($batch->status === 'cancelled' ? 'warning' : 'info') }}"><i></i>{{ $batch->status === 'completed' ? 'Selesai' : ($batch->status === 'cancelled' ? 'Dibatalkan' : 'Perlu diperiksa') }}</span></td><td data-label="Baris valid">{{ $batch->valid_rows }}</td><td data-label="Dilewati">{{ $batch->skipped_rows }}</td><td data-label="Aksi"><a class="button outline small" href="{{ route('imports.show', $batch) }}">{{ $batch->status === 'review' ? 'Periksa' : 'Lihat' }}</a></td></tr>
                @endforeach</tbody>
            </table></div>
            {{ $batches->onEachSide(1)->links('pagination.koskita') }}
        @endif
    </section>
@endsection

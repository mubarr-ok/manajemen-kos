@extends('layouts.app', ['title' => 'Penghuni'])

@section('content')
    <div class="page-heading">
        <div><h1>Penghuni kos</h1><p>Data penghuni, kamar, dan masa tinggal.</p></div>
        <a href="#form-penghuni" class="button accent">Tambah penghuni</a>
    </div>

    <section class="panel table-panel" aria-labelledby="tenant-list-title">
        <div class="panel-heading"><div><h2 id="tenant-list-title">Daftar penghuni</h2><p>{{ $activeTenantCount }} aktif · {{ $tenantCount }} total</p></div></div>
        <div class="table-scroll">
            <table class="tenants-table">
                <thead><tr><th scope="col">Penghuni</th><th scope="col">Kamar</th><th scope="col">Kontak</th><th scope="col">Mulai tinggal</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    @forelse($tenants as $tenant)
                        <tr>
                            <td><div class="table-person"><div class="payment-avatar" aria-hidden="true">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div><span><b>{{ $tenant->name }}</b>@if($tenant->source === 'sintetis')<small class="cell-sub sample-data-label">Data contoh</small>@endif</span></div></td>
                            <td><span class="room-chip">{{ $tenant->room?->name ?? $tenant->room_name ?? 'Kamar dihapus' }}</span></td>
                            <td><span>{{ $tenant->phone }}</span>@if($tenant->email)<small class="cell-sub">{{ $tenant->email }}</small>@endif</td>
                            <td>{{ $tenant->started_at->translatedFormat('d M Y') }}</td>
                            <td><span class="status {{ $tenant->moved_out_at ? 'left' : 'active' }}"><i></i>{{ $tenant->moved_out_at ? 'Sudah pindah' : 'Aktif' }}</span>@if($tenant->source === 'sintetis')<small class="cell-sub sample-data-label">Contoh</small>@endif</td>
                            <td>
                                <div class="action-group">
                                    <button class="icon-button" type="button" aria-label="Edit {{ $tenant->name }}" title="Edit" onclick="document.getElementById('edit-tenant-{{ $tenant->id }}').showModal()">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4-.8L19 8a2.8 2.8 0 0 0-4-4L4 15z"/></svg>
                                    </button>
                                    @if(!$tenant->moved_out_at)
                                        <button class="icon-button" type="button" title="Tandai pindah" aria-label="Tandai {{ $tenant->name }} sudah pindah" aria-controls="move-tenant-{{ $tenant->id }}" onclick="document.getElementById('move-tenant-{{ $tenant->id }}').showModal()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></button>
                                    @endif
                                </div>
                                @if(!$tenant->moved_out_at)
                                    <dialog class="room-edit-dialog confirm-dialog" id="move-tenant-{{ $tenant->id }}" aria-labelledby="move-tenant-title-{{ $tenant->id }}" aria-describedby="move-tenant-description-{{ $tenant->id }}">
                                        <form class="confirm-content" method="POST" action="{{ route('tenants.destroy', $tenant) }}">
                                            @csrf @method('DELETE')
                                            <span class="confirm-mark neutral" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></span>
                                            <div class="confirm-copy"><h2 id="move-tenant-title-{{ $tenant->id }}">Tandai {{ $tenant->name }} sudah pindah?</h2><p id="move-tenant-description-{{ $tenant->id }}">Riwayat penghuni tetap tersimpan. Kamar ini akan tersedia kembali.</p></div>
                                            <div class="confirm-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="button primary" type="submit">Ya, tandai pindah</button></div>
                                        </form>
                                    </dialog>
                                @endif
                                <dialog class="room-edit-dialog tenant-edit-dialog" id="edit-tenant-{{ $tenant->id }}" aria-labelledby="edit-tenant-title-{{ $tenant->id }}">
                                    <form class="inline-edit" method="POST" action="{{ route('tenants.update', $tenant) }}">
                                        @csrf @method('PUT')
                                        <div class="dialog-heading"><div><h2 id="edit-tenant-title-{{ $tenant->id }}">Edit penghuni</h2><p>Ubah data {{ $tenant->name }}.</p></div><button class="icon-button" type="button" aria-label="Tutup" onclick="this.closest('dialog').close()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
                                        <div class="dialog-fields">
                                            <label>Nama<input name="name" value="{{ $tenant->name }}" required></label>
                                            <label>Nomor telepon<input name="phone" value="{{ $tenant->phone }}" required></label>
                                            <label>Email<input name="email" type="email" value="{{ $tenant->email }}"></label>
                                            <label id="tenant-room-label-{{ $tenant->id }}">Kamar
                                                <div class="select-menu" data-select-menu>
                                                    <select class="select-native" name="room_id" tabindex="-1" aria-hidden="true">
                                                        @if(!$tenant->room_id)<option value="" selected>Kamar sebelumnya dihapus</option>@endif
                                                        @foreach($rooms as $room)<option value="{{ $room->id }}" @selected($tenant->room_id === $room->id)>{{ $room->name }} · Rp {{ number_format($room->price, 0, ',', '.') }}</option>@endforeach
                                                    </select>
                                                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="tenant-room-options-{{ $tenant->id }}" aria-labelledby="tenant-room-label-{{ $tenant->id }} tenant-room-value-{{ $tenant->id }}" aria-required="true">
                                                        <span id="tenant-room-value-{{ $tenant->id }}" data-select-value></span>
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                                    </button>
                                                    <div class="select-options" id="tenant-room-options-{{ $tenant->id }}" role="listbox" aria-label="Pilih kamar" popover="manual" hidden>
                                                        @if(!$tenant->room_id)<button class="select-option" type="button" role="option" data-value="" aria-selected="true"><span class="option-copy"><span>Kamar sebelumnya dihapus</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>@endif
                                                        @foreach($rooms as $room)
                                                            <button class="select-option" type="button" role="option" data-value="{{ $room->id }}" aria-selected="{{ $tenant->room_id === $room->id ? 'true' : 'false' }}"><span class="option-copy"><span>{{ $room->name }}</span><small>· Rp {{ number_format($room->price, 0, ',', '.') }} per bulan</small></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </label>
                                            <label>Mulai tinggal<input name="started_at" type="date" value="{{ $tenant->started_at->format('Y-m-d') }}" required></label>
                                            <label>Tanggal akhir kontrak<input name="contract_ends_at" type="date" value="{{ $tenant->contract_ends_at?->format('Y-m-d') }}"></label>
                                            <label>Tarif sewa bulanan<div class="input-prefix"><span>Rp</span><input name="monthly_rent" type="number" min="0" value="{{ $tenant->monthly_rent ?? $tenant->room?->price ?? 0 }}"></div></label>
                                            <label>Durasi kontrak (bulan)<input name="contract_duration_months" type="number" min="1" max="120" value="{{ $tenant->contract_duration_months }}"></label>
                                            <label>Keputusan kontrak <small>Jika diperpanjang, isi tanggal mulai periode baru.</small><select name="renewal_decision"><option value="Belum diputuskan" @selected(($tenant->renewal_decision ?? 'Belum diputuskan')==='Belum diputuskan')>Belum diputuskan</option><option value="Belum jatuh tempo" @selected($tenant->renewal_decision==='Belum jatuh tempo')>Belum jatuh tempo</option><option value="Diperpanjang" @selected($tenant->renewal_decision==='Diperpanjang')>Diperpanjang</option><option value="Tidak diperpanjang" @selected($tenant->renewal_decision==='Tidak diperpanjang')>Tidak diperpanjang</option></select></label>
                                            <label>Tanggal jatuh tempo tiap bulan<input name="due_day" type="number" inputmode="numeric" min="1" max="28" value="{{ $tenant->due_day }}" required></label>
                                            <label>Tanggal pindah <small>Kosongkan jika masih tinggal</small><input name="moved_out_at" type="date" value="{{ $tenant->moved_out_at?->format('Y-m-d') }}"></label>
                                        </div>
                                        <div class="dialog-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="button primary">Simpan perubahan</button></div>
                                    </form>
                                </dialog>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><b>Belum ada penghuni</b><p>Tambahkan penghuni untuk mengisi daftar ini.</p><a href="#form-penghuni" class="button primary">Tambah penghuni</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $tenants->onEachSide(1)->links('pagination.koskita') }}
    </section>

    <section class="panel form-panel" id="form-penghuni">
        <div class="panel-heading"><div><h2>Tambah penghuni</h2><p>Masukkan nama, kontak, dan kamar yang ditempati.</p></div></div>
        <form method="POST" action="{{ route('tenants.store') }}" class="form-grid">
            @csrf
            <label>Nama lengkap<input name="name" placeholder="Nama penghuni" value="{{ old('name') }}" required></label>
            <label>Nomor telepon<input name="phone" placeholder="08xxxxxxxxxx" value="{{ old('phone') }}" required></label>
            <label>Email <small>(opsional)</small><input name="email" type="email" placeholder="nama@email.com" value="{{ old('email') }}"></label>
            <label id="new-tenant-room-label">Kamar
                <div class="select-menu" data-select-menu>
                    <select class="select-native" name="room_id" tabindex="-1" aria-hidden="true">
                        <option value="">Pilih kamar tersedia</option>
                        @foreach($rooms as $room)@if(!$room->tenants()->whereNull('moved_out_at')->exists())<option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }} · Rp {{ number_format($room->price, 0, ',', '.') }} per bulan</option>@endif @endforeach
                    </select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="new-tenant-room-options" aria-labelledby="new-tenant-room-label new-tenant-room-value" aria-required="true">
                        <span id="new-tenant-room-value" data-select-value></span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="select-options" id="new-tenant-room-options" role="listbox" aria-label="Pilih kamar tersedia" popover="manual" hidden>
                        <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ old('room_id') ? 'false' : 'true' }}">Pilih kamar tersedia<span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        @foreach($rooms as $room)@if(!$room->tenants()->whereNull('moved_out_at')->exists())
                            <button class="select-option" type="button" role="option" data-value="{{ $room->id }}" aria-selected="{{ old('room_id') == $room->id ? 'true' : 'false' }}"><span class="option-copy"><span>{{ $room->name }}</span><small>· Rp {{ number_format($room->price, 0, ',', '.') }} per bulan</small></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        @endif @endforeach
                    </div>
                </div>
            </label>
            <label>Tanggal mulai tinggal<input name="started_at" type="date" value="{{ old('started_at', now()->format('Y-m-d')) }}" required></label>
            <label>Tarif sewa bulanan <small>Disalin sebagai tarif kontrak saat ini</small><div class="input-prefix"><span>Rp</span><input name="monthly_rent" type="number" min="0" value="{{ old('monthly_rent') }}" placeholder="Mengikuti tarif kamar"></div></label>
            <label>Durasi kontrak (bulan) <small>(opsional)</small><input name="contract_duration_months" type="number" min="1" max="120" value="{{ old('contract_duration_months') }}"></label>
            <label>Tanggal jatuh tempo tiap bulan<input name="due_day" type="number" inputmode="numeric" min="1" max="28" value="{{ old('due_day', 5) }}" required></label>
            <label>Tanggal akhir kontrak <small>(opsional)</small><input name="contract_ends_at" type="date" value="{{ old('contract_ends_at') }}"></label>
            <div class="span-two form-actions"><button class="button primary">Simpan penghuni</button></div>
        </form>
    </section>
@endsection

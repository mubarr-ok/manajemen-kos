@extends('layouts.app', ['title' => 'Data kamar'])

@section('content')
    <div class="page-heading">
        <div>
            <h1>Data kamar</h1>
            <p>Atur harga sewa dan catatan tiap kamar.</p>
        </div>
        <a href="#form-kamar" class="button accent">Tambah kamar</a>
    </div>

    <form class="room-list-filters" method="GET" action="{{ route('rooms.index') }}" aria-label="Filter kamar">
        @if($roomId)<input type="hidden" name="room" value="{{ $roomId }}">@endif
        <label id="room-filter-availability-label">
            <span>Ketersediaan</span>
            <div class="select-menu" data-select-menu data-optional>
                <select class="select-native" name="availability" tabindex="-1" aria-hidden="true">
                    <option value="" @selected(!$availability)>Semua kamar</option>
                    <option value="available" @selected($availability === 'available')>Tersedia</option>
                    <option value="occupied" @selected($availability === 'occupied')>Terisi</option>
                </select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="room-filter-availability-options" aria-labelledby="room-filter-availability-label room-filter-availability-value">
                    <span id="room-filter-availability-value" data-select-value></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="select-options" id="room-filter-availability-options" role="listbox" aria-label="Filter ketersediaan kamar" popover="manual" hidden>
                    <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$availability ? 'true' : 'false' }}"><span class="option-copy"><span>Semua kamar</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="available" aria-selected="{{ $availability === 'available' ? 'true' : 'false' }}"><span class="option-copy"><span>Tersedia</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="occupied" aria-selected="{{ $availability === 'occupied' ? 'true' : 'false' }}"><span class="option-copy"><span>Terisi</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                </div>
            </div>
        </label>
        <label id="room-filter-type-label">
            <span>Tipe kamar</span>
            <div class="select-menu" data-select-menu data-optional>
                <select class="select-native" name="type" tabindex="-1" aria-hidden="true">
                    <option value="" @selected(!$type)>Semua tipe</option>
                    <option value="AC" @selected($type === 'AC')>AC</option>
                    <option value="Non-AC" @selected($type === 'Non-AC')>Non-AC</option>
                    <option value="unassigned" @selected($type === 'unassigned')>Belum ditentukan</option>
                </select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="room-filter-type-options" aria-labelledby="room-filter-type-label room-filter-type-value">
                    <span id="room-filter-type-value" data-select-value></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="select-options" id="room-filter-type-options" role="listbox" aria-label="Filter tipe kamar" popover="manual" hidden>
                    <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$type ? 'true' : 'false' }}"><span class="option-copy"><span>Semua tipe</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="AC" aria-selected="{{ $type === 'AC' ? 'true' : 'false' }}"><span class="option-copy"><span>AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="Non-AC" aria-selected="{{ $type === 'Non-AC' ? 'true' : 'false' }}"><span class="option-copy"><span>Non-AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="unassigned" aria-selected="{{ $type === 'unassigned' ? 'true' : 'false' }}"><span class="option-copy"><span>Belum ditentukan</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                </div>
            </div>
        </label>
        <label id="room-filter-bathroom-label">
            <span>Kamar mandi</span>
            <div class="select-menu" data-select-menu data-optional>
                <select class="select-native" name="bathroom" tabindex="-1" aria-hidden="true">
                    <option value="" @selected(!$bathroom)>Semua fasilitas</option>
                    <option value="Dalam" @selected($bathroom === 'Dalam')>Dalam</option>
                    <option value="Luar" @selected($bathroom === 'Luar')>Luar</option>
                    <option value="unassigned" @selected($bathroom === 'unassigned')>Belum ditentukan</option>
                </select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="room-filter-bathroom-options" aria-labelledby="room-filter-bathroom-label room-filter-bathroom-value">
                    <span id="room-filter-bathroom-value" data-select-value></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="select-options" id="room-filter-bathroom-options" role="listbox" aria-label="Filter fasilitas kamar mandi" popover="manual" hidden>
                    <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$bathroom ? 'true' : 'false' }}"><span class="option-copy"><span>Semua fasilitas</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="Dalam" aria-selected="{{ $bathroom === 'Dalam' ? 'true' : 'false' }}"><span class="option-copy"><span>Dalam</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="Luar" aria-selected="{{ $bathroom === 'Luar' ? 'true' : 'false' }}"><span class="option-copy"><span>Luar</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    <button class="select-option" type="button" role="option" data-value="unassigned" aria-selected="{{ $bathroom === 'unassigned' ? 'true' : 'false' }}"><span class="option-copy"><span>Belum ditentukan</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                </div>
            </div>
        </label>
        <div class="room-filter-actions">
            @if($availability || $type || $bathroom)<a class="room-filter-reset" href="{{ route('rooms.index', $roomId ? ['room' => $roomId] : []) }}">Reset filter</a>@endif
            <button class="button secondary" type="submit">Terapkan filter</button>
        </div>
    </form>

    <section class="room-carousel" data-room-carousel role="region" aria-roledescription="carousel" aria-label="Daftar kamar">
        <div class="room-carousel-stage">
            <div class="room-cards-viewport" data-room-cards-viewport id="room-cards-viewport" tabindex="0" aria-label="Kartu kamar. Gunakan tombol panah kiri dan kanan untuk berpindah kolom.">
                <div class="room-cards" data-room-cards>
                @forelse($rooms->chunk(2) as $roomColumn)
                    <div class="room-carousel-column" role="group" aria-roledescription="kolom kamar">
                    @foreach($roomColumn as $room)
                    <article class="room-card">
                        <div class="room-card-top">
                            <div class="room-avatar large">{{ substr($room->name, -2) }}</div>
                            <span class="status {{ $room->active_tenants_count ? 'occupied' : 'available' }}">
                                <i></i>{{ $room->active_tenants_count ? 'Terisi' : 'Tersedia' }}
                            </span>
                        </div>
                        <h2>{{ $room->name }}</h2>
                        <div class="room-price">Rp {{ number_format($room->price, 0, ',', '.') }} <small>/ bulan</small></div>
                        <p class="room-description">{{ $room->description ?: 'Belum ada catatan.' }}</p>

                        <div class="room-card-actions">
                            <a class="button secondary small" href="{{ route('rooms.show', $room) }}">Detail kamar</a>
                            <button class="button outline small" type="button" onclick="document.getElementById('edit-room-{{ $room->id }}').showModal()">
                                Edit kamar
                            </button>
                            <button class="button danger small" type="button" aria-controls="delete-room-{{ $room->id }}" onclick="document.getElementById('delete-room-{{ $room->id }}').showModal()" @if($room->active_tenants_count) disabled title="Kamar masih ditempati" aria-label="Hapus kamar tidak tersedia karena masih ditempati" @endif>Hapus</button>
                        </div>

                        <dialog class="room-edit-dialog confirm-dialog" id="delete-room-{{ $room->id }}" aria-labelledby="delete-room-title-{{ $room->id }}" aria-describedby="delete-room-description-{{ $room->id }}">
                            <form class="confirm-content" method="POST" action="{{ route('rooms.destroy', $room) }}">
                                @csrf
                                @method('DELETE')
                                <span class="confirm-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg></span>
                                <div class="confirm-copy"><h2 id="delete-room-title-{{ $room->id }}">Hapus {{ $room->name }}?</h2><p id="delete-room-description-{{ $room->id }}">Kamar akan dihapus. Riwayat penghuni dan pembayaran tetap tersimpan.</p></div>
                                <div class="confirm-actions"><button class="button outline" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="button danger" type="submit">Hapus kamar</button></div>
                            </form>
                        </dialog>

                        <dialog class="room-edit-dialog" id="edit-room-{{ $room->id }}" aria-labelledby="edit-room-title-{{ $room->id }}">
                            <form class="inline-edit" method="POST" action="{{ route('rooms.update', $room) }}">
                                @csrf
                                @method('PUT')
                                <div class="dialog-heading">
                                    <div>
                                        <h2 id="edit-room-title-{{ $room->id }}">Edit {{ $room->name }}</h2>
                            <p>Ubah tarif dan lengkapi atribut kamar untuk analisis.</p>
                                    </div>
                                    <button class="icon-button" type="button" aria-label="Tutup" onclick="this.closest('dialog').close()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                                </div>
                                <label>Nama kamar
                                    <input name="name" value="{{ $room->name }}" required maxlength="30">
                                </label>
                                <label>Harga sewa per bulan
                                    <div class="input-prefix"><span>Rp</span><input name="price" type="number" inputmode="numeric" min="0" value="{{ $room->price }}" required></div>
                                </label>
                                <label id="edit-room-ac-label-{{ $room->id }}">Tipe kamar
                                    <div class="select-menu" data-select-menu data-optional>
                                        <select class="select-native" name="ac_type" tabindex="-1" aria-hidden="true">
                                            <option value="" @selected(!$room->ac_type)>Pilih tipe</option>
                                            <option value="AC" @selected($room->ac_type === 'AC')>AC</option>
                                            <option value="Non-AC" @selected($room->ac_type === 'Non-AC')>Non-AC</option>
                                        </select>
                                        <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="edit-room-ac-options-{{ $room->id }}" aria-labelledby="edit-room-ac-label-{{ $room->id }} edit-room-ac-value-{{ $room->id }}">
                                            <span id="edit-room-ac-value-{{ $room->id }}" data-select-value></span>
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div class="select-options" id="edit-room-ac-options-{{ $room->id }}" role="listbox" aria-label="Pilih tipe kamar" popover="manual" hidden>
                                            <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$room->ac_type ? 'true' : 'false' }}"><span class="option-copy"><span>Pilih tipe</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                            <button class="select-option" type="button" role="option" data-value="AC" aria-selected="{{ $room->ac_type === 'AC' ? 'true' : 'false' }}"><span class="option-copy"><span>AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                            <button class="select-option" type="button" role="option" data-value="Non-AC" aria-selected="{{ $room->ac_type === 'Non-AC' ? 'true' : 'false' }}"><span class="option-copy"><span>Non-AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                        </div>
                                    </div>
                                </label>
                                <label id="edit-room-bathroom-label-{{ $room->id }}">Kamar mandi
                                    <div class="select-menu" data-select-menu data-optional>
                                        <select class="select-native" name="bathroom" tabindex="-1" aria-hidden="true">
                                            <option value="" @selected(!$room->bathroom)>Pilih fasilitas</option>
                                            <option value="Dalam" @selected($room->bathroom === 'Dalam')>Dalam</option>
                                            <option value="Luar" @selected($room->bathroom === 'Luar')>Luar</option>
                                        </select>
                                        <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="edit-room-bathroom-options-{{ $room->id }}" aria-labelledby="edit-room-bathroom-label-{{ $room->id }} edit-room-bathroom-value-{{ $room->id }}">
                                            <span id="edit-room-bathroom-value-{{ $room->id }}" data-select-value></span>
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div class="select-options" id="edit-room-bathroom-options-{{ $room->id }}" role="listbox" aria-label="Pilih fasilitas kamar mandi" popover="manual" hidden>
                                            <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !$room->bathroom ? 'true' : 'false' }}"><span class="option-copy"><span>Pilih fasilitas</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                            <button class="select-option" type="button" role="option" data-value="Dalam" aria-selected="{{ $room->bathroom === 'Dalam' ? 'true' : 'false' }}"><span class="option-copy"><span>Dalam</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                            <button class="select-option" type="button" role="option" data-value="Luar" aria-selected="{{ $room->bathroom === 'Luar' ? 'true' : 'false' }}"><span class="option-copy"><span>Luar</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                                        </div>
                                    </div>
                                </label>
                                <label>Luas kamar (m²)<input name="size_m2" type="number" min="0" step="0.1" value="{{ $room->size_m2 }}"></label>
                                <label>Lantai<input name="floor" type="number" min="0" step="1" value="{{ $room->floor }}"></label>
                                <label>Catatan kamar
                                    <textarea name="description" rows="3">{{ $room->description }}</textarea>
                                </label>
                                <div class="dialog-actions">
                                    <button class="button outline" type="button" onclick="this.closest('dialog').close()">Batal</button>
                                    <button class="button primary">Simpan perubahan</button>
                                </div>
                            </form>
                        </dialog>
                    </article>
                    @endforeach
                    </div>
                @empty
                    <div class="empty-state panel full-width">
                        <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7v13M3 13h18v7M3 10h18a2 2 0 0 1 2 2v1H3z"/></svg></span>
                        @if($availability || $type || $bathroom || $roomId)<b>Tidak ada kamar yang cocok</b><p>Coba ubah filter ketersediaan, tipe kamar, atau kamar mandi.</p><a class="button outline" href="{{ route('rooms.index', $roomId ? ['room' => $roomId] : []) }}">Reset filter</a>@else<b>Belum ada kamar</b><p>Tambahkan kamar agar bisa mencatat penghuni dan sewanya.</p>@endif
                    </div>
                @endforelse
                </div>
            </div>
            <div class="room-carousel-controls" data-room-carousel-controls hidden>
                <button class="icon-button" type="button" data-room-previous aria-label="Geser kamar ke kiri" aria-controls="room-cards-viewport" disabled>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button class="icon-button" type="button" data-room-next aria-label="Geser kamar ke kanan" aria-controls="room-cards-viewport">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>
    </section>

    <section class="panel form-panel" id="form-kamar">
        <div class="panel-heading">
            <div><h2>Tambah kamar</h2><p>Masukkan nama dan harga sewa. Catatan boleh dikosongkan.</p></div>
            <span class="form-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7v13M3 13h18v7M3 10h18a2 2 0 0 1 2 2v1H3z"/></svg></span>
        </div>
        <form method="POST" action="{{ route('rooms.store') }}" class="form-grid">
            @csrf
            <label>Nama atau nomor kamar<input name="name" placeholder="Contoh: Kamar 01" value="{{ old('name') }}" required maxlength="30"></label>
            <label>Harga sewa per bulan<div class="input-prefix"><span>Rp</span><input name="price" type="number" inputmode="numeric" min="0" placeholder="850000" value="{{ old('price') }}" required></div></label>
            <label id="new-room-ac-label">Tipe kamar
                <div class="select-menu" data-select-menu data-optional>
                    <select class="select-native" name="ac_type" tabindex="-1" aria-hidden="true">
                        <option value="" @selected(!old('ac_type'))>Pilih tipe</option>
                        <option value="AC" @selected(old('ac_type') === 'AC')>AC</option>
                        <option value="Non-AC" @selected(old('ac_type') === 'Non-AC')>Non-AC</option>
                    </select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="new-room-ac-options" aria-labelledby="new-room-ac-label new-room-ac-value">
                        <span id="new-room-ac-value" data-select-value></span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="select-options" id="new-room-ac-options" role="listbox" aria-label="Pilih tipe kamar" popover="manual" hidden>
                        <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !old('ac_type') ? 'true' : 'false' }}"><span class="option-copy"><span>Pilih tipe</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="AC" aria-selected="{{ old('ac_type') === 'AC' ? 'true' : 'false' }}"><span class="option-copy"><span>AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="Non-AC" aria-selected="{{ old('ac_type') === 'Non-AC' ? 'true' : 'false' }}"><span class="option-copy"><span>Non-AC</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    </div>
                </div>
            </label>
            <label id="new-room-bathroom-label">Kamar mandi
                <div class="select-menu" data-select-menu data-optional>
                    <select class="select-native" name="bathroom" tabindex="-1" aria-hidden="true">
                        <option value="" @selected(!old('bathroom'))>Pilih fasilitas</option>
                        <option value="Dalam" @selected(old('bathroom') === 'Dalam')>Dalam</option>
                        <option value="Luar" @selected(old('bathroom') === 'Luar')>Luar</option>
                    </select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="new-room-bathroom-options" aria-labelledby="new-room-bathroom-label new-room-bathroom-value">
                        <span id="new-room-bathroom-value" data-select-value></span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="select-options" id="new-room-bathroom-options" role="listbox" aria-label="Pilih fasilitas kamar mandi" popover="manual" hidden>
                        <button class="select-option" type="button" role="option" data-value="" aria-selected="{{ !old('bathroom') ? 'true' : 'false' }}"><span class="option-copy"><span>Pilih fasilitas</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="Dalam" aria-selected="{{ old('bathroom') === 'Dalam' ? 'true' : 'false' }}"><span class="option-copy"><span>Dalam</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                        <button class="select-option" type="button" role="option" data-value="Luar" aria-selected="{{ old('bathroom') === 'Luar' ? 'true' : 'false' }}"><span class="option-copy"><span>Luar</span></span><span class="option-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></button>
                    </div>
                </div>
            </label>
            <label>Luas kamar (m²)<input name="size_m2" type="number" min="0" step="0.1" value="{{ old('size_m2') }}"></label>
            <label>Lantai<input name="floor" type="number" min="0" step="1" value="{{ old('floor') }}"></label>
            <label class="span-two">Catatan kamar <small>(opsional)</small><textarea name="description" rows="3" placeholder="Contoh: Kamar mandi dalam, lantai 2">{{ old('description') }}</textarea></label>
            <div class="span-two form-actions"><button class="button primary">Simpan kamar</button></div>
        </form>
    </section>
@endsection

@section('scripts')
    <script>
        (() => {
            const carousel = document.querySelector('[data-room-carousel]');
            if (!carousel) return;

            const viewport = carousel.querySelector('[data-room-cards-viewport]');
            const track = carousel.querySelector('[data-room-cards]');
            const columns = [...track.querySelectorAll('.room-carousel-column')];
            const previous = carousel.querySelector('[data-room-previous]');
            const next = carousel.querySelector('[data-room-next]');
            const controls = carousel.querySelector('[data-room-carousel-controls]');
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            if (!columns.length) return;

            const STIFFNESS = 165;
            const DAMPING = 16.5;

            let columnIndex = 0;
            let step = 0;
            let visibleCount = 3;
            let lastIndex = 0;

            let springX = 0;
            let springV = 0;
            let targetX = 0;
            let rafId = 0;
            let lastTick = 0;

            let dragState = null;

            const visibleColumnCount = () => window.innerWidth <= 767 ? 1 : window.innerWidth <= 1100 ? 2 : 3;

            const renderTransforms = (x, velocity = 0) => {
                track.style.transform = `translate3d(${-x.toFixed(3)}px, 0, 0)`;

                const stretchGain = !reduceMotion.matches && step > 0 ? Math.min(12, Math.abs(velocity) * 0.0045) : 0;
                const centerCol = (step > 0 ? x / step : columnIndex) + (visibleCount - 1) / 2;

                columns.forEach((column, index) => {
                    if (stretchGain < 0.05) {
                        if (column.style.transform) column.style.removeProperty('transform');
                        return;
                    }
                    const offset = Math.max(-12, Math.min(12, (index - centerCol) * stretchGain));
                    column.style.transform = `translate3d(${offset.toFixed(3)}px, 0, 0)`;
                });
            };

            const stopSpring = () => {
                if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = 0;
                }
                lastTick = 0;
                carousel.classList.remove('is-animating');
            };

            const tickSpring = (now) => {
                if (!lastTick) lastTick = now;
                const dt = Math.min(0.032, Math.max(0.001, (now - lastTick) / 1000));
                lastTick = now;

                const subDt = dt / 2;
                for (let i = 0; i < 2; i++) {
                    const force = STIFFNESS * (targetX - springX) - DAMPING * springV;
                    springV += force * subDt;
                    springX += springV * subDt;
                }

                renderTransforms(springX, springV);

                if (Math.abs(targetX - springX) < 0.08 && Math.abs(springV) < 0.6) {
                    springX = targetX;
                    springV = 0;
                    renderTransforms(springX, 0);
                    stopSpring();
                    return;
                }

                rafId = requestAnimationFrame(tickSpring);
            };

            const startSpring = () => {
                if (reduceMotion.matches) {
                    stopSpring();
                    springX = targetX;
                    springV = 0;
                    renderTransforms(springX, 0);
                    return;
                }
                carousel.classList.add('is-animating');
                if (!rafId) {
                    lastTick = 0;
                    rafId = requestAnimationFrame(tickSpring);
                }
            };

            const measureAndSync = ({ snap = false } = {}) => {
                visibleCount = visibleColumnCount();
                lastIndex = Math.max(0, columns.length - visibleCount);
                carousel.classList.toggle('has-overflow', lastIndex > 0);
                columnIndex = Math.min(columnIndex, lastIndex);

                const trackStyles = getComputedStyle(track);
                const vpStyles = getComputedStyle(viewport);
                const gap = parseFloat(trackStyles.columnGap) || 16;
                const vpInnerWidth = Math.max(0, viewport.clientWidth - (parseFloat(vpStyles.paddingLeft) || 0) - (parseFloat(vpStyles.paddingRight) || 0));
                const cardWidth = Math.max(0, (vpInnerWidth - gap * (visibleCount - 1)) / visibleCount);

                step = cardWidth + gap;
                track.style.setProperty('--room-column-width', `${cardWidth}px`);
                targetX = columnIndex * step;

                previous.disabled = columnIndex === 0;
                next.disabled = columnIndex === lastIndex;
                controls.hidden = lastIndex === 0;

                columns.forEach((column, index) => {
                    const hidden = index < columnIndex || index >= columnIndex + visibleCount;
                    const names = [...column.querySelectorAll('.room-card h2')].map((heading) => heading.textContent.trim());
                    column.setAttribute('aria-label', `Kolom ${index + 1}: ${names.join(', ')}`);
                    column.setAttribute('aria-hidden', String(hidden));
                    column.inert = hidden;
                });

                if (snap || reduceMotion.matches) {
                    stopSpring();
                    springX = targetX;
                    springV = 0;
                    renderTransforms(springX, 0);
                } else {
                    startSpring();
                }
            };

            carousel.classList.add('is-ready');
            measureAndSync({ snap: true });

            const move = (direction) => {
                const nextIndex = Math.max(0, Math.min(lastIndex, columnIndex + direction));
                if (nextIndex === columnIndex) {
                    if (!reduceMotion.matches && lastIndex > 0) {
                        springV += direction * 260;
                        startSpring();
                    }
                    return;
                }
                columnIndex = nextIndex;
                measureAndSync();
            };

            const applyRubberBand = (rawX) => {
                const maxX = lastIndex * step;
                if (rawX < 0) {
                    return 0.45 * rawX / (1 + Math.abs(rawX) / 220);
                }
                if (rawX > maxX) {
                    const over = rawX - maxX;
                    return maxX + 0.45 * over / (1 + over / 220);
                }
                return rawX;
            };

            previous.addEventListener('click', () => move(-1));
            next.addEventListener('click', () => move(1));
            viewport.addEventListener('keydown', (event) => {
                if (event.target !== viewport || (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight')) return;
                event.preventDefault();
                move(event.key === 'ArrowRight' ? 1 : -1);
            });

            viewport.addEventListener('pointerdown', (event) => {
                if (event.pointerType === 'mouse' || lastIndex === 0) return;
                if (event.target.closest('button, a, input, textarea, select, dialog')) return;
                stopSpring();
                dragState = {
                    pointerId: event.pointerId,
                    startX: event.clientX,
                    startY: event.clientY,
                    startSpringX: springX,
                    lastX: springX,
                    lastTime: performance.now(),
                    velocity: 0,
                    locked: false,
                };
            }, { passive: true });

            viewport.addEventListener('pointermove', (event) => {
                if (!dragState || event.pointerId !== dragState.pointerId) return;
                const dx = event.clientX - dragState.startX;
                const dy = event.clientY - dragState.startY;
                if (!dragState.locked) {
                    if (Math.abs(dy) > Math.abs(dx) && Math.abs(dy) > 8) {
                        dragState = null;
                        startSpring();
                        return;
                    }
                    if (Math.abs(dx) < 6) return;
                    dragState.locked = true;
                    carousel.classList.add('is-animating');
                }

                const now = performance.now();
                const dt = Math.max(0.001, (now - dragState.lastTime) / 1000);
                const nextX = applyRubberBand(dragState.startSpringX - dx);
                const instVelocity = (nextX - dragState.lastX) / dt;
                dragState.velocity = dragState.velocity * 0.65 + instVelocity * 0.35;
                dragState.lastX = nextX;
                dragState.lastTime = now;

                springX = nextX;
                renderTransforms(springX, dragState.velocity * 0.4);
            }, { passive: true });

            const finishDrag = (event) => {
                if (!dragState || event.pointerId !== dragState.pointerId) return;
                const state = dragState;
                dragState = null;

                if (!state.locked) {
                    startSpring();
                    return;
                }

                const projectedX = springX + state.velocity * 0.14;
                const candidate = step > 0 ? Math.round(projectedX / step) : columnIndex;
                columnIndex = Math.max(0, Math.min(lastIndex, candidate));
                springV = state.velocity;
                measureAndSync();
            };

            viewport.addEventListener('pointerup', finishDrag, { passive: true });
            viewport.addEventListener('pointercancel', finishDrag, { passive: true });

            let resizeFrame = 0;
            window.addEventListener('resize', () => {
                cancelAnimationFrame(resizeFrame);
                resizeFrame = requestAnimationFrame(() => measureAndSync({ snap: true }));
            });
            reduceMotion.addEventListener?.('change', () => {
                if (reduceMotion.matches) measureAndSync({ snap: true });
            });
        })();
    </script>
@endsection

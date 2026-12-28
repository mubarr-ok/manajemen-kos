<!doctype html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.clarity')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} | KosKita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>if (localStorage.getItem('koskita-theme') === 'dark') document.documentElement.dataset.theme = 'dark';</script>
    @vite(['resources/css/app.css'])
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
    <div class="app-shell">
        <header class="topbar">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="KosKita, buka Dashboard">
                <span class="brand-mark" aria-hidden="true">K</span><span>KosKita</span>
            </a>
            <button class="mobile-menu-toggle" id="mobile-menu-toggle" type="button" aria-label="Buka menu" aria-haspopup="dialog" aria-controls="mobile-sidebar" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <nav class="primary-nav has-nav-indicator" aria-label="Navigasi utama">
                <span class="nav-indicator" aria-hidden="true"></span>
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                <a class="{{ request()->routeIs('rooms.*') ? 'active' : '' }}" href="{{ route('rooms.index') }}" @if(request()->routeIs('rooms.*')) aria-current="page" @endif>Kamar</a>
                <a class="{{ request()->routeIs('tenants.*') ? 'active' : '' }}" href="{{ route('tenants.index') }}" @if(request()->routeIs('tenants.*')) aria-current="page" @endif>Penghuni</a>
                <a class="{{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}" @if(request()->routeIs('payments.*')) aria-current="page" @endif>Pembayaran</a>
            </nav>
            <div class="topbar-actions">
                <span class="today">{{ now()->translatedFormat('l, d F Y') }}</span>
                <span class="signed-in-name" data-clarity-mask="true">{{ auth()->user()->name }}</span>
                <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Aktifkan mode gelap" title="Ganti tema">
                    <svg class="theme-icon-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <svg class="theme-icon-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></svg>
                </button>
            </div>
        </header>

        <aside class="sidebar" id="mobile-sidebar" aria-label="Navigasi utama">
            <div class="mobile-sidebar-heading">
                <div><b>Menu</b><small class="mobile-sidebar-user" data-clarity-mask="true">{{ auth()->user()->name }}</small></div>
                <button class="icon-button" type="button" data-mobile-menu-close aria-label="Tutup menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            </div>
            <nav class="side-nav has-nav-indicator" aria-label="Halaman aplikasi">
                <span class="nav-indicator" aria-hidden="true"></span>
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" aria-label="Dashboard" title="Dashboard" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/></svg><span>Dashboard</span>
                </a>
                <a class="nav-link {{ request()->routeIs('rooms.*') ? 'active' : '' }}" href="{{ route('rooms.index') }}" aria-label="Kamar" title="Kamar" @if(request()->routeIs('rooms.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20V8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12M3 14h18M7 14V9h4v5m-8 6h18"/></svg><span>Kamar</span>
                </a>
                <a class="nav-link {{ request()->routeIs('tenants.*') ? 'active' : '' }}" href="{{ route('tenants.index') }}" aria-label="Penghuni" title="Penghuni" @if(request()->routeIs('tenants.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0m1-9a3 3 0 1 0 0-6m1 8a5.5 5.5 0 0 1 4 5"/></svg><span>Penghuni</span>
                </a>
                <a class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}" aria-label="Pembayaran" title="Pembayaran" @if(request()->routeIs('payments.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19m-14 5h4"/></svg><span>Pembayaran</span>
                </a>
            </nav>
            <div class="sidebar-logout-area">
                <button class="nav-link sidebar-logout-trigger" type="button" data-logout-trigger aria-label="Keluar" title="Keluar" aria-haspopup="dialog" aria-controls="logout-confirm-dialog">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg><span>Keluar</span>
                </button>
            </div>
        </aside>

        <dialog class="room-edit-dialog confirm-dialog logout-confirm-dialog" id="logout-confirm-dialog" aria-labelledby="logout-confirm-title" aria-describedby="logout-confirm-description">
            <div class="confirm-content">
                <span class="confirm-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></span>
                <div class="confirm-copy"><h2 id="logout-confirm-title">Keluar dari KosKita?</h2><p id="logout-confirm-description">Anda perlu masuk kembali untuk mengelola data kos.</p></div>
                <div class="confirm-actions">
                    <button class="button outline" type="button" onclick="document.getElementById('logout-confirm-dialog').close()">Tetap di sini</button>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="button danger" type="submit">Keluar</button></form>
                </div>
            </div>
        </dialog>

        <main class="main-area" id="main-content" data-clarity-mask="true">
            <div class="page-wrap">
                @if(session('success'))
                    <div class="flash success" role="status" aria-live="polite"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="flash error" role="alert" aria-live="assertive"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg><span>{{ session('error') }}</span></div>
                @endif
                @if(session('warning'))
                    <div class="flash warning" role="status" aria-live="polite"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg><span>{{ session('warning') }}</span></div>
                @endif
                @if($errors->any())
                    <div class="flash error" role="alert" aria-live="assertive">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg>
                        <div><b>Perbaiki data berikut:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    </div>
                @endif
                @yield('content')
                <footer class="app-footer">KosKita · {{ date('Y') }}</footer>
            </div>
        </main>

    </div>
    <div class="sidebar-scrim" data-mobile-menu-scrim aria-hidden="true" hidden></div>
    <div class="delete-undo-snackbar" data-delete-undo role="status" aria-live="polite" aria-atomic="true" hidden>
        <div class="delete-undo-content" data-clarity-mask="true">
            <span data-delete-undo-message>Penghapusan akan diproses.</span>
            <button type="button" data-delete-undo-button>Urungkan</button>
        </div>
        <span class="delete-undo-bar" aria-hidden="true"><i data-delete-undo-progress></i></span>
    </div>

    <script>
        const themeButton = document.getElementById('theme-toggle');
        const syncThemeButton = () => {
            const isDark = document.documentElement.dataset.theme === 'dark';
            themeButton.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            themeButton.setAttribute('aria-pressed', String(isDark));
        };
        syncThemeButton();
        themeButton.addEventListener('click', () => {
            const isDark = document.documentElement.dataset.theme !== 'dark';
            document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
            localStorage.setItem('koskita-theme', isDark ? 'dark' : 'light');
            syncThemeButton();
        });
        document.querySelectorAll('[data-select-menu]').forEach((menu) => {
            const select = menu.querySelector('select');
            const trigger = menu.querySelector('.select-trigger');
            const list = menu.querySelector('[role="listbox"]');
            const dialog = menu.closest('dialog');
            const options = [...list.querySelectorAll('[role="option"]')];
            const close = () => {
                if (list.matches(':popover-open')) list.hidePopover();
                list.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                if (list.parentElement !== menu) menu.append(list);
                dialog?.style.removeProperty('overflow');
                list.removeAttribute('style');
            };
            const open = () => {
                const rect = trigger.getBoundingClientRect();
                list.hidden = false;
                if (typeof list.showPopover === 'function') {
                    list.showPopover();
                    list.style.position = 'fixed';
                    list.style.left = `${Math.max(8, Math.min(rect.left, innerWidth - rect.width - 8))}px`;
                    list.style.width = `${Math.min(rect.width, innerWidth - 16)}px`;
                    list.style.top = `${rect.bottom + 8}px`;
                    if (list.getBoundingClientRect().bottom > innerHeight - 8) list.style.top = `${Math.max(8, rect.top - list.getBoundingClientRect().height - 8)}px`;
                } else if (dialog) {
                    dialog.append(list);
                    dialog.style.overflow = 'visible';
                    list.style.position = 'absolute';
                    list.style.left = `${rect.left - dialog.getBoundingClientRect().left}px`;
                    list.style.width = `${rect.width}px`;
                    list.style.top = `${rect.bottom - dialog.getBoundingClientRect().top + 8}px`;
                } else {
                    list.dataset.clarityMask = 'true';
                    document.body.append(list);
                    list.style.position = 'fixed';
                    list.style.left = `${Math.max(8, Math.min(rect.left, innerWidth - rect.width - 8))}px`;
                    list.style.width = `${Math.min(rect.width, innerWidth - 16)}px`;
                    list.style.top = `${rect.bottom + 8}px`;
                }
                if (list.getBoundingClientRect().bottom > innerHeight - 8 && !list.matches(':popover-open')) {
                    const top = rect.top - list.getBoundingClientRect().height - 8 - (dialog ? dialog.getBoundingClientRect().top : 0);
                    list.style.top = `${Math.max(8, top)}px`;
                }
                trigger.setAttribute('aria-expanded', 'true');
                (options.find(option => option.dataset.value === select.value) || options[0]).focus();
            };
            const selectOption = (option) => {
                select.value = option.dataset.value;
                options.forEach(item => item.setAttribute('aria-selected', String(item === option)));
                menu.querySelector('[data-select-value]').textContent = option.querySelector('.option-copy')?.textContent.replace(/\s*·\s*/g, ' · ').trim() || option.textContent.trim();
                trigger.removeAttribute('aria-invalid');
                select.dispatchEvent(new Event('change', { bubbles: true }));
                close();
                trigger.focus();
            };
            const currentOption = options.find(option => option.dataset.value === select.value) || options[0];
            options.forEach(option => option.setAttribute('aria-selected', String(option === currentOption)));
            menu.querySelector('[data-select-value]').textContent = currentOption.querySelector('.option-copy')?.textContent.replace(/\s*·\s*/g, ' · ').trim() || currentOption.textContent.trim();
            trigger.addEventListener('click', () => list.hidden ? open() : close());
            trigger.addEventListener('keydown', event => { if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); open(); } });
            options.forEach((option, index) => {
                option.addEventListener('click', () => selectOption(option));
                option.addEventListener('keydown', event => {
                    if (event.key === 'Escape') { event.preventDefault(); close(); trigger.focus(); }
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); options[(index + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length].focus(); }
                    if (event.key === 'Home' || event.key === 'End') { event.preventDefault(); options[event.key === 'Home' ? 0 : options.length - 1].focus(); }
                    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectOption(option); }
                });
            });
            document.addEventListener('pointerdown', event => { if (!menu.contains(event.target) && !list.contains(event.target)) close(); });
            menu.closest('dialog')?.addEventListener('close', close);
            menu.closest('.dialog-fields')?.addEventListener('scroll', close);
            window.addEventListener('scroll', close);
            window.addEventListener('resize', close);
            menu.closest('form').addEventListener('submit', event => {
                if (select.value || menu.hasAttribute('data-optional')) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                trigger.setAttribute('aria-invalid', 'true');
                open();
            });
        });
        const datePickerMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const datePickerWeekdays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const formatDatePickerValue = (input) => {
            if (!input.value) return input.type === 'month' ? 'Pilih bulan' : 'Pilih tanggal';
            const [year, month, day] = input.value.split('-').map(Number);
            return input.type === 'month' ? `${datePickerMonths[month - 1]} ${year}` : `${day} ${datePickerMonths[month - 1]} ${year}`;
        };
        document.querySelectorAll('input[type="date"], input[type="month"]').forEach((input) => {
            const label = input.closest('label');
            if (!label) return;
            const wrapper = document.createElement('div');
            wrapper.className = 'date-picker';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.append(input);
            input.classList.add('date-picker-native');
            const isRequired = input.required;
            input.required = false;
            input.tabIndex = -1;
            input.setAttribute('aria-hidden', 'true');

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'date-picker-trigger';
            trigger.setAttribute('aria-haspopup', 'dialog');
            trigger.setAttribute('aria-expanded', 'false');
            if (isRequired) trigger.setAttribute('aria-required', 'true');
            const value = document.createElement('span');
            value.className = 'date-picker-value';
            const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            icon.setAttribute('viewBox', '0 0 24 24');
            icon.setAttribute('aria-hidden', 'true');
            icon.innerHTML = '<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path>';
            trigger.append(value, icon);
            wrapper.append(trigger);

            const picker = document.createElement('div');
            picker.className = 'date-picker-popover';
            picker.hidden = true;
            picker.id = `date-picker-${Math.random().toString(36).slice(2, 10)}`;
            picker.setAttribute('role', 'dialog');
            picker.setAttribute('aria-label', input.type === 'month' ? 'Pilih bulan' : 'Pilih tanggal');
            if (typeof HTMLElement.prototype.showPopover === 'function') picker.setAttribute('popover', 'manual');
            (label.closest('dialog') || document.body).append(picker);
            trigger.setAttribute('aria-controls', picker.id);

            const labelName = label.textContent.replace(/\s+/g, ' ').trim();
            const updateValue = () => {
                value.textContent = formatDatePickerValue(input);
                trigger.setAttribute('aria-label', `${labelName}: ${value.textContent}`);
                if (input.value) trigger.removeAttribute('aria-invalid');
            };
            const parseValue = () => {
                if (!input.value) return new Date();
                const [year, month, day] = input.value.split('-').map(Number);
                return new Date(year, month - 1, day || 1, 12);
            };
            const syncInput = (year, month, day = 1) => {
                const nextValue = input.type === 'month'
                    ? `${year}-${String(month + 1).padStart(2, '0')}`
                    : `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                if (input.min && nextValue < input.min || input.max && nextValue > input.max) return;
                input.value = nextValue;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                updateValue();
                closePicker(true);
            };
            const clearInput = () => {
                input.value = '';
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                updateValue();
                closePicker(true);
            };
            let visible = parseValue();
            const closePicker = (returnFocus = false) => {
                if (picker.hidden) return;
                if (picker.matches(':popover-open')) picker.hidePopover();
                picker.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                if (returnFocus) trigger.focus();
            };
            const positionPicker = () => {
                const rect = trigger.getBoundingClientRect();
                const width = Math.min(320, innerWidth - 24);
                const left = Math.max(12, Math.min(rect.left, innerWidth - width - 12));
                picker.style.width = `${width}px`;
                picker.style.left = `${left}px`;
                let top = rect.bottom + 8;
                if (top + picker.offsetHeight > innerHeight - 12 && rect.top > picker.offsetHeight + 8) top = rect.top - picker.offsetHeight - 8;
                picker.style.top = `${Math.max(12, Math.min(top, innerHeight - picker.offsetHeight - 12))}px`;
            };
            const setPeriodFocus = (dateString) => {
                const target = picker.querySelector(`[data-date-value="${dateString}"]:not(:disabled)`);
                target?.focus();
                return Boolean(target);
            };
            const renderPicker = () => {
                picker.replaceChildren();
                const header = document.createElement('div');
                header.className = 'date-picker-header';
                const previous = document.createElement('button');
                previous.type = 'button';
                previous.className = 'date-picker-step';
                previous.setAttribute('aria-label', input.type === 'month' ? 'Tahun sebelumnya' : 'Bulan sebelumnya');
                previous.textContent = '‹';
                const title = document.createElement('strong');
                title.textContent = input.type === 'month' ? String(visible.getFullYear()) : `${datePickerMonths[visible.getMonth()]} ${visible.getFullYear()}`;
                const next = document.createElement('button');
                next.type = 'button';
                next.className = 'date-picker-step';
                next.setAttribute('aria-label', input.type === 'month' ? 'Tahun berikutnya' : 'Bulan berikutnya');
                next.textContent = '›';
                const step = (amount) => {
                    visible = input.type === 'month'
                        ? new Date(visible.getFullYear() + amount, visible.getMonth(), 1, 12)
                        : new Date(visible.getFullYear(), visible.getMonth() + amount, 1, 12);
                    renderPicker();
                    const selectedDate = parseValue();
                    if (input.type === 'month') setPeriodFocus(`${visible.getFullYear()}-${String(selectedDate.getMonth() + 1).padStart(2, '0')}`);
                    else {
                        const day = Math.min(selectedDate.getDate(), new Date(visible.getFullYear(), visible.getMonth() + 1, 0).getDate());
                        setPeriodFocus(`${visible.getFullYear()}-${String(visible.getMonth() + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`);
                    }
                };
                const monthStart = new Date(visible.getFullYear(), visible.getMonth(), 1, 12);
                const monthEnd = new Date(visible.getFullYear(), visible.getMonth() + 1, 0, 12);
                const monthStartValue = `${monthStart.getFullYear()}-${String(monthStart.getMonth() + 1).padStart(2, '0')}-01`;
                const monthEndValue = `${monthEnd.getFullYear()}-${String(monthEnd.getMonth() + 1).padStart(2, '0')}-${String(monthEnd.getDate()).padStart(2, '0')}`;
                previous.disabled = input.type === 'month'
                    ? Boolean(input.min && `${visible.getFullYear() - 1}-${String(visible.getMonth() + 1).padStart(2, '0')}` < input.min.slice(0, 7))
                    : Boolean(input.min && monthEndValue < input.min);
                next.disabled = input.type === 'month'
                    ? Boolean(input.max && `${visible.getFullYear() + 1}-${String(visible.getMonth() + 1).padStart(2, '0')}` > input.max.slice(0, 7))
                    : Boolean(input.max && monthStartValue > input.max);
                previous.addEventListener('click', () => step(-1));
                next.addEventListener('click', () => step(1));
                header.append(previous, title, next);
                picker.append(header);

                if (input.type === 'month') {
                    const grid = document.createElement('div');
                    grid.className = 'date-picker-months';
                    datePickerMonths.forEach((monthName, index) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'date-picker-day';
                        button.textContent = monthName;
                        const monthValue = `${visible.getFullYear()}-${String(index + 1).padStart(2, '0')}`;
                        button.dataset.dateValue = monthValue;
                        button.setAttribute('aria-pressed', String(input.value === `${visible.getFullYear()}-${String(index + 1).padStart(2, '0')}`));
                        if (input.min && monthValue < input.min.slice(0, 7) || input.max && monthValue > input.max.slice(0, 7)) button.disabled = true;
                        button.addEventListener('click', () => syncInput(visible.getFullYear(), index));
                        grid.append(button);
                    });
                    picker.append(grid);
                } else {
                    const grid = document.createElement('div');
                    grid.className = 'date-picker-days';
                    datePickerWeekdays.forEach((weekday) => {
                        const heading = document.createElement('span');
                        heading.className = 'date-picker-weekday';
                        heading.textContent = weekday;
                        grid.append(heading);
                    });
                    const first = new Date(visible.getFullYear(), visible.getMonth(), 1, 12);
                    const start = new Date(first.getFullYear(), first.getMonth(), 1 - first.getDay(), 12);
                    for (let index = 0; index < 42; index++) {
                        const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index, 12);
                        const dateString = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'date-picker-day';
                        button.dataset.dateValue = dateString;
                        button.textContent = String(date.getDate());
                        button.setAttribute('aria-label', `${date.getDate()} ${datePickerMonths[date.getMonth()]} ${date.getFullYear()}`);
                        button.setAttribute('aria-pressed', String(input.value === dateString));
                        if (date.getMonth() !== visible.getMonth()) button.classList.add('is-outside');
                        const now = new Date();
                        if (dateString === `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`) button.classList.add('is-today');
                        if (input.min && dateString < input.min || input.max && dateString > input.max) button.disabled = true;
                        button.addEventListener('click', () => syncInput(date.getFullYear(), date.getMonth(), date.getDate()));
                        grid.append(button);
                    }
                    picker.append(grid);
                }
                const footer = document.createElement('div');
                footer.className = 'date-picker-footer';
                const today = document.createElement('button');
                today.type = 'button';
                today.className = 'date-picker-today';
                today.textContent = input.type === 'month' ? 'Bulan ini' : 'Hari ini';
                const currentMonthValue = `${new Date().getFullYear()}-${String(new Date().getMonth() + 1).padStart(2, '0')}`;
                const currentDateValue = `${currentMonthValue}-${String(new Date().getDate()).padStart(2, '0')}`;
                today.disabled = input.type === 'month'
                    ? Boolean(input.min && currentMonthValue < input.min.slice(0, 7) || input.max && currentMonthValue > input.max.slice(0, 7))
                    : Boolean(input.min && currentDateValue < input.min || input.max && currentDateValue > input.max);
                today.addEventListener('click', () => {
                    const now = new Date();
                    syncInput(now.getFullYear(), now.getMonth(), now.getDate());
                });
                if (!isRequired) {
                    const clear = document.createElement('button');
                    clear.type = 'button';
                    clear.className = 'date-picker-clear';
                    clear.textContent = 'Kosongkan';
                    clear.addEventListener('click', clearInput);
                    footer.append(clear);
                }
                const cancel = document.createElement('button');
                cancel.type = 'button';
                cancel.className = 'date-picker-cancel';
                cancel.textContent = 'Tutup';
                cancel.addEventListener('click', () => closePicker(true));
                footer.append(today, cancel);
                picker.append(footer);
                if (!picker.hidden) positionPicker();
            };
            const openPicker = () => {
                document.querySelectorAll('.date-picker-popover:not([hidden])').forEach((open) => {
                    open.hidden = true;
                    document.querySelector(`[aria-controls="${open.id}"]`)?.setAttribute('aria-expanded', 'false');
                });
                visible = parseValue();
                renderPicker();
                picker.hidden = false;
                if (typeof picker.showPopover === 'function') picker.showPopover();
                trigger.setAttribute('aria-expanded', 'true');
                requestAnimationFrame(() => {
                    positionPicker();
                    (picker.querySelector('[aria-pressed="true"]:not(:disabled)') || picker.querySelector('.date-picker-day:not(:disabled)'))?.focus({ preventScroll: true });
                });
            };
            trigger.addEventListener('click', () => picker.hidden ? openPicker() : closePicker());
            picker.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') { event.preventDefault(); closePicker(true); return; }
                const days = [...picker.querySelectorAll('.date-picker-day')];
                if (!days.length) return;
                const current = days.indexOf(document.activeElement);
                const moves = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: input.type === 'month' ? 3 : 7, ArrowUp: input.type === 'month' ? -3 : -7 };
                if (moves[event.key] !== undefined) {
                    event.preventDefault();
                    const targetIndex = (current < 0 ? 0 : current) + moves[event.key];
                    if (input.type === 'date' && (targetIndex < 0 || targetIndex >= days.length)) {
                        const [year, month, day] = days[Math.max(0, Math.min(days.length - 1, current))].dataset.dateValue.split('-').map(Number);
                        const moved = new Date(year, month - 1, day + moves[event.key], 12);
                        visible = new Date(moved.getFullYear(), moved.getMonth(), 1, 12);
                        renderPicker();
                        setPeriodFocus(`${moved.getFullYear()}-${String(moved.getMonth() + 1).padStart(2, '0')}-${String(moved.getDate()).padStart(2, '0')}`);
                        return;
                    }
                    const direction = Math.sign(moves[event.key]);
                    let target = Math.max(0, Math.min(days.length - 1, targetIndex));
                    while (days[target]?.disabled && target >= 0 && target < days.length) target += direction;
                    if (days[target] && !days[target].disabled) days[target].focus();
                }
            });
            document.addEventListener('pointerdown', (event) => {
                if (!wrapper.contains(event.target) && !picker.contains(event.target)) closePicker();
            });
            window.addEventListener('resize', () => { if (!picker.hidden) positionPicker(); });
            window.addEventListener('scroll', () => { if (!picker.hidden) closePicker(); }, true);
            label.closest('dialog')?.addEventListener('close', () => closePicker());
            label.closest('form')?.addEventListener('submit', (event) => {
                if (!isRequired || input.value) return;
                event.preventDefault();
                trigger.setAttribute('aria-invalid', 'true');
                trigger.focus();
                openPicker();
            }, true);
            input.addEventListener('change', updateValue);
            input.form?.addEventListener('reset', () => requestAnimationFrame(updateValue));
            updateValue();
        });
        const rentTenantSelect = document.querySelector('[name="tenant_id"]');
        const rentAmountInput = document.querySelector('.input-prefix input[name="amount"]');
        const rentAmountWarning = document.querySelector('[data-amount-warning]');
        const rentAmountWarningMessage = document.querySelector('[data-amount-warning-message]');
        if (rentTenantSelect && rentAmountInput) {
            const syncRentAmount = (preserveCurrent = false) => {
                const suggestedAmount = rentTenantSelect.selectedOptions[0]?.dataset.rentAmount || '';
                if (!preserveCurrent || !rentAmountInput.value) rentAmountInput.value = suggestedAmount;
            };
            const syncRentAmountWarning = () => {
                const expected = Number(rentTenantSelect.selectedOptions[0]?.dataset.rentAmount || 0);
                const entered = Number(rentAmountInput.value || 0);
                const showWarning = Boolean(rentTenantSelect.value && entered && expected && entered !== expected);
                if (!rentAmountWarning || !rentAmountWarningMessage) return;
                rentAmountWarning.hidden = !showWarning;
                if (showWarning) {
                    rentAmountWarningMessage.textContent = `Nominal berbeda dari tarif sewa Rp ${expected.toLocaleString('id-ID')}. Pastikan jumlah yang dicatat sesuai pembayaran yang diterima.`;
                }
            };
            rentTenantSelect.addEventListener('change', () => {
                syncRentAmount();
                syncRentAmountWarning();
            });
            rentAmountInput.addEventListener('input', syncRentAmountWarning);
            syncRentAmount(true);
            syncRentAmountWarning();
        }
        const deleteUndoSnackbar = document.querySelector('[data-delete-undo]');
        const deleteUndoMessage = deleteUndoSnackbar?.querySelector('[data-delete-undo-message]');
        const deleteUndoButton = deleteUndoSnackbar?.querySelector('[data-delete-undo-button]');
        const deleteUndoProgress = deleteUndoSnackbar?.querySelector('[data-delete-undo-progress]');
        const UNDO_DURATION_MS = 5000;
        const UNDO_EXIT_MS = 240;
        let pendingDelete = null;
        let deleteNoticeTimeout = null;
        let deleteCloseTimeout = null;
        const startUndoBar = (durationMs = UNDO_DURATION_MS) => {
            if (!deleteUndoProgress) return;
            deleteUndoProgress.style.animation = 'none';
            deleteUndoProgress.hidden = false;
            void deleteUndoProgress.offsetWidth;
            deleteUndoProgress.style.animation = `undo-bar-drain ${durationMs}ms linear forwards`;
        };
        const hideUndoSnackbar = () => {
            if (!deleteUndoSnackbar || deleteUndoSnackbar.hidden) return;
            if (deleteCloseTimeout) clearTimeout(deleteCloseTimeout);
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                deleteUndoSnackbar.classList.remove('is-open', 'is-closing');
                deleteUndoSnackbar.hidden = true;
                deleteUndoButton.hidden = false;
                return;
            }
            deleteUndoSnackbar.classList.remove('is-open');
            deleteUndoSnackbar.classList.add('is-closing');
            deleteCloseTimeout = window.setTimeout(() => {
                deleteUndoSnackbar.classList.remove('is-closing');
                deleteUndoSnackbar.hidden = true;
                deleteUndoButton.hidden = false;
                deleteCloseTimeout = null;
            }, UNDO_EXIT_MS);
        };
        const clearPendingDelete = (showCancelled = false) => {
            if (deleteNoticeTimeout) clearTimeout(deleteNoticeTimeout);
            if (deleteCloseTimeout) clearTimeout(deleteCloseTimeout);
            if (pendingDelete?.timeout) clearTimeout(pendingDelete.timeout);
            pendingDelete = null;
            if (!deleteUndoSnackbar) return;
            if (showCancelled) {
                deleteUndoMessage.textContent = 'Penghapusan dibatalkan.';
                deleteUndoButton.hidden = true;
                if (deleteUndoProgress) {
                    deleteUndoProgress.style.animation = 'none';
                    deleteUndoProgress.hidden = true;
                }
                deleteNoticeTimeout = window.setTimeout(() => {
                    deleteNoticeTimeout = null;
                    hideUndoSnackbar();
                }, 1600);
            } else {
                hideUndoSnackbar();
            }
        };
        deleteUndoButton?.addEventListener('click', () => clearPendingDelete(true));

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.checkValidity()) return;
            const submitter = event.submitter;
            const isDelete = form.querySelector('input[name="_method"][value="DELETE"]');
            if (isDelete && form.dataset.deleteCommitted !== 'true') {
                event.preventDefault();
                if (deleteNoticeTimeout) clearTimeout(deleteNoticeTimeout);
                if (deleteCloseTimeout) clearTimeout(deleteCloseTimeout);
                if (pendingDelete?.timeout) clearTimeout(pendingDelete.timeout);
                const title = form.closest('dialog')?.querySelector('.confirm-copy h2')?.textContent?.trim();
                deleteUndoMessage.textContent = `${title || 'Penghapusan'} · diproses dalam 5 detik.`;
                deleteUndoButton.hidden = false;
                deleteUndoSnackbar.classList.remove('is-closing');
                deleteUndoSnackbar.hidden = false;
                void deleteUndoSnackbar.offsetWidth;
                deleteUndoSnackbar.classList.add('is-open');
                startUndoBar(UNDO_DURATION_MS);
                form.closest('dialog')?.close();
                pendingDelete = {
                    timeout: window.setTimeout(() => {
                        pendingDelete = null;
                        form.dataset.deleteCommitted = 'true';
                        hideUndoSnackbar();
                        if (submitter && submitter.form === form) form.requestSubmit(submitter);
                        else form.requestSubmit();
                    }, UNDO_DURATION_MS),
                };
                return;
            }
            if (!submitter || submitter.disabled) return;
            submitter.disabled = true;
            submitter.setAttribute('aria-busy', 'true');
            submitter.dataset.originalLabel = submitter.textContent.trim();
            submitter.textContent = submitter.dataset.loadingLabel || 'Menyimpan...';
        });

        const mobileSidebar = document.getElementById('mobile-sidebar');
        const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
        const mobileMenuClose = mobileSidebar?.querySelector('[data-mobile-menu-close]');
        const mobileMenuScrim = document.querySelector('[data-mobile-menu-scrim]');
        const mobileMenuMedia = matchMedia('(max-width: 767px)');
        const mobileMenuLinks = [...(mobileSidebar?.querySelectorAll('a[href]') || [])];
        const logoutTriggers = [...document.querySelectorAll('[data-logout-trigger]')];
        const logoutConfirmDialog = document.getElementById('logout-confirm-dialog');
        let lastLogoutTrigger = null;
        const topbar = document.querySelector('.topbar');
        const mainArea = document.querySelector('.main-area');
        const closeMobileMenu = (restoreFocus = false) => {
            mobileSidebar?.classList.remove('is-open');
            if (mobileSidebar) {
                mobileSidebar.inert = mobileMenuMedia.matches;
                mobileSidebar.setAttribute('aria-hidden', String(mobileMenuMedia.matches));
                mobileSidebar.removeAttribute('role');
                mobileSidebar.removeAttribute('aria-modal');
            }
            if (topbar) topbar.inert = false;
            if (mainArea) mainArea.inert = false;
            if (mobileMenuScrim) mobileMenuScrim.hidden = true;
            mobileMenuToggle?.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('mobile-menu-open');
            if (restoreFocus && mobileMenuMedia.matches) mobileMenuToggle?.focus();
        };
        const openMobileMenu = () => {
            if (!mobileMenuMedia.matches || !mobileSidebar) return;
            mobileSidebar.inert = false;
            mobileSidebar.setAttribute('aria-hidden', 'false');
            mobileSidebar.setAttribute('role', 'dialog');
            mobileSidebar.setAttribute('aria-modal', 'true');
            mobileSidebar.classList.add('is-open');
            if (topbar) topbar.inert = true;
            if (mainArea) mainArea.inert = true;
            if (mobileMenuScrim) mobileMenuScrim.hidden = false;
            mobileMenuToggle?.setAttribute('aria-expanded', 'true');
            document.body.classList.add('mobile-menu-open');
            requestAnimationFrame(() => mobileMenuClose?.focus());
        };
        const syncMobileMenu = () => {
            if (!mobileSidebar) return;
            closeMobileMenu();
            mobileSidebar.inert = mobileMenuMedia.matches;
            mobileSidebar.setAttribute('aria-hidden', String(mobileMenuMedia.matches));
        };
        mobileMenuToggle?.addEventListener('click', () => mobileSidebar?.classList.contains('is-open') ? closeMobileMenu(true) : openMobileMenu());
        logoutTriggers.forEach((trigger) => trigger.addEventListener('click', () => {
            lastLogoutTrigger = trigger;
            if (mobileMenuMedia.matches) closeMobileMenu();
            logoutConfirmDialog?.showModal();
        }));
        logoutConfirmDialog?.addEventListener('close', () => {
            if (mobileMenuMedia.matches) mobileMenuToggle?.focus();
            else lastLogoutTrigger?.focus();
        });
        mobileMenuClose?.addEventListener('click', () => closeMobileMenu(true));
        mobileMenuScrim?.addEventListener('click', () => closeMobileMenu(true));
        mobileMenuLinks.forEach((link) => link.addEventListener('click', () => closeMobileMenu()));
        mobileMenuMedia.addEventListener?.('change', syncMobileMenu);
        syncMobileMenu();
        document.addEventListener('keydown', (event) => {
            if (!mobileMenuMedia.matches || !mobileSidebar?.classList.contains('is-open')) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMobileMenu(true);
                return;
            }
            if (event.key !== 'Tab') return;
            const focusable = [...(mobileSidebar?.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])') || [])].filter((item) => item && !item.inert && item.getClientRects().length);
            if (event.shiftKey && document.activeElement === focusable[0]) {
                event.preventDefault();
                focusable.at(-1)?.focus();
            } else if (!event.shiftKey && document.activeElement === focusable.at(-1)) {
                event.preventDefault();
                focusable[0]?.focus();
            }
        });

        const navGroups = [...document.querySelectorAll('.primary-nav, .side-nav')].map((nav) => {
            const links = [...nav.querySelectorAll('a')];
            return { nav, indicator: nav.querySelector('.nav-indicator'), links, activeIndex: links.findIndex(link => link.hasAttribute('aria-current')) };
        });
        let pendingNavTransition = null;
        try {
            pendingNavTransition = JSON.parse(sessionStorage.getItem('koskita-pending-nav-transition') || 'null');
            sessionStorage.removeItem('koskita-pending-nav-transition');
        } catch {}
        const navigationType = performance.getEntriesByType('navigation')[0]?.type;
        const moveNavIndicator = (group, index, fromIndex = index) => {
            const link = group.links[index];
            const fromLink = group.links[fromIndex];
            if (!link || !fromLink || !group.indicator) return;
            group.indicator.style.width = `${link.offsetWidth}px`;
            group.indicator.style.height = `${link.offsetHeight}px`;
            const scaleX = fromLink.offsetWidth / link.offsetWidth;
            const scaleY = fromLink.offsetHeight / link.offsetHeight;
            const x = fromLink.offsetLeft;
            const y = fromLink.offsetTop;
            group.indicator.style.transform = `translate(${x}px, ${y}px) scale(${scaleX}, ${scaleY})`;
        };
        navGroups.forEach((group) => {
            if (!group.indicator || group.activeIndex < 0) return;
            group.nav.classList.add('has-nav-indicator');
            group.links.forEach((link, index) => link.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target === '_blank') return;
                if (index === group.activeIndex) {
                    sessionStorage.removeItem('koskita-pending-nav-transition');
                    return;
                }
                sessionStorage.setItem('koskita-pending-nav-transition', JSON.stringify({ from: group.activeIndex, to: index }));
            }));
            if (!group.nav.getClientRects().length) return;
            const shouldAnimate = navigationType === 'navigate' && pendingNavTransition?.from >= 0 && pendingNavTransition?.to === group.activeIndex && pendingNavTransition.from !== group.activeIndex && !matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (shouldAnimate) {
                moveNavIndicator(group, group.activeIndex, pendingNavTransition.from);
                group.indicator.style.transition = 'none';
                group.indicator.getBoundingClientRect();
                group.nav.classList.add('nav-indicator-ready');
                group.indicator.style.removeProperty('transition');
                requestAnimationFrame(() => {
                    const link = group.links[group.activeIndex];
                    const x = link.offsetLeft;
                    const y = link.offsetTop;
                    group.indicator.style.transform = `translate(${x}px, ${y}px) scale(1, 1)`;
                });
            } else {
                group.indicator.style.transition = 'none';
                moveNavIndicator(group, group.activeIndex);
                group.indicator.getBoundingClientRect();
                group.nav.classList.add('nav-indicator-ready');
                group.indicator.style.removeProperty('transition');
            }
        });
        window.addEventListener('resize', () => navGroups.forEach(group => {
            if (group.activeIndex < 0 || !group.nav.getClientRects().length) return;
            group.indicator.style.transition = 'none';
            moveNavIndicator(group, group.activeIndex);
            group.indicator.getBoundingClientRect();
            group.nav.classList.add('nav-indicator-ready');
            group.indicator.style.removeProperty('transition');
        }));

        const revealTargets = [...document.querySelectorAll('.stats-grid, .dashboard-grid, .room-cards, .table-panel, .form-panel')];
        const hashTarget = window.location.hash ? document.querySelector(window.location.hash) : null;
        if (navigationType === 'navigate' && 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('scroll-revealed');
                    observer.unobserve(entry.target);
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -6% 0px' });
            revealTargets.forEach(element => {
                if (element.getBoundingClientRect().top < innerHeight || (hashTarget && (element === hashTarget || element.contains(hashTarget)))) return;
                element.classList.add('scroll-reveal-pending');
                revealObserver.observe(element);
            });
        }
    </script>
    @yield('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mahkamah Agung - Analytics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* FIX TOTAL SCROLL */
        html {
            margin: 0;
            padding: 0;
            width: 100%;
            overscroll-behavior-y: none;
        }

        body {
            margin: 0;
            padding: 0;
            width: 100%;
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-y: auto;
            overflow-x: hidden;
            height: auto;
        }

        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-thumb {
            background: #10b981;
            border-radius: 10px;
        }

        #preloader {
            transition: opacity 0.5s ease, visibility 0.5s;
        }

        .sidebar-nav {
            background: rgba(15, 23, 42, 0.98);
            border-right: 1px solid rgba(255, 255, 255, 0.06);
        }

        .mobile-top-nav {
            backdrop-filter: blur(15px);
            background: rgba(15, 23, 42, 0.95);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        main {
            width: 100%;
            max-width: 1700px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/govbot.css') }}">
</head>

<body class="antialiased">

    @php
        $activeUser = Auth::guard('web')->user() ?? Auth::guard('sso')->user();
        $activeName = $activeUser ? ($activeUser->nama ?? $activeUser->NamaLengkap ?? $activeUser->name ?? 'Pengguna') : null;
        $activeRole = $activeUser && method_exists($activeUser, 'roleLabel') ? $activeUser->roleLabel() : 'Pegawai SIKEP';
        $activeNip = $activeUser ? ($activeUser->nip ?? $activeUser->NIPBaru ?? '-') : '-';
        $activeSatker = $activeUser && method_exists($activeUser, 'satker') && $activeUser->id_satker
            ? ($activeUser->satker?->NamaSatker ?? '-')
            : null;
    @endphp

    <div id="preloader" class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#0f172a]">
        <div class="flex flex-col items-center">
            <div class="w-16 h-16 border-4 border-emerald-400/20 border-t-emerald-400 rounded-full animate-spin"></div>
            <p class="mt-4 text-emerald-400 font-black italic tracking-widest text-[10px] uppercase animate-pulse">Loading Platform...</p>
        </div>
    </div>

    {{-- Mobile Top Bar (< lg) --}}
    <header class="lg:hidden fixed top-0 left-0 right-0 z-[100] mobile-top-nav text-white h-20 px-4 sm:px-6 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center border border-white/10 shrink-0">
                <img src="{{ asset('logo_ma.png') }}" alt="Logo Mahkamah Agung" class="w-7 h-7 object-contain">
            </div>
            <div class="flex flex-col min-w-0">
                <span class="text-xl font-black italic text-emerald-400 tracking-tighter uppercase leading-none">Sikep</span>
                <span class="text-[9px] font-bold text-slate-400 tracking-[0.2em] uppercase mt-0.5 truncate">Analytics Platform</span>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if ($activeUser)
                <div class="relative" id="mobile-account-wrapper">
                    <button id="mobile-account-toggle" type="button" aria-label="Informasi Akun" aria-expanded="false" aria-haspopup="true"
                        class="w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center hover:bg-emerald-500/30 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.418 0-8 2.015-8 4.5V20h16v-1.5c0-2.485-3.582-4.5-8-4.5z" />
                        </svg>
                    </button>

                    <div id="mobile-account-popover"
                        class="hidden absolute right-0 top-full mt-2 w-72 max-w-[calc(100vw-2rem)] bg-slate-900 border border-slate-700/80 rounded-2xl shadow-2xl p-4 space-y-3 z-[120]">
                        <div class="flex items-center gap-3 pb-3 border-b border-white/10">
                            <div class="w-10 h-10 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.418 0-8 2.015-8 4.5V20h16v-1.5c0-2.485-3.582-4.5-8-4.5z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-white truncate">{{ $activeName }}</div>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 text-[10px] font-bold uppercase tracking-wider">
                                    {{ $activeRole }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-400">NIP</span>
                                <span class="font-mono font-semibold text-slate-200">{{ $activeNip }}</span>
                            </div>
                            @if ($activeSatker)
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-slate-400">Satuan Kerja</span>
                                    <span class="font-semibold text-slate-200 leading-snug">{{ $activeSatker }}</span>
                                </div>
                            @endif
                        </div>

                        <form action="{{ route('logout') }}" method="POST" class="pt-1">
                            @csrf
                            <button type="submit"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-rose-600/90 hover:bg-rose-500 text-white text-xs font-black uppercase tracking-wider transition-all">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <button id="mobile-menu-toggle" type="button" aria-label="Buka Menu"
                class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-200 hover:text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </header>

    {{-- Mobile Backdrop --}}
    <div id="sidebar-backdrop" class="lg:hidden hidden fixed inset-0 z-[105] bg-slate-900/60 backdrop-blur-sm"></div>

    {{-- Left Sidebar --}}
    <aside id="app-sidebar"
        class="fixed top-0 left-0 bottom-0 z-[110] w-72 sidebar-nav text-white flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-all duration-200 ease-out">

        <div class="flex-1 overflow-y-auto min-h-0">
            {{-- Brand & Collapse Toggle --}}
            <div id="sidebar-brand-row" class="px-5 py-6 flex items-center justify-between gap-2 border-b border-white/5">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-11 h-11 bg-white/5 rounded-2xl flex items-center justify-center shadow-lg border border-white/10 shrink-0">
                        <img src="{{ asset('logo_ma.png') }}" alt="Logo Mahkamah Agung" class="w-7 h-7 object-contain">
                    </div>
                    <div data-sidebar-text class="flex flex-col min-w-0">
                        <h1 class="text-2xl font-black italic text-emerald-400 tracking-tighter uppercase leading-none">Sikep</h1>
                        <p class="text-[10px] font-bold text-slate-400 tracking-[0.25em] uppercase mt-1 truncate">Analytics Platform</p>
                    </div>
                </div>
                <button id="sidebar-collapse-toggle" type="button" aria-label="Perkecil atau Perluas Menu" title="Perkecil / Perluas Menu"
                    class="hidden lg:inline-flex p-2 rounded-xl bg-slate-900/90 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white transition shrink-0">
                    <svg id="sidebar-collapse-icon" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <button id="mobile-menu-close" type="button" aria-label="Tutup Menu"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white text-xl leading-none">
                    &times;
                </button>
            </div>

            {{-- Navigation Menu --}}
            <nav class="p-3.5">
                <p data-sidebar-text class="px-3.5 mb-3 text-[10px] font-extrabold uppercase tracking-[0.2em] text-slate-500">Menu Utama</p>
                <ul class="space-y-2">
                    <li>
                        <a href="{{ route('dashboard') }}" title="Insights Center"
                            class="sidebar-link flex items-center px-3.5 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('dashboard') ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
                            </svg>
                            <span data-sidebar-text class="ml-3 truncate">Insights Center</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('performance') }}" title="Performance SKP"
                            class="sidebar-link flex items-center px-3.5 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('performance') ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 14l4-4 4 3 5-6" />
                            </svg>
                            <span data-sidebar-text class="ml-3 truncate">Performance SKP</span>
                        </a>
                    </li>
                    {{-- MENU BARU: TOP SEBARAN PENSIUN (MENGGANTIKAN PREDIKSI PENSIUN) --}}
                    <li>
                        <a href="{{ route('pensiun.top') }}" title="Top Sebaran Pensiun"
                            class="sidebar-link flex items-center px-3.5 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('pensiun.*') ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M7 16v-5m5 5V7m5 9v-8" />
                            </svg>
                            <span data-sidebar-text class="ml-3 truncate">Top Sebaran Pensiun</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('durasi.layanan') }}" title="Durasi Layanan"
                            class="sidebar-link flex items-center px-3.5 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('durasi.layanan') ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                            </svg>
                            <span data-sidebar-text class="ml-3 truncate">Durasi Layanan</span>
                        </a>
                    </li>
                    @if (Auth::guard('web')->user()?->role === 'superadmin')
                        <li>
                            <a href="{{ route('users.index') }}" title="User"
                                class="sidebar-link flex items-center px-3.5 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('users.*') ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.418 0-8 2.015-8 4.5V20h16v-1.5c0-2.485-3.582-4.5-8-4.5z" />
                                </svg>
                                <span data-sidebar-text class="ml-3 truncate">User</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </nav>
        </div>

        {{-- Active User Icon & Account Popover --}}
        @if ($activeUser)
            <div class="p-3.5 border-t border-white/5 relative" id="account-menu-wrapper">
                {{-- Account Info & Logout Popover --}}
                <div id="account-menu-popover"
                    class="hidden absolute bottom-full left-3 w-64 max-w-[calc(100vw-2rem)] mb-3 bg-slate-900 border border-slate-700/80 rounded-2xl shadow-2xl p-4 space-y-3 z-[120]">
                    <div class="flex items-center gap-3 pb-3 border-b border-white/10">
                        <div class="w-10 h-10 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.418 0-8 2.015-8 4.5V20h16v-1.5c0-2.485-3.582-4.5-8-4.5z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-white truncate">{{ $activeName }}</div>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 text-[10px] font-bold uppercase tracking-wider">
                                {{ $activeRole }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">NIP</span>
                            <span class="font-mono font-semibold text-slate-200">{{ $activeNip }}</span>
                        </div>
                        @if ($activeSatker)
                            <div class="flex flex-col gap-0.5">
                                <span class="text-slate-400">Satuan Kerja</span>
                                <span class="font-semibold text-slate-200 leading-snug">{{ $activeSatker }}</span>
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="pt-1">
                        @csrf
                        <button type="submit"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-rose-600/90 hover:bg-rose-500 text-white text-xs font-black uppercase tracking-wider transition-all">
                            Logout
                        </button>
                    </form>
                </div>

                {{-- Clickable Account Icon Trigger --}}
                <button id="account-menu-toggle" type="button" aria-expanded="false" aria-haspopup="true"
                    title="Informasi Akun"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-2xl bg-slate-900/90 hover:bg-slate-800 border border-slate-800 transition-all">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.418 0-8 2.015-8 4.5V20h16v-1.5c0-2.485-3.582-4.5-8-4.5z" />
                            </svg>
                        </div>
                        <span data-sidebar-text class="text-xs font-bold text-slate-200 truncate">Akun</span>
                    </div>
                    <svg data-sidebar-text xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                    </svg>
                </button>
            </div>
        @endif
    </aside>

    <div id="main-content-wrapper" class="lg:pl-72 min-h-screen transition-all duration-200 ease-out">
        <main class="pt-24 lg:pt-10 pb-12 lg:pb-20 px-4 sm:px-6 lg:px-10">
            @yield('konten')
        </main>
    </div>

    <script>
        window.onbeforeunload = function() {
            const preloader = document.getElementById('preloader');
            preloader.style.visibility = 'visible';
            preloader.style.opacity = '1';
        };

        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            preloader.style.opacity = '0';
            setTimeout(() => {
                preloader.style.visibility = 'hidden';
            }, 500);
        });

        (function () {
            const sidebar = document.getElementById('app-sidebar');
            const contentWrapper = document.getElementById('main-content-wrapper');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('mobile-menu-toggle');
            const closeBtn = document.getElementById('mobile-menu-close');
            const collapseBtn = document.getElementById('sidebar-collapse-toggle');
            const collapseIcon = document.getElementById('sidebar-collapse-icon');
            const brandRow = document.getElementById('sidebar-brand-row');
            const textNodes = document.querySelectorAll('[data-sidebar-text]');
            const sidebarLinks = document.querySelectorAll('.sidebar-link');
            const accountToggle = document.getElementById('account-menu-toggle');
            const accountWrapper = document.getElementById('account-menu-wrapper');
            const accountPopover = document.getElementById('account-menu-popover');
            const mobileAccountToggle = document.getElementById('mobile-account-toggle');
            const mobileAccountWrapper = document.getElementById('mobile-account-wrapper');
            const mobileAccountPopover = document.getElementById('mobile-account-popover');

            function applyCollapsedState(collapsed) {
                if (!sidebar || !contentWrapper) return;
                sidebar.classList.toggle('w-72', !collapsed);
                sidebar.classList.toggle('w-20', collapsed);
                contentWrapper.classList.toggle('lg:pl-72', !collapsed);
                contentWrapper.classList.toggle('lg:pl-20', collapsed);

                if (brandRow) {
                    brandRow.classList.toggle('justify-between', !collapsed);
                    brandRow.classList.toggle('flex-col', collapsed);
                    brandRow.classList.toggle('gap-3', collapsed);
                }
                if (collapseIcon) {
                    collapseIcon.classList.toggle('rotate-180', collapsed);
                }

                textNodes.forEach(el => el.classList.toggle('hidden', collapsed));
                sidebarLinks.forEach(el => el.classList.toggle('justify-center', collapsed));

                if (accountToggle) {
                    accountToggle.classList.toggle('justify-between', !collapsed);
                    accountToggle.classList.toggle('justify-center', collapsed);
                }
            }

            let isCollapsed = false;
            try {
                isCollapsed = localStorage.getItem('sikep_sidebar_collapsed') === '1';
            } catch (err) {}
            applyCollapsedState(isCollapsed);

            if (collapseBtn) {
                collapseBtn.addEventListener('click', function () {
                    isCollapsed = !isCollapsed;
                    try {
                        localStorage.setItem('sikep_sidebar_collapsed', isCollapsed ? '1' : '0');
                    } catch (err) {}
                    applyCollapsedState(isCollapsed);
                    setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
                });
            }

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }

            if (openBtn) openBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);

            function bindPopover(toggleBtn, popoverEl, wrapperEl) {
                if (!toggleBtn || !popoverEl) return;

                function setOpen(open) {
                    popoverEl.classList.toggle('hidden', !open);
                    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                toggleBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    setOpen(popoverEl.classList.contains('hidden'));
                });

                document.addEventListener('click', function (e) {
                    if (wrapperEl && !wrapperEl.contains(e.target)) {
                        setOpen(false);
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        setOpen(false);
                    }
                });
            }

            bindPopover(accountToggle, accountPopover, accountWrapper);
            bindPopover(mobileAccountToggle, mobileAccountPopover, mobileAccountWrapper);
        })();

        window.initApiSatkerFilters = function (opts) {
            const satkerEl = document.getElementById(opts.satkerSelectId);
            const searchEl = document.getElementById(opts.satkerSearchId);
            const unitEl = document.getElementById(opts.unitSelectId);
            const tahunEl = opts.tahunSelectId ? document.getElementById(opts.tahunSelectId) : null;
            if (!satkerEl) return;

            let allSatkers = Array.from(satkerEl.options).map(o => ({
                value: String(o.value),
                label: o.textContent
            }));

            function renderSatkerOptions(keyword) {
                const currentVal = String(satkerEl.value || '');
                const q = (keyword || '').trim().toLowerCase();
                satkerEl.innerHTML = '';
                allSatkers.forEach(item => {
                    if (item.value === 'all' || item.value === currentVal || item.label.toLowerCase().includes(q)) {
                        const opt = document.createElement('option');
                        opt.value = item.value;
                        opt.textContent = item.label;
                        if (item.value === currentVal) opt.selected = true;
                        satkerEl.appendChild(opt);
                    }
                });
            }

            if (searchEl) {
                searchEl.addEventListener('input', function () {
                    renderSatkerOptions(this.value);
                });
            }

            fetch(opts.filtersUrl, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    if (res.status !== 'success' || !res.data) return;

                    if (Array.isArray(res.data.satkers) && res.data.satkers.length > 0) {
                        const currentSatker = String(satkerEl.value || '');
                        allSatkers = [];
                        if (res.data.allow_all_satker) {
                            allSatkers.push({ value: 'all', label: 'Semua Satuan Kerja' });
                        }
                        res.data.satkers.forEach(s => {
                            allSatkers.push({
                                value: String(s.IdSatker),
                                label: s.NamaSatker
                            });
                        });
                        satkerEl.innerHTML = '';
                        allSatkers.forEach(item => {
                            const opt = document.createElement('option');
                            opt.value = item.value;
                            opt.textContent = item.label;
                            if (item.value === currentSatker) opt.selected = true;
                            satkerEl.appendChild(opt);
                        });
                        if (searchEl && searchEl.value.trim() !== '') {
                            renderSatkerOptions(searchEl.value);
                        }
                    }

                    if (unitEl && Array.isArray(res.data.pilihan_unit)) {
                        const currentUnit = String(unitEl.value || '2');
                        unitEl.innerHTML = '';
                        res.data.pilihan_unit.forEach(u => {
                            const opt = document.createElement('option');
                            opt.value = String(u.value);
                            opt.textContent = u.label;
                            if (String(u.value) === currentUnit) opt.selected = true;
                            unitEl.appendChild(opt);
                        });
                    }

                    if (tahunEl && Array.isArray(res.data.tahun_skp)) {
                        const currentTahun = String(tahunEl.value || '');
                        tahunEl.innerHTML = '';
                        const allOpt = document.createElement('option');
                        allOpt.value = '';
                        allOpt.textContent = 'Semua Tahun (2022-2025)';
                        if (currentTahun === '') allOpt.selected = true;
                        tahunEl.appendChild(allOpt);
                        res.data.tahun_skp.forEach(t => {
                            const opt = document.createElement('option');
                            opt.value = String(t);
                            opt.textContent = String(t);
                            if (String(t) === currentTahun) opt.selected = true;
                            tahunEl.appendChild(opt);
                        });
                    }
                })
                .catch(() => {});
        };
    </script>

    @if ($activeUser)
        @include('components.govbot')
        <script src="{{ asset('js/govbot.js') }}" defer></script>
    @endif

</body>

</html>

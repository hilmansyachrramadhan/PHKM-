<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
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

        .top-nav {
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
</head>

<body class="antialiased">

    <div id="preloader" class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#0f172a]">
        <div class="flex flex-col items-center">
            <div class="w-16 h-16 border-4 border-emerald-400/20 border-t-emerald-400 rounded-full animate-spin"></div>
            <p class="mt-4 text-emerald-400 font-black italic tracking-widest text-[10px] uppercase animate-pulse">Loading Platform...</p>
        </div>
    </div>

    <nav class="fixed top-0 left-0 right-0 z-[100] top-nav text-white">
        <div class="max-w-[1700px] mx-auto px-10 h-28 flex items-center justify-between">

            <div class="flex items-center gap-5">
                <div class="w-14 h-14 bg-white/5 rounded-2xl flex items-center justify-center shadow-lg border border-white/10">
                    <img src="{{ asset('logo_ma.png') }}" alt="Logo Mahkamah Agung" class="w-10 h-10 object-contain">
                </div>
                <div class="flex flex-col">
                    <h1 class="text-3xl font-black italic text-emerald-400 tracking-tighter uppercase leading-none">Sikep</h1>
                    <p class="text-[10px] font-bold text-slate-500 tracking-[0.3em] uppercase mt-1">Analytics Platform</p>
                </div>
            </div>

            <ul class="hidden lg:flex items-center gap-4 bg-slate-900/80 p-2 rounded-[25px] border border-slate-800">
                <li>
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center px-8 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('dashboard') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>🏠</span> <span class="ml-3">Insights Center</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('performance') }}"
                        class="flex items-center px-8 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('performance') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>📈</span> <span class="ml-3">Performance SKP</span>
                    </a>
                </li>
                {{-- MENU BARU: TOP SEBARAN PENSIUN (MENGGANTIKAN PREDIKSI PENSIUN) --}}
                <li>
                    <a href="{{ route('pensiun.top') }}"
                        class="flex items-center px-8 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('pensiun.*') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>📊</span> <span class="ml-3">Top Sebaran Pensiun</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('durasi.layanan') }}"
                        class="flex items-center px-8 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('durasi.layanan') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>⏱️</span> <span class="ml-3">Durasi Layanan</span>
                    </a>
                </li>
                <!-- <li>
                    <a href="{{ route('pegawai.index') }}"
                        class="flex items-center px-8 py-3.5 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('pegawai.*') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>👥</span> <span class="ml-3">Kelola Pegawai</span>
                    </a>
                </li> -->
            </ul>

            @php
                $activeUser = Auth::guard('web')->user() ?? Auth::guard('sso')->user();
            @endphp
            @if ($activeUser)
                <div class="flex items-center gap-3 bg-slate-900/80 px-4 py-2 rounded-2xl border border-slate-800">
                    <div class="text-right leading-tight hidden sm:block">
                        <div class="text-xs font-bold text-white">
                            {{ $activeUser->nama ?? $activeUser->NamaLengkap ?? $activeUser->name ?? 'Pengguna' }}
                        </div>
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">
                            {{ method_exists($activeUser, 'roleLabel') ? $activeUser->roleLabel() : 'Pegawai SIKEP' }}
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-rose-600/90 hover:bg-rose-500 text-white text-xs font-black uppercase tracking-wider transition-all">
                            Logout
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </nav>

    <main class="pt-40 pb-20 px-10">
        @yield('konten')
    </main>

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
    </script>

</body>

</html>
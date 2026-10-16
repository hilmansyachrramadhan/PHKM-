<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mahkamah Agung - Analytics</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Core Stylesheets -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Core Scripts (Centralized) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    @stack('styles')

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

            <ul class="hidden lg:flex items-center gap-3 bg-slate-900/80 p-2 rounded-[25px] border border-slate-800">
                <li>
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center px-6 py-3 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('dashboard') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>🏠</span> <span class="ml-2.5">Insights Center</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('performance') }}"
                        class="flex items-center px-6 py-3 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('performance') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>📈</span> <span class="ml-2.5">Performance SKP</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pensiun.top') }}"
                        class="flex items-center px-6 py-3 rounded-2xl transition-all text-sm font-black {{ Request::routeIs('pensiun.*') ? 'bg-emerald-600 text-white shadow-xl shadow-emerald-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>📊</span> <span class="ml-2.5">Top Sebaran Pensiun</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <main class="pt-40 pb-20 px-10">
        @yield('konten')
    </main>

    <script>
        window.onbeforeunload = function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.visibility = 'visible';
                preloader.style.opacity = '1';
            }
        };

        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.opacity = '0';
                setTimeout(() => {
                    preloader.style.visibility = 'hidden';
                }, 500);
            }
        });
    </script>

    @stack('scripts')

</body>

</html>
@extends('layouts.main')

@section('konten')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>

{{-- 1. FILTER --}}
<div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[40px] border border-slate-100 shadow-sm mb-8 lg:mb-10">
    <form action="{{ route('dashboard') }}" method="GET" id="filterForm">
        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4 block">Cari &amp; Pilih Satuan Kerja</label>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-3">
                <input type="text" id="satkerSearch" placeholder="Cari Satuan Kerja..."
                    class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-white font-semibold text-sm text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div class="md:col-span-4">
                <select
                    name="satker"
                    id="selectSatker"
                    required
                    class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                    @if(!empty($allow_all_satker))
                    <option value="all" {{ (string) ($selected_satker ?? 'all') === 'all' ? 'selected' : '' }}>
                        Semua Satuan Kerja
                    </option>
                    @endif
                    @foreach($list_satker as $s)
                    <option
                        value="{{ $s->IdSatker }}"
                        {{ (string) ($selected_satker ?? '') === (string) $s->IdSatker ? 'selected' : '' }}>
                        {{ $s->NamaSatker }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4">
                <select name="pilihanUnitRingkas" id="pilihanUnitRingkas" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                    @if(!empty($allow_all_satker))
                    <option value="1" {{ request('pilihanUnitRingkas', 2) == 1 ? 'selected' : '' }}>Beserta satker di bawahnya</option>
                    @endif
                    <option value="2" {{ empty($allow_all_satker) || request('pilihanUnitRingkas', 2) == 2 ? 'selected' : '' }}>Hanya satker ini saja</option>
                </select>
            </div>
            <div class="md:col-span-1 flex justify-center">
                @if(!empty($allow_all_satker) && $selected_satker)
                <a href="{{ route('dashboard') }}" class="p-4 bg-slate-100 text-slate-500 rounded-2xl hover:bg-slate-200 transition-all shadow-sm">✕</a>
                @endif
            </div>
        </div>
    </form>
</div>

{{-- 2. TOP CARDS --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
    <div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[35px] border border-slate-100 shadow-sm flex items-center justify-between gap-3">
        <div class="w-12 h-12 sm:w-16 sm:h-16 bg-indigo-50 rounded-2xl flex items-center justify-center text-2xl sm:text-3xl shrink-0">🪪</div>
        <div class="text-right min-w-0">
            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Pegawai Aktif</p>
            <h3 id="kpi-total-aktif" class="text-2xl sm:text-4xl font-black text-slate-800 tracking-tighter">{{ number_format($card_atas['total_aktif']) }}</h3>
        </div>
    </div>
    <div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[35px] border border-slate-100 shadow-sm flex items-center justify-between gap-3">
        <div class="w-12 h-12 sm:w-16 sm:h-16 bg-emerald-50 rounded-2xl flex items-center justify-center text-2xl sm:text-3xl shrink-0">⚖️</div>
        <div class="text-right min-w-0">
            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Pegawai Teknis</p>
            <h3 id="kpi-total-teknis" class="text-2xl sm:text-4xl font-black text-slate-800 tracking-tighter">{{ number_format($card_atas['total_teknis']) }}</h3>
        </div>
    </div>
    <div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[35px] border border-slate-100 shadow-sm flex items-center justify-between gap-3">
        <div class="w-12 h-12 sm:w-16 sm:h-16 bg-rose-50 rounded-2xl flex items-center justify-center text-2xl sm:text-3xl shrink-0">📊</div>
        <div class="text-right min-w-0">
            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Non-Teknis</p>
            <h3 id="kpi-total-non-teknis" class="text-2xl sm:text-4xl font-black text-slate-800 tracking-tighter">{{ number_format($card_atas['total_non_teknis']) }}</h3>
        </div>
    </div>
</div>

{{-- 3. MAP --}}
<div class="bg-white p-2 rounded-3xl lg:rounded-[45px] border border-slate-100 shadow-sm mb-8 lg:mb-10 overflow-hidden">
    <div id="map" class="h-[340px] sm:h-[420px] lg:h-[500px] w-full rounded-2xl lg:rounded-[35px] z-0"></div>
</div>

{{-- 4. BARIS 1: WILAYAH KERJA (3/4) & INSTANSI (1/4) --}}
@if($levelSatker == 1)
<div id="row-wilayah-instansi" class="{{ ((string) ($selected_satker ?? '') === 'all' || request('pilihanUnitRingkas', 2) == 1) ? '' : 'hidden' }} grid grid-cols-1 lg:grid-cols-4 gap-6 mb-10">
    <div class="lg:col-span-3 bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm text-center">
        <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Sebaran Wilayah Kerja (Nasional)</p>
        <div class="h-[300px] sm:h-[400px] flex justify-center"><canvas id="chartSebaranPulau"></canvas></div>
    </div>
    <div class="lg:col-span-1 bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm text-center flex flex-col justify-center">
        <!-- <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Instansi</p>
        <div class="flex items-center justify-center h-full text-slate-300 font-bold italic text-sm text-center">
            Instansi Pusat & Daerah<br>(Menunggu Query)
        </div> -->
        <div class="bg-white p-4 sm:p-6 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Lokasi</p>
            <div class="h-[280px] sm:h-[350px] flex justify-center"><canvas id="chartSebaranPusatKantor"></canvas></div>
        </div>
    </div>
</div>
@endif

{{-- 5. BARIS 2: GENDER & TOTAL JENIS --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-10 mb-8 lg:mb-10 text-center">
    <div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-md">
        <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Gender Ratio</p>
        <div class="h-[280px] sm:h-[350px] flex justify-center"><canvas id="chartGender"></canvas></div>
    </div>
    <div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm text-center">
        <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Total Pegawai Per Jenis</p>
        <div class="h-[280px] sm:h-[350px] flex justify-center"><canvas id="chartJenisTotal"></canvas></div>
    </div>
</div>

{{-- 6. BARIS 3: GENERASI & AGE GROUP --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-10 mb-8 lg:mb-10 text-center">
    <div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Sebaran Generasi</p>
        <div class="h-[280px] sm:h-[350px] flex justify-center"><canvas id="chartGenerasiHalamanDepan"></canvas></div>
    </div>
    <div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Sebaran Umur</p>
        <div class="h-[280px] sm:h-[350px] flex justify-center"><canvas id="chartUmur"></canvas></div>
    </div>
</div>

{{-- 7. BARIS 4: MASA KERJA (UNIFIED UI - INDIGO) --}}
<div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm text-center mb-8 lg:mb-10">
    <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Masa Kerja (Tahun)</p>
    <div class="h-[300px] sm:h-[400px] sm:px-5 w-full">
        <canvas id="chartMasaKerja"></canvas>
    </div>
</div>

{{-- 8. DISTRIBUSI STATUS PEGAWAI (UNIFIED UI - INDIGO) --}}
<div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm text-center mb-8 lg:mb-10">
    <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Distribusi Status Pegawai</p>
    <div class="h-[340px] sm:h-[500px] sm:px-5 w-full">
        <canvas id="chartStatus"></canvas>
    </div>
</div>

{{-- 9. GOLONGAN DETAIL (AUTO-HIDE) --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-10 mb-8 lg:mb-10">
    <div id="cardPNS" class="{{ count($gol_pns) > 0 ? '' : 'hidden' }} bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Golongan PNS</h4>
        <div class="h-[260px] sm:h-[300px]"><canvas id="chartPNS"></canvas></div>
    </div>
    <div id="cardPPPK" class="{{ count($gol_pppk) > 0 ? '' : 'hidden' }} bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Golongan PPPK</h4>
        <div class="h-[260px] sm:h-[300px]"><canvas id="chartPPPK"></canvas></div>
    </div>
    <div id="cardMiliter" class="{{ count($gol_militer) > 0 ? '' : 'hidden' }} bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Pangkat Militer</h4>
        <div class="h-[260px] sm:h-[300px]"><canvas id="chartMiliter"></canvas></div>
    </div>
    <div id="cardPolri" class="{{ count($gol_polri) > 0 ? '' : 'hidden' }} bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Pangkat Polri</h4>
        <div class="h-[260px] sm:h-[300px]"><canvas id="chartPolri"></canvas></div>
    </div>
</div>

{{-- 10. TINGKAT PENDIDIKAN (LEBAR) --}}
<div class="bg-white p-5 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[50px] border border-slate-100 shadow-sm text-center mb-8 lg:mb-10">
    <p class="text-slate-400 text-xs font-black uppercase mb-6 lg:mb-8 tracking-[0.2em]">Tingkat Pendidikan Pegawai</p>
    <div class="h-[320px] sm:h-[450px] w-full"><canvas id="chartPendidikan"></canvas></div>
</div>

<script>
    const palette = {
        emerald: '#10b981',
        teal: '#14b8a6',
        green: '#22c55e',
        pink: '#f472b6',
        indigo: '#4f46e5',
        amber: '#f59e0b',
        red: '#ef4444',
        slate: '#64748b'
    };
    Chart.register(ChartDataLabels);

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.font.weight = 'bold';
    Chart.defaults.color = '#334155';

    $(document).ready(function() {
        const $satkerSelect = $('#selectSatker');
        const $unitSelect = $('#pilihanUnitRingkas');
        const chartInstances = {};

        window.initApiSatkerFilters({
            satkerSelectId: 'selectSatker',
            satkerSearchId: 'satkerSearch',
            unitSelectId: 'pilihanUnitRingkas',
            filtersUrl: '{{ route("api.v1.filters") }}',
        });

        const map = L.map('map', {
            scrollWheelZoom: false
        }).setView([-2.5489, 118.0149], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png').addTo(map);
        const markerLayer = L.layerGroup().addTo(map);

        const renderMarkers = (markers) => {
            markerLayer.clearLayers();
            const validPoints = [];
            (markers || []).forEach(loc => {
                const lat = parseFloat(loc.lat);
                const lng = parseFloat(loc.lng);
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    validPoints.push([lat, lng]);
                    L.marker([lat, lng])
                        .addTo(markerLayer)
                        .bindPopup(`<b>${loc.NamaSatker}</b><br>${loc.total_pegawai} Pegawai`);
                }
            });

            if (validPoints.length === 1) {
                map.setView(validPoints[0], 10);
            } else if (validPoints.length > 1) {
                map.setView([-2.5489, 118.0149], 5);
            }
        };

        const renderIfExist = (id, config) => {
            const canvas = document.getElementById(id);
            if (!canvas) return;
            if (chartInstances[id]) {
                chartInstances[id].destroy();
            }
            chartInstances[id] = new Chart(canvas, config);
        };

        // --- KONFIGURASI UI UNIFIED (Indigo Style) ---
        const unifiedBarOptions = {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                datalabels: {
                    anchor: 'end',
                    align: 'right',
                    offset: 10,
                    color: '#4f46e5',
                    font: {
                        size: 12,
                        weight: 'bold'
                    },
                    formatter: (v) => v.toLocaleString('id-ID')
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grace: '10%',
                    grid: {
                        borderDash: [5, 5],
                        color: '#e2e8f0'
                    },
                    ticks: {
                        callback: (v) => v.toLocaleString('id-ID')
                    }
                },
                y: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#1e293b',
                        font: {
                            size: 12
                        }
                    }
                }
            }
        };

        const rankConf = (data, color, label) => ({
            type: 'bar',
            data: {
                labels: (data || []).map(d => (d.label || d.pangkat)),
                datasets: [{
                    label: label,
                    data: (data || []).map(d => d.total),
                    backgroundColor: color,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: (v) => v.toLocaleString('id-ID')
                    }
                }
            }
        });

        function renderAllCharts(profiling, islands, offices) {
            if (profiling.card_atas) {
                $('#kpi-total-aktif').text(Number(profiling.card_atas.total_aktif || 0).toLocaleString('en-US'));
                $('#kpi-total-teknis').text(Number(profiling.card_atas.total_teknis || 0).toLocaleString('en-US'));
                $('#kpi-total-non-teknis').text(Number(profiling.card_atas.total_non_teknis || 0).toLocaleString('en-US'));
            }

            renderIfExist('chartSebaranPulau', {
                type: 'bar',
                data: {
                    labels: (islands || []).map(d => d.blok_pulau),
                    datasets: [{
                        data: (islands || []).map(d => d.total),
                        backgroundColor: palette.indigo,
                        borderRadius: 10
                    }]
                },
                options: unifiedBarOptions
            });

            renderIfExist('chartSebaranPusatKantor', {
                type: 'pie',
                data: {
                    labels: (offices || []).map(d => d.NamaLokasi),
                    datasets: [{
                        data: (offices || []).map(d => d.total),
                        backgroundColor: [palette.red, palette.indigo, palette.emerald, palette.amber, palette.slate],
                        borderWidth: 5,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        datalabels: {
                            anchor: 'center',
                            align: 'center',
                            color: '#fff',
                            formatter: (v, ctx) => {
                                let sum = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                                return sum ? (v * 100 / sum).toFixed(1) + "%" : "0%";
                            }
                        }
                    }
                }
            });

            const filteredMasaKerja = (profiling.statistik_masa_kerja || []).filter(d => d.label !== "Tidak Ada Riwayat" && d.label !== null);
            renderIfExist('chartMasaKerja', {
                type: 'bar',
                data: {
                    labels: filteredMasaKerja.map(d => d.label),
                    datasets: [{
                        data: filteredMasaKerja.map(d => d.total),
                        backgroundColor: palette.indigo,
                        borderRadius: 10
                    }]
                },
                options: unifiedBarOptions
            });

            const filteredStatus = (profiling.statistik_status || []).filter(d => d.nama_status !== "Data Invalid" && d.nama_status !== null);
            renderIfExist('chartStatus', {
                type: 'bar',
                data: {
                    labels: filteredStatus.map(d => d.nama_status),
                    datasets: [{
                        data: filteredStatus.map(d => d.total),
                        backgroundColor: palette.indigo,
                        borderRadius: 10
                    }]
                },
                options: unifiedBarOptions
            });

            renderIfExist('chartGender', {
                type: 'doughnut',
                data: {
                    labels: ['Laki-laki', 'Perempuan'],
                    datasets: [{
                        data: (profiling.statistik_gender || []).map(d => d.total),
                        backgroundColor: [palette.emerald, palette.pink],
                        cutout: '70%',
                        borderRadius: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        datalabels: {
                            formatter: (v) => v.toLocaleString('id-ID')
                        }
                    }
                }
            });

            renderIfExist('chartGenerasiHalamanDepan', {
                type: 'pie',
                data: {
                    labels: (profiling.statistik_generasi || []).map(d => d.label_generasi),
                    datasets: [{
                        data: (profiling.statistik_generasi || []).map(d => d.total),
                        backgroundColor: [palette.red, palette.indigo, palette.emerald, palette.amber, palette.slate],
                        borderWidth: 5,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        datalabels: {
                            anchor: 'center',
                            align: 'center',
                            color: '#fff',
                            formatter: (v, ctx) => {
                                let sum = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                                return sum ? (v * 100 / sum).toFixed(1) + "%" : "0%";
                            }
                        }
                    }
                }
            });

            renderIfExist('chartJenisTotal', {
                type: 'bar',
                data: {
                    labels: (profiling.statistik_jenis_total || []).map(d => d.kelompok_jenis),
                    datasets: [{
                        label: 'Total',
                        data: (profiling.statistik_jenis_total || []).map(d => d.total),
                        backgroundColor: [palette.emerald, palette.indigo, palette.amber, palette.red],
                        borderRadius: 12,
                        barThickness: 40
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        datalabels: { anchor: 'end', align: 'top', formatter: (v) => v.toLocaleString('id-ID') }
                    }
                }
            });

            renderIfExist('chartUmur', {
                type: 'bar',
                data: {
                    labels: (profiling.statistik_umur || []).map(d => d.kelompok_umur),
                    datasets: [{
                        label: 'Usia',
                        data: (profiling.statistik_umur || []).map(d => d.total),
                        backgroundColor: palette.green,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { datalabels: { anchor: 'end', align: 'top', formatter: (v) => v.toLocaleString('id-ID') } }
                }
            });

            renderIfExist('chartPendidikan', {
                type: 'bar',
                data: {
                    labels: (profiling.statistik_pendidikan || []).map(d => d.label),
                    datasets: [{
                        label: 'Pendidikan',
                        data: (profiling.statistik_pendidikan || []).map(d => d.total),
                        backgroundColor: palette.emerald,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { datalabels: { anchor: 'end', align: 'top', formatter: (v) => v.toLocaleString('id-ID') } }
                }
            });

            const rankCards = [
                { cardId: 'cardPNS', chartId: 'chartPNS', rows: profiling.gol_pns || [], color: palette.emerald, label: 'PNS' },
                { cardId: 'cardPPPK', chartId: 'chartPPPK', rows: profiling.gol_pppk || [], color: palette.teal, label: 'PPPK' },
                { cardId: 'cardMiliter', chartId: 'chartMiliter', rows: profiling.gol_militer || [], color: palette.green, label: 'Militer' },
                { cardId: 'cardPolri', chartId: 'chartPolri', rows: profiling.gol_polri || [], color: '#84cc16', label: 'Polri' },
            ];
            rankCards.forEach(item => {
                const cardEl = document.getElementById(item.cardId);
                if (!cardEl) return;
                if (item.rows.length > 0) {
                    cardEl.classList.remove('hidden');
                    renderIfExist(item.chartId, rankConf(item.rows, item.color, item.label));
                } else {
                    cardEl.classList.add('hidden');
                }
            });
        }

        const initialProfiling = {
            card_atas: @json($card_atas),
            statistik_masa_kerja: @json($statistik_masa_kerja),
            statistik_status: @json($statistik_status),
            statistik_gender: @json($statistik_gender),
            statistik_generasi: @json($statistik_generasi),
            statistik_jenis_total: @json($statistik_jenis_total),
            statistik_umur: @json($statistik_umur),
            statistik_pendidikan: @json($statistik_pendidikan),
            gol_pns: @json($gol_pns),
            gol_pppk: @json($gol_pppk),
            gol_militer: @json($gol_militer),
            gol_polri: @json($gol_polri),
        };
        const initialIslands = @json($sebaran_pulau);
        const initialOffices = @json($sebaran_pusat_kantor);

        renderAllCharts(initialProfiling, initialIslands, initialOffices);

        function loadDashboardViaApi(syncUrl = false) {
            const params = new URLSearchParams();
            if ($satkerSelect.val()) params.set('satker', $satkerSelect.val());
            if ($unitSelect.val()) params.set('pilihanUnitRingkas', $unitSelect.val());
            const query = params.toString() ? '?' + params.toString() : '';

            if (syncUrl) {
                window.history.replaceState({}, '', '{{ route("dashboard") }}' + query);
            }

            const wilayahRow = document.getElementById('row-wilayah-instansi');
            if (wilayahRow) {
                wilayahRow.classList.toggle('hidden', $satkerSelect.val() !== 'all' && String($unitSelect.val()) !== '1');
            }

            Promise.all([
                fetch('{{ route("api.v1.profiling") }}' + query, { headers: { 'Accept': 'application/json' } }).then(r => r.json()),
                fetch('{{ route("api.v1.spatial.markers") }}' + query, { headers: { 'Accept': 'application/json' } }).then(r => r.json()),
                fetch('{{ route("api.v1.spatial.islands") }}' + query, { headers: { 'Accept': 'application/json' } }).then(r => r.json()),
                fetch('{{ route("api.v1.spatial.offices") }}' + query, { headers: { 'Accept': 'application/json' } }).then(r => r.json()),
            ])
            .then(([profRes, markerRes, islandRes, officeRes]) => {
                if (profRes.status === 'success' && profRes.data) {
                    renderAllCharts(
                        profRes.data,
                        islandRes.status === 'success' ? islandRes.data : initialIslands,
                        officeRes.status === 'success' ? officeRes.data : initialOffices
                    );
                }
                if (markerRes.status === 'success' && markerRes.data) {
                    renderMarkers(markerRes.data);
                }
            })
            .catch(() => renderMarkers(@json($map_data)));
        }

        // Initial hydration via RESTful API
        loadDashboardViaApi(false);

        $('#filterForm').on('submit', function(e) {
            e.preventDefault();
            loadDashboardViaApi(true);
        });

        $satkerSelect.on('change', function() {
            if ($(this).val() !== undefined) loadDashboardViaApi(true);
        });
        $unitSelect.on('change', function() {
            loadDashboardViaApi(true);
        });
    });
</script>
@endsection
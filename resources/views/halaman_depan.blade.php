@extends('layouts.main')

@section('konten')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
    .select2-container--default .select2-selection--single {
        border-radius: 20px !important;
        border: 1px solid #e2e8f0 !important;
        height: 50px !important;
        padding: 10px !important;
        background: #f8fafc !important;
        font-weight: 700 !important;
        color: #334155 !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 48px !important;
    }
</style>

{{-- 1. FILTER --}}
<div class="bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm mb-10">
    <form action="{{ route('dashboard') }}" method="GET" id="filterForm">
        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4 block">Cari & Pilih Satuan Kerja</label>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <div class="md:col-span-7">
                <select
                    name="satker"
                    id="selectSatker"
                    required
                    onchange="this.form.submit()"
                    class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                    @foreach($list_satker as $s)
                    <option
                        value="{{ $s->IdSatker }}"
                        {{ ($selected_satker ?? $list_satker[0]->IdSatker) == $s->IdSatker ? 'selected' : '' }}>
                        {{ $s->NamaSatker }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4">
                <select name="pilihanUnitRingkas" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none" onchange="this.form.submit()">
                    <option value="1" {{ request('pilihanUnitRingkas', 2) == 1 ? 'selected' : '' }}>Beserta satker di bawahnya</option>
                    <option value="2" {{ request('pilihanUnitRingkas', 2) == 2 ? 'selected' : '' }}>Hanya satker ini saja</option>
                </select>
            </div>
            <div class="md:col-span-1 flex justify-center">
                @if($selected_satker)
                <a href="{{ route('dashboard') }}" class="p-4 bg-slate-100 text-slate-500 rounded-2xl hover:bg-slate-200 transition-all shadow-sm">✕</a>
                @endif
            </div>
        </div>
    </form>
</div>

{{-- 2. TOP CARDS --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
    <div class="bg-white p-8 rounded-[35px] border border-slate-100 shadow-sm flex items-center justify-between">
        <div class="w-16 h-16 bg-indigo-50 rounded-2xl flex items-center justify-center text-3xl">🪪</div>
        <div class="text-right">
            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Pegawai Aktif</p>
            <h3 class="text-4xl font-black text-slate-800 tracking-tighter">{{ number_format($card_atas['total_aktif']) }}</h3>
        </div>
    </div>
    <div class="bg-white p-8 rounded-[35px] border border-slate-100 shadow-sm flex items-center justify-between">
        <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center text-3xl">⚖️</div>
        <div class="text-right">
            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Pegawai Teknis</p>
            <h3 class="text-4xl font-black text-slate-800 tracking-tighter">{{ number_format($card_atas['total_teknis']) }}</h3>
        </div>
    </div>
    <div class="bg-white p-8 rounded-[35px] border border-slate-100 shadow-sm flex items-center justify-between">
        <div class="w-16 h-16 bg-rose-50 rounded-2xl flex items-center justify-center text-3xl">📊</div>
        <div class="text-right">
            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Non-Teknis</p>
            <h3 class="text-4xl font-black text-slate-800 tracking-tighter">{{ number_format($card_atas['total_non_teknis']) }}</h3>
        </div>
    </div>
</div>

{{-- 3. MAP --}}
<div class="bg-white p-2 rounded-[45px] border border-slate-100 shadow-sm mb-10 overflow-hidden">
    <div id="map" class="h-[500px] w-full rounded-[35px] z-0"></div>
</div>

{{-- 4. BARIS 1: WILAYAH KERJA (3/4) & INSTANSI (1/4) --}}
@if($levelSatker == 1 && request('pilihanUnitRingkas', 2) == 1)
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-10">
    <div class="lg:col-span-3 bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm text-center">
        <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Sebaran Wilayah Kerja (Nasional)</p>
        <div class="h-[400px] flex justify-center"><canvas id="chartSebaranPulau"></canvas></div>
    </div>
    <div class="lg:col-span-1 bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm text-center flex flex-col justify-center">
        <!-- <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Instansi</p>
        <div class="flex items-center justify-center h-full text-slate-300 font-bold italic text-sm text-center">
            Instansi Pusat & Daerah<br>(Menunggu Query)
        </div> -->
        <div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Lokasi</p>
            <div class="h-[350px] flex justify-center"><canvas id="chartSebaranPusatKantor"></canvas></div>
        </div>
    </div>
</div>
@endif

{{-- 5. BARIS 2: GENDER & TOTAL JENIS --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-10 mb-10 text-center">
    <div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-md">
        <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Gender Ratio</p>
        <div class="h-[350px] flex justify-center"><canvas id="chartGender"></canvas></div>
    </div>
    <div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm text-center">
        <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Total Pegawai Per Jenis</p>
        <div class="h-[350px] flex justify-center"><canvas id="chartJenisTotal"></canvas></div>
    </div>
</div>

{{-- 6. BARIS 3: GENERASI & AGE GROUP --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-10 mb-10 text-center">
    <div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Sebaran Generasi</p>
        <div class="h-[350px] flex justify-center"><canvas id="chartGenerasiHalamanDepan"></canvas></div>
    </div>
    <div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Sebaran Umur</p>
        <div class="h-[350px] flex justify-center"><canvas id="chartUmur"></canvas></div>
    </div>
</div>

{{-- 7. BARIS 4: MASA KERJA (UNIFIED UI - INDIGO) --}}
<div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm text-center mb-10">
    <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Masa Kerja (Tahun)</p>
    <div class="h-[400px] px-5 w-full">
        <canvas id="chartMasaKerja"></canvas>
    </div>
</div>

{{-- 8. DISTRIBUSI STATUS PEGAWAI (UNIFIED UI - INDIGO) --}}
<div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm text-center mb-10">
    <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Distribusi Status Pegawai</p>
    <div class="h-[500px] px-5 w-full">
        <canvas id="chartStatus"></canvas>
    </div>
</div>

{{-- 9. GOLONGAN DETAIL (AUTO-HIDE) --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-10 mb-10">
    @if(count($gol_pns) > 0)
    <div class="bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Golongan PNS</h4>
        <div class="h-[300px]"><canvas id="chartPNS"></canvas></div>
    </div>
    @endif
    @if(count($gol_pppk) > 0)
    <div class="bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Golongan PPPK</h4>
        <div class="h-[300px]"><canvas id="chartPPPK"></canvas></div>
    </div>
    @endif
    @if(count($gol_militer) > 0)
    <div class="bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Pangkat Militer</h4>
        <div class="h-[300px]"><canvas id="chartMiliter"></canvas></div>
    </div>
    @endif
    @if(count($gol_polri) > 0)
    <div class="bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm text-center">
        <h4 class="text-slate-800 font-bold mb-6 text-sm uppercase">Pangkat Polri</h4>
        <div class="h-[300px]"><canvas id="chartPolri"></canvas></div>
    </div>
    @endif
</div>

{{-- 10. TINGKAT PENDIDIKAN (LEBAR) --}}
<div class="bg-white p-10 rounded-[50px] border border-slate-100 shadow-sm text-center mb-10">
    <p class="text-slate-400 text-xs font-black uppercase mb-8 tracking-[0.2em]">Tingkat Pendidikan Pegawai</p>
    <div class="h-[450px] w-full"><canvas id="chartPendidikan"></canvas></div>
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
        $('#selectSatker').select2({
            placeholder: "-- Cari Satuan Kerja --",
            allowClear: true,
            width: '100%'
        });
        $('#selectSatker').on('change', function() {
            if ($(this).val() !== undefined) $('#filterForm').submit();
        });

        var map = L.map('map', {
            scrollWheelZoom: false
        }).setView([-2.5489, 118.0149], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png').addTo(map);
        // Komunikasi RESTful API: Mengambil data koordinat titik satker secara asinkron
        const spatialApiUrl = '{{ route("api.v1.spatial.markers") }}' + window.location.search;
        fetch(spatialApiUrl)
            .then(res => res.json())
            .then(res => {
                const markers = (res.status === 'success' && res.data) ? res.data : (@json($map_data) || []);
                markers.forEach(loc => {
                    if (loc.lat && loc.lng) {
                        L.marker([parseFloat(loc.lat), parseFloat(loc.lng)])
                            .addTo(map)
                            .bindPopup(`<b>${loc.NamaSatker}</b><br>${loc.total_pegawai} Pegawai`);
                    }
                });
            })
            .catch(() => {
                @json($map_data).forEach(loc => {
                    if (loc.lat && loc.lng) {
                        L.marker([parseFloat(loc.lat), parseFloat(loc.lng)])
                            .addTo(map)
                            .bindPopup(`<b>${loc.NamaSatker}</b><br>${loc.total_pegawai} Pegawai`);
                    }
                });
            });

        const renderIfExist = (id, config) => {
            if (document.getElementById(id)) new Chart(document.getElementById(id), config);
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

        // 1. SEBARAN WILAYAH KERJA
        renderIfExist('chartSebaranPulau', {
            type: 'bar',
            data: {
                labels: @json($sebaran_pulau).map(d => d.blok_pulau),
                datasets: [{
                    data: @json($sebaran_pulau).map(d => d.total),
                    backgroundColor: palette.indigo,
                    borderRadius: 10
                }]
            },
            options: unifiedBarOptions
        });

        // 2. MASA KERJA (FILTER DATA KOSONG)
        const rawMasaKerja = @json($statistik_masa_kerja);
        const filteredMasaKerja = rawMasaKerja.filter(d => d.label !== "Tidak Ada Riwayat" && d.label !== null);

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

        // 3. STATUS PEGAWAI (FILTER DATA KOSONG)
        const rawStatus = @json($statistik_status);
        const filteredStatus = rawStatus.filter(d => d.nama_status !== "Data Invalid" && d.nama_status !== null);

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

        // --- Pie/Doughnut Charts ---
        renderIfExist('chartGender', {
            type: 'doughnut',
            data: {
                labels: ['Laki-laki', 'Perempuan'],
                datasets: [{
                    data: @json($statistik_gender).map(d => d.total),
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
                labels: @json($statistik_generasi).map(d => d.label_generasi),
                datasets: [{
                    data: @json($statistik_generasi).map(d => d.total),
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
                            return (v * 100 / sum).toFixed(1) + "%";
                        }
                    }
                }
            }
        });

        renderIfExist('chartSebaranPusatKantor', {
            type: 'pie',
            data: {
                labels: @json($sebaran_pusat_kantor).map(d => d.NamaLokasi),
                datasets: [{
                    data: @json($sebaran_pusat_kantor).map(d => d.total),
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
                            return (v * 100 / sum).toFixed(1) + "%";
                        }
                    }
                }
            }
        });


        // --- Other Bar Charts ---
        renderIfExist('chartJenisTotal', {
            type: 'bar',
            data: {
                labels: @json($statistik_jenis_total).map(d => d.kelompok_jenis),
                datasets: [{
                    label: 'Total',
                    data: @json($statistik_jenis_total).map(d => d.total),
                    backgroundColor: [palette.emerald, palette.indigo, palette.amber, palette.red],
                    borderRadius: 12,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: (v) => v.toLocaleString('id-ID')
                    }
                }
            }
        });
        renderIfExist('chartUmur', {
            type: 'bar',
            data: {
                labels: @json($statistik_umur).map(d => d.kelompok_umur),
                datasets: [{
                    label: 'Usia',
                    data: @json($statistik_umur).map(d => d.total),
                    backgroundColor: palette.green,
                    borderRadius: 8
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
        renderIfExist('chartPendidikan', {
            type: 'bar',
            data: {
                labels: @json($statistik_pendidikan).map(d => d.label),
                datasets: [{
                    label: 'Pendidikan',
                    data: @json($statistik_pendidikan).map(d => d.total),
                    backgroundColor: palette.emerald,
                    borderRadius: 8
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

        // Golongan Detail
        const rankConf = (data, color, label) => ({
            type: 'bar',
            data: {
                labels: data.map(d => (d.label || d.pangkat)),
                datasets: [{
                    label: label,
                    data: data.map(d => d.total),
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
        if (@json($gol_pns).length) renderIfExist('chartPNS', rankConf(@json($gol_pns), palette.emerald, 'PNS'));
        if (@json($gol_pppk).length) renderIfExist('chartPPPK', rankConf(@json($gol_pppk), palette.teal, 'PPPK'));
        if (@json($gol_militer).length) renderIfExist('chartMiliter', rankConf(@json($gol_militer), palette.green, 'Militer'));
        if (@json($gol_polri).length) renderIfExist('chartPolri', rankConf(@json($gol_polri), '#84cc16', 'Polri'));
    });
</script>
@endsection
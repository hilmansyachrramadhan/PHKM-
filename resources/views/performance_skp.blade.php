@extends('layouts.main')

@section('konten')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>

<div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Performance Analytics</h2>
        <p class="text-slate-400 font-medium text-sm">Monitoring Sasaran Kinerja Pegawai (SKP)</p>
    </div>
</div>

{{-- Filter Form --}}
<div class="bg-white p-6 rounded-[35px] border border-slate-100 shadow-sm mb-10">
    <form action="{{ route('performance') }}" method="GET" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-5">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Cari &amp; Pilih Satuan Kerja</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="text" id="satkerSearch" placeholder="Cari Satuan Kerja..."
                    class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-white font-semibold text-sm text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                <select name="satker" id="selectSatker" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                    @if(!empty($allow_all_satker))
                    <option value="all" {{ (string) ($selected_satker ?? 'all') === 'all' ? 'selected' : '' }}>Semua Satuan Kerja</option>
                    @endif
                    @foreach($list_satker as $s)
                    <option value="{{ $s->IdSatker }}" {{ (string) $selected_satker === (string) $s->IdSatker ? 'selected' : '' }}>{{ $s->NamaSatker }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="md:col-span-3">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Pilihan Unit</label>
            <select name="pilihanUnitRingkas" id="pilihanUnitRingkas" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                @if(!empty($allow_all_satker))
                <option value="1" {{ request('pilihanUnitRingkas', 2) == 1 ? 'selected' : '' }}>Beserta satker di bawahnya</option>
                @endif
                <option value="2" {{ empty($allow_all_satker) || request('pilihanUnitRingkas', 2) == 2 ? 'selected' : '' }}>Hanya satker ini saja</option>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Periode Tahun</label>
            <select name="tahun" id="selectTahun" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                <option value="">Semua Tahun (2022-2025)</option>
                <option value="2022" {{ $selected_tahun == '2022' ? 'selected' : '' }}>2022</option>
                <option value="2023" {{ $selected_tahun == '2023' ? 'selected' : '' }}>2023</option>
                <option value="2024" {{ $selected_tahun == '2024' ? 'selected' : '' }}>2024</option>
                <option value="2025" {{ $selected_tahun == '2025' ? 'selected' : '' }}>2025</option>
            </select>
        </div>
        <div class="md:col-span-1 flex justify-center">
            @if($selected_satker || $selected_tahun)
            <a href="{{ route('performance') }}" class="h-[50px] w-full flex items-center justify-center bg-slate-100 text-slate-500 rounded-2xl hover:bg-slate-200 transition-all shadow-sm" title="Reset">✕</a>
            @endif
        </div>
    </form>
</div>

{{-- Statistik Utama --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 mb-8 lg:mb-10">
    <div class="bg-emerald-600 p-6 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[40px] text-white shadow-2xl shadow-emerald-100 relative overflow-hidden">
        <div class="relative z-10">
            <p class="text-emerald-100 text-[10px] font-bold uppercase mb-2 tracking-widest">Total Riwayat SKP</p>
            <p id="skp-total-riwayat" class="text-3xl sm:text-5xl font-black">{{ number_format($skp_stats['total_riwayat']) }}</p>
        </div>
        <div class="absolute -right-5 -bottom-5 text-7xl sm:text-9xl opacity-10 font-black italic text-white">SKP</div>
    </div>
    <div class="bg-white p-6 sm:p-8 lg:p-10 rounded-3xl lg:rounded-[40px] border border-slate-100 shadow-sm flex flex-col justify-center transition-all hover:shadow-md">
        <p class="text-slate-400 text-[10px] font-bold uppercase mb-2 tracking-widest">Pegawai Ternilai</p>
        <p id="skp-unique-pegawai" class="text-3xl sm:text-5xl font-black text-slate-800">{{ number_format($skp_stats['unique_pegawai']) }}</p>
    </div>
</div>

{{-- Charts Container --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 mb-8 lg:mb-10">
    {{-- Chart Rating Perilaku --}}
    <div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[32px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        {{-- Judul manual (h4) sudah dihapus agar tidak double --}}
        <div class="h-[320px] sm:h-[480px] pt-4"><canvas id="chartSkpHasil"></canvas></div>
    </div>

    {{-- Chart Predikat --}}
    <div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[32px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        {{-- Judul manual (h4) sudah dihapus agar tidak double --}}
        <div class="h-[320px] sm:h-[480px] pt-4"><canvas id="chartSkpPerilaku"></canvas></div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-1 gap-6 lg:gap-8 mb-8 lg:mb-10">
    {{-- Chart Predikat --}}
    <div class="bg-white p-5 sm:p-8 rounded-3xl lg:rounded-[32px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        {{-- Judul manual (h4) sudah dihapus agar tidak double --}}
        <div class="h-[320px] sm:h-[480px] pt-4"><canvas id="chartSkpPredikat"></canvas></div>
    </div>
</div>

<script>
    const palettePredikat = {
        emerald: '#10b981',
        indigo: '#4f46e5',
        amber: '#f59e0b',
        red: '#ef4444'
    };
    const paletteRating = {
        violet: '#8b5cf6',
        deepIndigo: '#6366f1',
        slate: '#94a3b8'
    };

    Chart.register(ChartDataLabels);
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.font.weight = 'bold';
    Chart.defaults.color = '#64748b';

    const skpCharts = {};

    function upsertSkpChart(id, config) {
        const el = document.getElementById(id);
        if (!el) return;
        if (skpCharts[id]) {
            skpCharts[id].destroy();
        }
        skpCharts[id] = new Chart(el, config);
    }

    const commonPlugins = (titleText) => ({
        title: {
            display: true,
            text: titleText,
            font: { size: 22, weight: '900' },
            padding: { bottom: 35 },
            color: '#0f172a'
        },
        datalabels: {
            anchor: 'end',
            align: 'top',
            font: { size: 12, weight: '900' },
            color: '#1e293b'
        },
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 30,
                font: { size: 16, weight: '800' },
                color: '#334155'
            }
        }
    });

    const commonScales = {
        y: {
            beginAtZero: true,
            grace: '20%',
            grid: { borderDash: [5, 5] },
            ticks: { font: { size: 14, weight: 'bold' }, color: '#475569' }
        },
        x: {
            grid: { display: false },
            ticks: { font: { size: 16, weight: '900' }, color: '#1e293b' }
        }
    };

    function renderSkpView(metrics, tahun) {
        const tahunLabels = tahun ? [String(tahun)] : ['2022', '2023', '2024', '2025'];
        const skpPredikat = metrics.skp_predikat || [];
        const hasilRaw = metrics.skp_hasil || [];
        const skpPerilaku = metrics.skp_perilaku || [];

        if (metrics.skp_stats) {
            $('#skp-total-riwayat').text(Number(metrics.skp_stats.total_riwayat || 0).toLocaleString('en-US'));
            $('#skp-unique-pegawai').text(Number(metrics.skp_stats.unique_pegawai || 0).toLocaleString('en-US'));
        }

        upsertSkpChart('chartSkpPredikat', {
            type: 'bar',
            data: {
                labels: tahunLabels,
                datasets: [{
                        label: 'Sangat Baik',
                        data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && x.PredikatKinerjaPegawai == 'Sangat Baik') || { total: 0 }).total),
                        backgroundColor: palettePredikat.emerald,
                        borderRadius: 8
                    },
                    {
                        label: 'Baik',
                        data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && x.PredikatKinerjaPegawai == 'Baik') || { total: 0 }).total),
                        backgroundColor: palettePredikat.indigo,
                        borderRadius: 8
                    },
                    {
                        label: 'Butuh Perbaikan',
                        data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && x.PredikatKinerjaPegawai == 'Butuh Perbaikan') || { total: 0 }).total),
                        backgroundColor: palettePredikat.amber,
                        borderRadius: 8
                    },
                    {
                        label: 'Kurang',
                        data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && (x.PredikatKinerjaPegawai == 'Kurang' || x.PredikatKinerjaPegawai == 'Kurang (Misconduct)')) || { total: 0 }).total),
                        backgroundColor: palettePredikat.red,
                        borderRadius: 8
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                plugins: commonPlugins('PREDIKAT KINERJA PEGAWAI'),
                scales: commonScales
            }
        });

        upsertSkpChart('chartSkpHasil', {
            type: 'bar',
            data: {
                labels: tahunLabels,
                datasets: [{
                        label: 'Diatas Ekspektasi',
                        data: tahunLabels.map(t => (hasilRaw.find(x => x.TahunSKP == t && x.RatingHasilKerja == 'Diatas Ekspektasi') || { total: 0 }).total),
                        backgroundColor: paletteRating.violet,
                        borderRadius: 8
                    },
                    {
                        label: 'Sesuai Ekspektasi',
                        data: tahunLabels.map(t => (hasilRaw.find(x => x.TahunSKP == t && x.RatingHasilKerja == 'Sesuai Ekspektasi') || { total: 0 }).total),
                        backgroundColor: paletteRating.deepIndigo,
                        borderRadius: 8
                    },
                    {
                        label: 'Dibawah Ekspektasi',
                        data: tahunLabels.map(t => (hasilRaw.find(x => x.TahunSKP == t && x.RatingHasilKerja == 'Dibawah Ekspektasi') || { total: 0 }).total),
                        backgroundColor: paletteRating.slate,
                        borderRadius: 8
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                plugins: commonPlugins('RATING HASIL KERJA'),
                scales: commonScales
            }
        });

        upsertSkpChart('chartSkpPerilaku', {
            type: 'bar',
            data: {
                labels: tahunLabels,
                datasets: [{
                        label: 'Diatas Ekspektasi',
                        data: tahunLabels.map(t => (skpPerilaku.find(x => x.TahunSKP == t && x.RatingPerilakuKerja == 'Diatas Ekspektasi') || { total: 0 }).total),
                        backgroundColor: paletteRating.violet,
                        borderRadius: 8
                    },
                    {
                        label: 'Sesuai Ekspektasi',
                        data: tahunLabels.map(t => (skpPerilaku.find(x => x.TahunSKP == t && x.RatingPerilakuKerja == 'Sesuai Ekspektasi') || { total: 0 }).total),
                        backgroundColor: paletteRating.deepIndigo,
                        borderRadius: 8
                    },
                    {
                        label: 'Dibawah Ekspektasi',
                        data: tahunLabels.map(t => (skpPerilaku.find(x => x.TahunSKP == t && x.RatingPerilakuKerja == 'Dibawah Ekspektasi') || { total: 0 }).total),
                        backgroundColor: paletteRating.slate,
                        borderRadius: 8
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                plugins: commonPlugins('RATING PERILAKU KERJA'),
                scales: commonScales
            }
        });
    }

    renderSkpView({
        skp_stats: @json($skp_stats),
        skp_predikat: @json($skp_predikat),
        skp_hasil: @json($skp_hasil),
        skp_perilaku: @json($skp_perilaku),
    }, @json($selected_tahun));

    $(document).ready(function() {
        const $satkerSelect = $('#selectSatker');
        const $unitSelect = $('#pilihanUnitRingkas');
        const $tahunSelect = $('#selectTahun');

        window.initApiSatkerFilters({
            satkerSelectId: 'selectSatker',
            satkerSearchId: 'satkerSearch',
            unitSelectId: 'pilihanUnitRingkas',
            tahunSelectId: 'selectTahun',
            filtersUrl: '{{ route("api.v1.filters") }}',
        });

        function loadPerformanceViaApi(syncUrl = false) {
            const params = new URLSearchParams();
            if ($satkerSelect.val()) params.set('satker', $satkerSelect.val());
            if ($unitSelect.val()) params.set('pilihanUnitRingkas', $unitSelect.val());
            if ($tahunSelect.val()) params.set('tahun', $tahunSelect.val());
            const query = params.toString() ? '?' + params.toString() : '';

            if (syncUrl) {
                window.history.replaceState({}, '', '{{ route("performance") }}' + query);
            }

            fetch('{{ route("api.v1.performance") }}' + query, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success' && res.data) {
                        renderSkpView(res.data, $tahunSelect.val());
                    }
                })
                .catch(() => {});
        }

        // Initial hydration via RESTful API
        loadPerformanceViaApi(false);

        $('#filterForm').on('submit', function(e) {
            e.preventDefault();
            loadPerformanceViaApi(true);
        });

        $satkerSelect.on('change', function() {
            if ($(this).val() !== undefined) loadPerformanceViaApi(true);
        });
        $unitSelect.on('change', function() {
            loadPerformanceViaApi(true);
        });
        $tahunSelect.on('change', function() {
            loadPerformanceViaApi(true);
        });
    });
</script>
@endsection
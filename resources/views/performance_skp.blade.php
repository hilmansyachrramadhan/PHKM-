@extends('layouts.main')

@section('konten')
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

<div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Performance Analytics</h2>
        <p class="text-slate-400 font-medium text-sm">Monitoring Sasaran Kinerja Pegawai (SKP)</p>
    </div>
</div>

{{-- Filter Form --}}
<div class="bg-white p-6 rounded-[35px] border border-slate-100 shadow-sm mb-10">
    <form action="{{ route('performance') }}" method="GET" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-3">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Pilih Satuan Kerja</label>
            <select name="satker" id="selectSatker" class="w-full">
                <option value="">-- Semua Satuan Kerja --</option>
                @foreach($list_satker as $s)
                <option value="{{ $s->IdSatker }}" {{ $selected_satker == $s->IdSatker ? 'selected' : '' }}>{{ $s->NamaSatker }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Pilihan Unit</label>
            <select name="pilihanUnitRingkas" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none" onchange="this.form.submit()">
                <option value="1" {{ request('pilihanUnitRingkas', 2) == 1 ? 'selected' : '' }}>Beserta satker di bawahnya</option>
                <option value="2" {{ request('pilihanUnitRingkas', 2) == 2 ? 'selected' : '' }}>Hanya satker ini saja</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Periode Tahun</label>
            <select name="tahun" onchange="this.form.submit()" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                <option value="">Semua Tahun (2022-2025)</option>
                <option value="2022" {{ $selected_tahun == '2022' ? 'selected' : '' }}>2022</option>
                <option value="2023" {{ $selected_tahun == '2023' ? 'selected' : '' }}>2023</option>
                <option value="2024" {{ $selected_tahun == '2024' ? 'selected' : '' }}>2024</option>
                <option value="2025" {{ $selected_tahun == '2025' ? 'selected' : '' }}>2025</option>
            </select>
        </div>
        <div class="md:col-span-4 flex items-center gap-2">
            @if($selected_satker || $selected_tahun)
            <a href="{{ route('performance') }}" class="h-[50px] px-4 flex items-center justify-center bg-slate-100 text-slate-500 rounded-2xl hover:bg-slate-200 transition-all shadow-sm font-bold text-sm" title="Reset Filter">✕</a>
            @endif
            <a href="{{ route('performance.export', request()->query()) }}" class="h-[50px] px-5 flex-1 flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-black text-xs uppercase tracking-wider transition-all shadow-lg shadow-emerald-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Export to Excel
            </a>
        </div>
    </form>
</div>

{{-- Statistik Utama --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
    <div class="bg-emerald-600 p-10 rounded-[40px] text-white shadow-2xl shadow-emerald-100 relative overflow-hidden">
        <div class="relative z-10">
            <p class="text-emerald-100 text-[10px] font-bold uppercase mb-2 tracking-widest">Total Riwayat SKP</p>
            <p class="text-5xl font-black">{{ number_format($skp_stats['total_riwayat']) }}</p>
        </div>
        <div class="absolute -right-5 -bottom-5 text-9xl opacity-10 font-black italic text-white">SKP</div>
    </div>
    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm flex flex-col justify-center transition-all hover:shadow-md">
        <p class="text-slate-400 text-[10px] font-bold uppercase mb-2 tracking-widest">Pegawai Ternilai</p>
        <p class="text-5xl font-black text-slate-800">{{ number_format($skp_stats['unique_pegawai']) }}</p>
    </div>
</div>

{{-- Charts Container --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
    {{-- Chart Rating Perilaku --}}
    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        {{-- Judul manual (h4) sudah dihapus agar tidak double --}}
        <div class="h-[480px] pt-4"><canvas id="chartSkpHasil"></canvas></div>
    </div>

    {{-- Chart Predikat --}}
    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        {{-- Judul manual (h4) sudah dihapus agar tidak double --}}
        <div class="h-[480px] pt-4"><canvas id="chartSkpPerilaku"></canvas></div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-1 gap-8 mb-10">
    {{-- Chart Predikat --}}
    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        {{-- Judul manual (h4) sudah dihapus agar tidak double --}}
        <div class="h-[480px] pt-4"><canvas id="chartSkpPredikat"></canvas></div>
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

    $(document).ready(function() {
        $('#selectSatker').select2({
            placeholder: "-- Semua Satuan Kerja --",
            allowClear: true,
            width: '100%'
        });
        $('#selectSatker').on('change', function() {
            if ($(this).val() !== undefined) $('#filterForm').submit();
        });
    });

    const selectedTahun = @json($selected_tahun);
    const tahunLabels = selectedTahun ? [selectedTahun] : ['2022', '2023', '2024', '2025'];
    const skpPredikat = @json($skp_predikat);
    const hasilRaw = @json($skp_hasil);
    const skpPerilaku = @json($skp_perilaku);

    // Common configurations for title and legend to ensure consistency
    const commonPlugins = (titleText) => ({
        title: {
            display: true,
            text: titleText,
            font: {
                size: 22,
                weight: '900'
            },
            padding: {
                bottom: 35
            },
            color: '#0f172a'
        },
        datalabels: {
            anchor: 'end',
            align: 'top',
            font: {
                size: 12,
                weight: '900'
            },
            color: '#1e293b'
        },
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 30,
                font: {
                    size: 16,
                    weight: '800'
                },
                color: '#334155'
            }
        }
    });

    const commonScales = {
        y: {
            beginAtZero: true,
            grace: '20%',
            grid: {
                borderDash: [5, 5]
            },
            ticks: {
                font: {
                    size: 14,
                    weight: 'bold'
                },
                color: '#475569'
            }
        },
        x: {
            grid: {
                display: false
            },
            ticks: {
                font: {
                    size: 16,
                    weight: '900'
                },
                color: '#1e293b'
            }
        }
    };

    // 1. Chart Predikat Kinerja
    new Chart(document.getElementById('chartSkpPredikat'), {
        type: 'bar',
        data: {
            labels: tahunLabels,
            datasets: [{
                    label: 'Sangat Baik',
                    data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && x.PredikatKinerjaPegawai == 'Sangat Baik') || {
                        total: 0
                    }).total),
                    backgroundColor: palettePredikat.emerald,
                    borderRadius: 8
                },
                {
                    label: 'Baik',
                    data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && x.PredikatKinerjaPegawai == 'Baik') || {
                        total: 0
                    }).total),
                    backgroundColor: palettePredikat.indigo,
                    borderRadius: 8
                },
                {
                    label: 'Butuh Perbaikan',
                    data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && x.PredikatKinerjaPegawai == 'Butuh Perbaikan') || {
                        total: 0
                    }).total),
                    backgroundColor: palettePredikat.amber,
                    borderRadius: 8
                },
                {
                    label: 'Kurang',
                    data: tahunLabels.map(t => (skpPredikat.find(x => x.TahunSKP == t && (x.PredikatKinerjaPegawai == 'Kurang' || x.PredikatKinerjaPegawai == 'Kurang (Misconduct)')) || {
                        total: 0
                    }).total),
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

    // 2. Chart Rating Perilaku Kerja
    new Chart(document.getElementById('chartSkpHasil'), {
        type: 'bar',
        data: {
            labels: tahunLabels,
            datasets: [{
                    label: 'Diatas Ekspektasi',
                    data: tahunLabels.map(t => (hasilRaw.find(x => x.TahunSKP == t && x.RatingHasilKerja == 'Diatas Ekspektasi') || {
                        total: 0
                    }).total),
                    backgroundColor: paletteRating.violet,
                    borderRadius: 8
                },
                {
                    label: 'Sesuai Ekspektasi',
                    data: tahunLabels.map(t => (hasilRaw.find(x => x.TahunSKP == t && x.RatingHasilKerja == 'Sesuai Ekspektasi') || {
                        total: 0
                    }).total),
                    backgroundColor: paletteRating.deepIndigo,
                    borderRadius: 8
                },
                {
                    label: 'Dibawah Ekspektasi',
                    data: tahunLabels.map(t => (hasilRaw.find(x => x.TahunSKP == t && x.RatingHasilKerja == 'Dibawah Ekspektasi') || {
                        total: 0
                    }).total),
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

    // 2. Chart Rating Perilaku Kerja
    new Chart(document.getElementById('chartSkpPerilaku'), {
        type: 'bar',
        data: {
            labels: tahunLabels,
            datasets: [{
                    label: 'Diatas Ekspektasi',
                    data: tahunLabels.map(t => (skpPerilaku.find(x => x.TahunSKP == t && x.RatingPerilakuKerja == 'Diatas Ekspektasi') || {
                        total: 0
                    }).total),
                    backgroundColor: paletteRating.violet,
                    borderRadius: 8
                },
                {
                    label: 'Sesuai Ekspektasi',
                    data: tahunLabels.map(t => (skpPerilaku.find(x => x.TahunSKP == t && x.RatingPerilakuKerja == 'Sesuai Ekspektasi') || {
                        total: 0
                    }).total),
                    backgroundColor: paletteRating.deepIndigo,
                    borderRadius: 8
                },
                {
                    label: 'Dibawah Ekspektasi',
                    data: tahunLabels.map(t => (skpPerilaku.find(x => x.TahunSKP == t && x.RatingPerilakuKerja == 'Dibawah Ekspektasi') || {
                        total: 0
                    }).total),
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
</script>
@endsection
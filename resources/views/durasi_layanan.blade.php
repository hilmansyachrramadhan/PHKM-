@extends('layouts.main')

@section('konten')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

<div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Durasi Administrasi Pelayanan Kepegawaian</h2>
        <p class="text-slate-400 font-medium text-sm">Insight waktu proses administrasi jabatan dari Tanggal SK hingga Pelantikan, SPMT, SPMJ, dan TMT (Gold Layer)</p>
    </div>
    <div class="bg-emerald-50 border border-emerald-200 px-5 py-3 rounded-2xl text-right">
        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Total Riwayat Dianalisis</p>
        <p class="text-2xl font-black text-emerald-700">{{ number_format($summary->total_layanan ?? 0) }}</p>
    </div>
</div>

{{-- Filter Form --}}
<div class="bg-white p-6 rounded-[35px] border border-slate-100 shadow-sm mb-10">
    <form action="{{ route('durasi.layanan') }}" method="GET" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-4">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Pilih Satuan Kerja</label>
            <select name="satker" id="selectSatker" class="w-full">
                <option value="">Semua Satuan Kerja (Nasional)</option>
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
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Tahun Awal</label>
            <select name="tahun_awal" onchange="this.form.submit()" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                <option value="">Dari Tahun</option>
                @foreach($available_years as $yr)
                <option value="{{ $yr }}" {{ (string) $selected_tahun_awal === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Tahun Akhir</label>
            <select name="tahun_akhir" onchange="this.form.submit()" class="w-full h-[50px] px-4 rounded-2xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none">
                <option value="">Sampai Tahun</option>
                @foreach($available_years as $yr)
                <option value="{{ $yr }}" {{ (string) $selected_tahun_akhir === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-1 flex justify-center">
            @if($selected_satker || $selected_tahun_awal || $selected_tahun_akhir)
            <a href="{{ route('durasi.layanan') }}" class="h-[50px] w-full flex items-center justify-center bg-slate-100 text-slate-500 rounded-2xl hover:bg-slate-200 transition-all shadow-sm" title="Reset">✕</a>
            @endif
        </div>
    </form>
</div>

{{-- 4 KPI Cards --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    <div class="bg-emerald-600 p-8 rounded-[35px] text-white shadow-xl shadow-emerald-100">
        <p class="text-emerald-100 text-[10px] font-bold uppercase mb-2 tracking-widest">Rata-rata SK → SPMT</p>
        <p class="text-4xl font-black">{{ $summary->avg_sk_spmt ?? '-' }} <span class="text-base font-bold opacity-80">hari</span></p>
        <p class="text-xs text-emerald-100/80 mt-2">Surat Perintah Melaksanakan Tugas</p>
    </div>
    <div class="bg-white p-8 rounded-[35px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-[10px] font-bold uppercase mb-2 tracking-widest">Rata-rata SK → Pelantikan</p>
        <p class="text-4xl font-black text-slate-800">{{ $summary->avg_sk_pelantikan ?? '-' }} <span class="text-base font-bold text-slate-400">hari</span></p>
        <p class="text-xs text-slate-400 mt-2">Tanggal SK hingga Tanggal Pelantikan</p>
    </div>
    <div class="bg-white p-8 rounded-[35px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-[10px] font-bold uppercase mb-2 tracking-widest">Rata-rata SK → SPMJ</p>
        <p class="text-4xl font-black text-slate-800">{{ $summary->avg_sk_spmj ?? '-' }} <span class="text-base font-bold text-slate-400">hari</span></p>
        <p class="text-xs text-slate-400 mt-2">Surat Pernyataan Menduduki Jabatan</p>
    </div>
    <div class="bg-white p-8 rounded-[35px] border border-slate-100 shadow-sm">
        <p class="text-slate-400 text-[10px] font-bold uppercase mb-2 tracking-widest">Rata-rata SK → TMT Jabatan</p>
        <p class="text-4xl font-black text-slate-800">{{ $summary->avg_sk_tmt ?? '-' }} <span class="text-base font-bold text-slate-400">hari</span></p>
        <p class="text-xs text-slate-400 mt-2">Terhitung Mulai Tanggal Jabatan</p>
    </div>
</div>

{{-- Charts --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
    <div class="lg:col-span-2 bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm">
        <h3 class="text-sm font-black uppercase tracking-wider text-slate-700 mb-4">Tren Rata-rata Durasi per Tahun SK (Hari)</h3>
        <div class="h-[380px]"><canvas id="chartYearlyDuration"></canvas></div>
    </div>
    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm">
        <h3 class="text-sm font-black uppercase tracking-wider text-slate-700 mb-4">Distribusi SLA (SK → SPMT)</h3>
        <div class="h-[380px]"><canvas id="chartSlaBuckets"></canvas></div>
    </div>
</div>

{{-- Top 10 Satker Tables --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm">
        <h3 class="text-sm font-black uppercase tracking-wider text-rose-600 mb-4">Top 10 Satker Durasi SK → SPMT Terlama (Min. 30 Sampel)</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-[10px] uppercase tracking-wider text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-3 pr-4">Satuan Kerja</th>
                        <th class="py-3 px-2 text-right">Sampel</th>
                        <th class="py-3 pl-2 text-right">Rata-rata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($slowest_satkers as $row)
                    <tr>
                        <td class="py-3 pr-4 font-semibold text-slate-700">{{ $row->nama_satker }}</td>
                        <td class="py-3 px-2 text-right text-slate-500">{{ number_format($row->total_spmt) }}</td>
                        <td class="py-3 pl-2 text-right font-black text-rose-600">{{ $row->avg_sk_spmt }} hr</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-400">Tidak ada satker memenuhi batas minimal sampel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm">
        <h3 class="text-sm font-black uppercase tracking-wider text-emerald-600 mb-4">Top 10 Satker Durasi SK → SPMT Tercepat (Min. 30 Sampel)</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-[10px] uppercase tracking-wider text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-3 pr-4">Satuan Kerja</th>
                        <th class="py-3 px-2 text-right">Sampel</th>
                        <th class="py-3 pl-2 text-right">Rata-rata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($fastest_satkers as $row)
                    <tr>
                        <td class="py-3 pr-4 font-semibold text-slate-700">{{ $row->nama_satker }}</td>
                        <td class="py-3 px-2 text-right text-slate-500">{{ number_format($row->total_spmt) }}</td>
                        <td class="py-3 pl-2 text-right font-black text-emerald-600">{{ $row->avg_sk_spmt }} hr</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-400">Tidak ada satker memenuhi batas minimal sampel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#selectSatker').select2({ placeholder: 'Pilih Satuan Kerja' }).on('change', function() {
            $('#filterForm').submit();
        });
    });

    const yearlyData = @json($yearly_trend);
    const years = yearlyData.map(r => r.tahun_sk);

    new Chart(document.getElementById('chartYearlyDuration'), {
        type: 'line',
        data: {
            labels: years,
            datasets: [
                {
                    label: 'SK → SPMT (hari)',
                    data: yearlyData.map(r => r.avg_sk_spmt),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.3,
                    borderWidth: 3
                },
                {
                    label: 'SK → Pelantikan (hari)',
                    data: yearlyData.map(r => r.avg_sk_pelantikan),
                    borderColor: '#4f46e5',
                    tension: 0.3,
                    borderWidth: 2
                },
                {
                    label: 'SK → SPMJ (hari)',
                    data: yearlyData.map(r => r.avg_sk_spmj),
                    borderColor: '#f59e0b',
                    tension: 0.3,
                    borderWidth: 2
                },
                {
                    label: 'SK → TMT (hari)',
                    data: yearlyData.map(r => r.avg_sk_tmt),
                    borderColor: '#64748b',
                    tension: 0.3,
                    borderWidth: 2,
                    borderDash: [5, 5]
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true } }
        }
    });

    const summary = @json($summary);
    new Chart(document.getElementById('chartSlaBuckets'), {
        type: 'doughnut',
        data: {
            labels: ['≤ 14 hari', '15–30 hari', '31–60 hari', '> 60 hari'],
            datasets: [{
                data: [
                    Number(summary?.sla_lte_14 || 0),
                    Number(summary?.sla_15_30 || 0),
                    Number(summary?.sla_31_60 || 0),
                    Number(summary?.sla_gt_60 || 0)
                ],
                backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
</script>
@endsection

@extends('layouts.main')

@section('konten')
{{-- Load Dependencies --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<div class="mb-5">
    {{-- Header UI Emerald --}}
    <div class="bg-emerald-700 p-4 rounded-t-xl flex items-center gap-3 text-white">
        <span class="text-xl">📋</span>
        <h2 class="text-sm font-bold uppercase tracking-wider">
            Daftar Pegawai Pensiun Tahun {{ $selected_tahun }}
        </h2>
    </div>

    {{-- SISTEM FILTER AUTO-SUBMIT --}}
    <div class="bg-slate-50 p-6 border-x border-slate-200 shadow-inner">
        <form action="{{ route('pensiun.index') }}" method="GET" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            {{-- Search Nama/NIP --}}
            <div class="md:col-span-4">
                <label class="text-[9px] font-bold text-slate-400 uppercase mb-2 block tracking-widest">Cari Nama / NIP</label>
                <input type="text" name="search" id="inputSearch" value="{{ $filter_search }}" placeholder="Ketik nama atau NIP..." 
                       class="w-full p-2.5 bg-white border border-slate-300 rounded text-xs font-bold outline-none focus:border-emerald-500 transition-all">
            </div>

            {{-- Filter Satker --}}
            <div class="md:col-span-5">
                <label class="text-[9px] font-bold text-slate-400 uppercase mb-2 block tracking-widest">Satuan Kerja</label>
                <select name="satker" id="selectSatker" class="w-full">
                    <option value="">-- Seluruh Satuan Kerja --</option>
                    @foreach($list_satker as $s)
                        <option value="{{ $s->IdSatker }}" {{ $selected_satker == $s->IdSatker ? 'selected' : '' }}>
                            {{ $s->NamaSatker }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Tahun --}}
            <div class="md:col-span-3">
                <label class="text-[9px] font-bold text-slate-400 uppercase mb-2 block tracking-widest">Tahun Pensiun</label>
                <select name="tahun_target" id="selectTahun" class="w-full p-2.5 bg-white border border-slate-300 rounded text-xs font-bold outline-none">
                    @for ($i = 0; $i <= 10; $i++)
                        @php $tahun = date('Y') + $i; @endphp
                        <option value="{{ $tahun }}" {{ $selected_tahun == $tahun ? 'selected' : '' }}>Tahun {{ $tahun }}</option>
                    @endfor
                </select>
            </div>
        </form>
    </div>

    {{-- DATA TABLE --}}
    <div class="bg-white border border-slate-200 overflow-hidden shadow-sm mb-10">
        <table class="w-full text-left text-[14px] border-collapse">
            <thead>
                <tr class="bg-emerald-600 text-white font-bold uppercase tracking-wider text-[11px]">
                    <th class="p-4 border border-emerald-500 w-12 text-center">No</th>
                    <th class="p-4 border border-emerald-500">NIP / NRP</th>
                    <th class="p-4 border border-emerald-500">Nama Lengkap</th>
                    <th class="p-4 border border-emerald-500 text-center">Jabatan</th>
                    <th class="p-4 border border-emerald-500 text-center">Tgl Lahir</th>
                    <th class="p-4 border border-emerald-500 text-center">TMT Pensiun</th>
                    <th class="p-4 border border-emerald-500 text-center w-20">Usia</th> {{-- Kolom Usia Balik Lagi --}}
                </tr>
            </thead>
            <tbody>
                @forelse($data_pensiun as $index => $p)
                <tr class="odd:bg-white even:bg-slate-50 hover:bg-emerald-50/50 transition-all border-b border-slate-200 text-slate-700 font-bold">
                    <td class="p-4 border-x border-slate-200 text-center text-slate-400 font-normal">{{ $data_pensiun->firstItem() + $index }}</td>
                    <td class="p-4 border-x border-slate-200">{{ $p->NIPBaru }}</td>
                    <td class="p-4 border-x border-slate-200 uppercase tracking-tighter text-[13px]">{{ $p->NamaLengkap }}</td>
                    <td class="p-4 border-x border-slate-200 text-sm italic font-medium">{{ $p->NamaJabatan }}</td>
                    <td class="p-4 border-x border-slate-200 text-center">{{ \Carbon\Carbon::parse($p->TanggalLahir)->format('d-m-Y') }}</td>
                    <td class="p-4 border-x border-slate-200 text-center font-black text-emerald-700">
                        {{ \Carbon\Carbon::parse($p->TanggalPensiun)->format('d-m-Y') }}
                    </td>
                    <td class="p-4 border-x border-slate-200 text-center font-bold">{{ $p->UsiaPensiunJabatan }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="p-20 text-center italic text-slate-400 font-bold">Data tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
        
        <div class="p-5 flex flex-col md:flex-row justify-between items-center bg-slate-50 border-t border-slate-200 rounded-b-xl">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest italic mb-4 md:mb-0">
                Showing {{ $data_pensiun->firstItem() ?? 0 }} to {{ $data_pensiun->lastItem() ?? 0 }} of {{ $data_pensiun->total() }} items.
            </p>
            <div class="custom-pagination">
                {{ $data_pensiun->links() }}
            </div>
        </div>
    </div>

    {{-- CHART SECTION (KELOMPOK JABATAN) --}}
    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm mb-20">
        <div class="text-center mb-8">
            <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-2">Statistik Purna Bakti</h3>
            <p class="text-sm font-black text-slate-700 italic">Sebaran Kelompok Jabatan Pensiun Tahun {{ $selected_tahun }}</p>
        </div>
        <div class="relative h-[600px]">
            <canvas id="pensiunChart"></canvas>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Inisialisasi Select2
        $('#selectSatker').select2({ width: '100%' });

        // Auto Submit saat dropdown diganti
        $('#selectSatker, #selectTahun').on('change', function() {
            $('#filterForm').submit();
        });

        // Search dengan Delay
        let timer;
        $('#inputSearch').on('keyup', function() {
            clearTimeout(timer);
            timer = setTimeout(function() { $('#filterForm').submit(); }, 800); 
        });

        // --- CHART JS (HORIZONTAL BAR) ---
        const ctx = document.getElementById('pensiunChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($stats_labels) !!},
                datasets: [{
                    label: 'Jumlah Pegawai',
                    data: {!! json_encode($stats_values) !!},
                    backgroundColor: '#6366f1',
                    borderRadius: 10,
                    barThickness: 25
                }]
            },
            options: {
                indexAxis: 'y', 
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { display: false }, ticks: { font: { weight: 'bold' } } },
                    y: { grid: { color: '#f1f5f9' }, ticks: { font: { weight: 'bold', size: 11 } } }
                }
            }
        });
    });
</script>

<style>
    .select2-container--default .select2-selection--single {
        border-radius: 12px !important; border: 1px solid #cbd5e1 !important; height: 42px !important; padding-top: 6px !important; font-weight: 700 !important; font-size: 12px !important;
    }
    .pagination { display: flex; list-style: none; gap: 4px; }
    .page-item .page-link { padding: 6px 14px; border: 1px solid #e2e8f0; font-size: 12px; font-weight: 800; color: #64748b; background: white; border-radius: 8px; }
    .page-item.active .page-link { background: #059669; color: white; border-color: #059669; }
</style>
@endsection
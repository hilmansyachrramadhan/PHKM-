@extends('layouts.main')

@section('konten')
{{-- Load Dependencies --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<div class="mb-5">
    {{-- TOMBOL KEMBALI KE DASHBOARD TOP --}}
    <div onclick="window.location='{{ route('pensiun.top') }}'"
        class="mb-8 bg-slate-900 p-5 rounded-[25px] flex items-center justify-between cursor-pointer hover:bg-slate-800 transition-all border border-slate-700 shadow-2xl group">
        <div class="flex items-center gap-5">
            <div class="bg-emerald-500 p-3 rounded-2xl text-white group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </div>
            <div>
                <h4 class="text-white font-black text-sm uppercase tracking-tighter">Kembali ke Top Sebaran</h4>
                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-widest mt-1">Lihat ringkasan statistik nasional</p>
            </div>
        </div>
        <div class="pr-4 hidden md:block">
            <span class="text-slate-600 font-black text-xs group-hover:text-emerald-400 transition-colors tracking-widest uppercase">Esc To Dashboard</span>
        </div>
    </div>

    {{-- Header UI Emerald (Versi UI yang lo suka) --}}
    <div class="bg-emerald-700 p-5 rounded-t-[30px] flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-white shadow-lg">
        <div class="flex items-center gap-3">
            <div class="bg-white/20 p-2 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 002-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
            </div>
            <h2 class="text-sm font-black uppercase tracking-widest">
                Rincian Individu Pensiun Tahun {{ $selected_tahun }}
            </h2>
        </div>
        <a href="{{ route('pensiun.export', request()->query()) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl font-black text-xs uppercase tracking-wider transition-all border border-white/20 shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Export to Excel
        </a>
    </div>

    {{-- SISTEM FILTER --}}
    <div class="bg-white p-8 border-x border-slate-100 shadow-sm">
        <form action="{{ route('pensiun.index') }}" method="GET" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-6 items-end">
            <div class="md:col-span-3">
                <label class="text-[10px] font-black text-slate-400 uppercase mb-2 block tracking-[0.2em]">Cari Pegawai</label>
                <input type="text" name="search" id="inputSearch" value="{{ $filter_search }}" placeholder="NIP atau Nama Lengkap..."
                    class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold outline-none focus:border-emerald-500 focus:bg-white transition-all shadow-inner">
            </div>

            <div class="md:col-span-4">
                <label class="text-[10px] font-black text-slate-400 uppercase mb-2 block tracking-[0.2em]">Satuan Kerja</label>
                <select name="satker" id="selectSatker" class="w-full">
                    <option value="">-- Semua Satuan Kerja --</option>
                    @foreach($list_satker as $s)
                    <option value="{{ $s->IdSatker }}" {{ $selected_satker == $s->IdSatker ? 'selected' : '' }}>
                        {{ $s->NamaSatker }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="text-[10px] font-black text-slate-400 uppercase mb-2 block tracking-[0.2em]">Pilihan Unit</label>
                <select name="pilihanUnitRingkas" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold outline-none focus:border-emerald-500" onchange="this.form.submit()">
                    <option value="1" {{ request('pilihanUnitRingkas', 2) == 1 ? 'selected' : '' }}>Beserta satker di bawahnya</option>
                    <option value="2" {{ request('pilihanUnitRingkas', 2) == 2 ? 'selected' : '' }}>Hanya satker ini saja</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="text-[10px] font-black text-slate-400 uppercase mb-2 block tracking-[0.2em]">Tahun Target</label>
                <select name="tahun_target" id="selectTahun" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold outline-none focus:border-emerald-500">
                    @for ($i = 0; $i <= 10; $i++)
                        @php $tahun=date('Y') + $i; @endphp
                        <option value="{{ $tahun }}" {{ $selected_tahun == $tahun ? 'selected' : '' }}>Tahun {{ $tahun }}</option>
                        @endfor
                </select>
            </div>
        </form>
    </div>

    {{-- DATA TABLE --}}
    <div class="bg-white border-x border-b border-slate-100 overflow-hidden shadow-2xl rounded-b-[35px] mb-12">
        <table class="w-full text-left text-[14px] border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-400 font-black uppercase tracking-widest text-[10px] border-y border-slate-100">
                    <th class="p-5 w-12 text-center">No</th>
                    <th class="p-5">Identitas Pegawai</th>
                    <th class="p-5">Jabatan & Satker</th>
                    <th class="p-5 text-center">Tgl Lahir</th>
                    <th class="p-5 text-center">TMT Pensiun</th>
                    <th class="p-5 text-center w-24">Usia Pens</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($data_pensiun as $index => $p)
                <tr class="hover:bg-emerald-50/30 transition-all text-slate-700 font-bold">
                    <td class="p-5 text-center text-slate-300 font-medium">{{ $data_pensiun->firstItem() + $index }}</td>
                    <td class="p-5">
                        <div class="flex flex-col">
                            <span class="text-slate-800 text-[13px] uppercase tracking-tight">{{ $p->NamaLengkap }}</span>
                            <span class="text-slate-400 text-[11px] font-medium">{{ $p->NIPBaru }}</span>
                        </div>
                    </td>
                    <td class="p-5">
                        <div class="flex flex-col">
                            <span class="text-slate-600 text-xs italic font-semibold">{{ $p->NamaJabatan }}</span>
                            <span class="text-emerald-600 text-[10px] uppercase font-black mt-1">{{ $p->NamaSatker }}</span>
                        </div>
                    </td>
                    <td class="p-5 text-center font-medium text-slate-500">{{ \Carbon\Carbon::parse($p->TanggalLahir)->format('d-m-Y') }}</td>
                    <td class="p-5 text-center">
                        <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-xs font-black">
                            {{ \Carbon\Carbon::parse($p->TanggalPensiun)->format('d-m-Y') }}
                        </span>
                    </td>
                    <td class="p-5 text-center">
                        <span class="text-slate-800 font-black text-lg">{{ $p->UsiaPensiunJabatan }}</span>
                        <span class="text-[9px] text-slate-400 uppercase block">Tahun</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-20 text-center italic text-slate-300 font-bold text-lg">Tidak ada rincian data pegawai.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="p-8 flex flex-col md:flex-row justify-between items-center bg-slate-50/50">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">
                Record {{ $data_pensiun->firstItem() ?? 0 }} - {{ $data_pensiun->lastItem() ?? 0 }} of {{ $data_pensiun->total() }}
            </p>
            <div class="custom-pagination">
                {{ $data_pensiun->links() }}
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#selectSatker').select2({
            placeholder: "-- Semua Satuan Kerja --",
            allowClear: true,
            width: '100%'
        });

        $('#selectSatker, #selectTahun').on('change', function() {
            $('#filterForm').submit();
        });

        let timer;
        $('#inputSearch').on('keyup', function() {
            clearTimeout(timer);
            timer = setTimeout(function() {
                $('#filterForm').submit();
            }, 800);
        });
    });
</script>

<style>
    .select2-container--default .select2-selection--single {
        border-radius: 15px !important;
        border: 1px solid #e2e8f0 !important;
        height: 50px !important;
        padding-top: 10px !important;
        background: #f8fafc !important;
        font-weight: 800 !important;
        font-size: 12px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        top: 10px !important;
    }

    .pagination {
        display: flex;
        list-style: none;
        gap: 6px;
    }

    .page-item .page-link {
        padding: 8px 16px;
        border: none;
        font-size: 12px;
        font-weight: 900;
        color: #64748b;
        background: #f1f5f9;
        border-radius: 12px;
        transition: all 0.3s;
    }

    .page-item.active .page-link {
        background: #10b981;
        color: white;
        box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3);
    }
</style>
@endsection
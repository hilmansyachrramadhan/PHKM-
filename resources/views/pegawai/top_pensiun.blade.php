@extends('layouts.main')

@section('konten')
<div class="mb-10">
    <h2 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Top 5 Sebaran Pensiun</h2>
    <p class="text-slate-400 font-medium">Analisis Satuan Kerja & Provinsi dengan jumlah pensiun terbanyak.</p>
</div>

<div onclick="window.location='{{ route('pensiun.index') }}'" 
     class="mb-10 bg-indigo-600 p-6 rounded-[35px] shadow-xl shadow-indigo-100 flex items-center justify-between cursor-pointer group hover:bg-indigo-700 transition-all">
    <div class="flex items-center gap-5">
        <div class="bg-white/20 p-4 rounded-2xl backdrop-blur-md">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
        <div>
            <h4 class="text-white font-bold text-xl">Butuh data detail pegawai?</h4>
            <p class="text-indigo-100 opacity-80 text-sm">Klik di sini untuk melihat tabel rincian individu pegawai yang akan pensiun.</p>
        </div>
    </div>
    <div class="bg-white/10 p-3 rounded-full group-hover:translate-x-2 transition-all">
        <span class="text-white text-2xl font-black">→</span>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    @php
        $sections = [
            ['title' => "Tahun Ini ($tahun_ini)", 'data' => $top_ini, 'color' => 'emerald'],
            ['title' => "3 Tahun Lagi ($tahun_3)", 'data' => $top_3, 'color' => 'amber'],
            ['title' => "5 Tahun Lagi ($tahun_5)", 'data' => $top_5, 'color' => 'rose']
        ];
    @endphp

    @foreach($sections as $s)
    <div class="bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm">
        <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-8 text-center">{{ $s['title'] }}</h3>
        
        <div class="space-y-4">
            @forelse($s['data'] as $index => $item)
            <div class="p-5 rounded-3xl bg-slate-50 border border-transparent hover:border-{{ $s['color'] }}-200 hover:bg-white transition-all group">
                <div class="flex items-center gap-4">
                    <div class="text-2xl font-black text-slate-200 group-hover:text-{{ $s['color'] }}-500 transition-colors">
                        {{ $index + 1 }}
                    </div>
                    <div class="flex-1">
                        <p class="text-[11px] font-black text-slate-800 uppercase leading-tight">{{ $item->NamaSatker }}</p>
                        <p class="text-[10px] font-bold text-{{ $s['color'] }}-600 uppercase mt-1 italic">{{ $item->NamaProvinsi }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-black text-slate-800 leading-none">{{ $item->total }}</p>
                        <p class="text-[9px] font-bold text-slate-400 uppercase mt-1">Pegawai</p>
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center py-20 text-slate-300 font-bold italic">Tidak ada data pensiun</div>
            @endforelse
        </div>
    </div>
    @endforeach
</div>
@endsection 
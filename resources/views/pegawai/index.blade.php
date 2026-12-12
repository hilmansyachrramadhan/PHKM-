@extends('layouts.main')

@section('konten')
<div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100">
    
    {{-- Notifikasi Sukses --}}
    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-r-lg flex items-center shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <div class="flex justify-between mb-8 items-center">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800">Daftar Pegawai</h2>
            <p class="text-sm text-slate-400">Total data tersimpan: <span class="font-bold text-slate-700">{{ count($pegawai) }}</span></p>
        </div>
        
        <a href="/pegawai/tambah" class="inline-flex items-center bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-lg shadow-indigo-100 group">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2 group-hover:rotate-90 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Pegawai
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-100">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50/50 text-slate-500 text-[11px] uppercase tracking-widest font-bold">
                    <th class="p-4 border-b border-slate-100">Pegawai</th>
                    <th class="p-4 border-b border-slate-100">Jabatan</th>
                    <th class="p-4 border-b border-slate-100 text-center">Status</th>
                    <th class="p-4 border-b border-slate-100 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($pegawai as $p)
                <tr class="group hover:bg-slate-50/50 transition">
                    <td class="p-4">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 font-bold mr-3 text-sm">
                                {{ substr($p->nama, 0, 1) }}
                            </div>
                            <div>
                                <p class="font-bold text-slate-800 text-sm">{{ $p->nama }}</p>
                                <p class="text-[11px] text-slate-400 font-medium tracking-tight">NIP: {{ $p->nip }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="p-4">
                        <span class="text-sm text-slate-600 font-medium">{{ $p->jabatan }}</span>
                    </td>
                    <td class="p-4 text-center">
                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter
                            {{ $p->status == 'Aktif' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600' }}">
                            {{ $p->status }}
                        </span>
                    </td>
                    <td class="p-4">
                        <div class="flex justify-end space-x-2">
                            
                            {{-- TOMBOL EDIT SUDAH AKTIF --}}
                            <a href="/pegawai/edit/{{ $p->id }}" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="Edit Data">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2.25 2.25 0 113.182 3.182L12 20.25a4.5 4.5 0 01-1.683 1.123l-3.92 1.307 1.307-3.92a4.5 4.5 0 011.123-1.683L17.586 3.586z" />
                                </svg>
                            </a>
                            
                            <form action="/pegawai/{{ $p->id }}" method="POST" onsubmit="return confirm('Hapus data {{ $p->nama }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus Data">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="p-20 text-center">
                        <div class="flex flex-col items-center">
                            <div class="p-4 bg-slate-50 rounded-full mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-3.586a1 1 0 00-.707.293l-1.414 1.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-1.414-1.414A1 1 0 006.586 13H4" />
                                </svg>
                            </div>
                            <p class="text-slate-400 font-medium">Belum ada pegawai terdaftar.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
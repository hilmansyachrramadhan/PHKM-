@extends('layouts.main')

@section('konten')
<div class="max-w-2xl bg-white p-8 rounded-2xl shadow-md border border-slate-100">
    <h2 class="text-2xl font-bold mb-6 text-slate-800">Edit Data Pegawai</h2>

    <form action="/pegawai/update/{{ $p->id }}" method="POST">
        @csrf
        @method('PUT') {{-- WAJIB untuk Update --}}
        
        <div class="mb-4">
            <label class="block text-sm font-semibold mb-2">Nama Lengkap</label>
            <input type="text" name="nama" value="{{ $p->nama }}" class="w-full border p-2 rounded-lg" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-semibold mb-2">NIP</label>
            <input type="text" name="nip" value="{{ $p->nip }}" class="w-full border p-2 rounded-lg" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-semibold mb-2">Jabatan</label>
            <input type="text" name="jabatan" value="{{ $p->jabatan }}" class="w-full border p-2 rounded-lg" required>
        </div>

        <div class="mb-6">
            <label class="block text-sm font-semibold mb-2">Status</label>
            <select name="status" class="w-full border p-2 rounded-lg">
                <option value="Aktif" {{ $p->status == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="Cuti" {{ $p->status == 'Cuti' ? 'selected' : '' }}>Cuti</option>
                <option value="Non-Aktif" {{ $p->status == 'Non-Aktif' ? 'selected' : '' }}>Non-Aktif</option>
            </select>
        </div>

        <div class="flex space-x-2 text-sm font-bold">
            <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg transition hover:bg-indigo-700">Update Data</button>
            <a href="/pegawai" class="bg-slate-100 text-slate-600 px-6 py-2 rounded-lg transition hover:bg-slate-200">Batal</a>
        </div>
    </form>
</div>
@endsection
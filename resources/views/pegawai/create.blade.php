@extends('layouts.main')

@section('konten')
<div class="max-w-2xl bg-white p-8 rounded-2xl shadow-md">
    <h2 class="text-2xl font-bold mb-6">Tambah Pegawai Baru</h2>

    <form action="/pegawai/simpan" method="POST">
        @csrf {{-- WAJIB: Keamanan Laravel --}}
        
        <div class="mb-4">
            <label class="block text-sm font-semibold mb-2">Nama Lengkap</label>
            <input type="text" name="nama" class="w-full border p-2 rounded-lg" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-semibold mb-2">NIP</label>
            <input type="text" name="nip" class="w-full border p-2 rounded-lg" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-semibold mb-2">Jabatan</label>
            <input type="text" name="jabatan" class="w-full border p-2 rounded-lg" required>
        </div>

        <div class="mb-6">
            <label class="block text-sm font-semibold mb-2">Status</label>
            <select name="status" class="w-full border p-2 rounded-lg">
                <option value="Aktif">Aktif</option>
                <option value="Cuti">Cuti</option>
                <option value="Non-Aktif">Non-Aktif</option>
            </select>
        </div>

        <div class="flex space-x-2">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-bold">Simpan Data</button>
            <a href="/pegawai" class="bg-slate-200 text-slate-700 px-6 py-2 rounded-lg font-bold">Batal</a>
        </div>
    </form>
</div>
@endsection
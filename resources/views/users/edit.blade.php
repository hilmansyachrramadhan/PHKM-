@extends('layouts.main')

@section('konten')
<div class="max-w-4xl mx-auto bg-white p-4 sm:p-6 md:p-8 rounded-2xl shadow-sm border border-slate-100">
    <div class="mb-6">
        <a href="{{ route('users.index') }}"
            class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-emerald-700 mb-3 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Manajemen User
        </a>
        <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight">Edit Akun User</h2>
        <p class="text-sm text-slate-500 mt-1">Perbarui data akun <span class="font-bold text-slate-700">{{ $user->nama }}</span> ({{ $user->nip }}).</p>
    </div>

    @include('users._form', [
        'formAction' => route('users.update', $user),
        'user' => $user,
        'satkers' => $satkers,
    ])
</div>
@endsection

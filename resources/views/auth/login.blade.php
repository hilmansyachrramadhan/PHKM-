@extends('layouts.auth') {{-- Buat layout simpel khusus login --}}

@section('content')
<div class="min-h-screen flex items-center justify-center bg-slate-50 font-['Plus_Jakarta_Sans']">
    <div class="bg-white p-10 rounded-[40px] shadow-2xl shadow-indigo-100 border border-slate-100 w-full max-w-md">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-black text-slate-800 tracking-tighter uppercase italic">Admin Login</h2>
            <p class="text-slate-400 text-sm font-medium">Insight Center Mahkamah Agung</p>
        </div>

        @if(session()->has('loginError'))
            <div class="bg-red-50 text-red-500 p-4 rounded-2xl mb-6 text-xs font-bold border border-red-100 text-center uppercase tracking-widest">
                {{ session('loginError') }}
            </div>
        @endif

        <form action="/login" method="POST" class="space-y-6">
            @csrf
            <div>
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Email Address</label>
                <input type="email" name="email" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-sm font-bold outline-none focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="admin@mahkamahagung.go.id" required>
            </div>
            <div>
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Password</label>
                <input type="password" name="password" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-sm font-bold outline-none focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="••••••••" required>
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white p-4 rounded-2xl font-bold text-sm hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100 uppercase tracking-widest">
                Masuk ke Sistem
            </button>
        </form>
    </div>
</div>
@endsection
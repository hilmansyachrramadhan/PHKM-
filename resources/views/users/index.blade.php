@extends('layouts.main')

@section('konten')
<div class="bg-white p-4 sm:p-6 md:p-8 rounded-2xl shadow-sm border border-slate-100">

    <div id="users-flash-banner" class="{{ session('success') || session('error') ? '' : 'hidden' }} mb-6 p-4 border-l-4 rounded-r-xl flex items-center justify-between shadow-sm {{ session('error') ? 'bg-rose-50 border-rose-500 text-rose-800' : 'bg-emerald-50 border-emerald-500 text-emerald-800' }}" role="alert">
        <span id="users-flash-text" class="text-sm font-semibold">{{ session('error') ?? session('success') }}</span>
    </div>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight">Manajemen User</h2>
            <p class="text-sm text-slate-500 mt-1">
                Total akun terdaftar: <span id="users-total-count" class="font-bold text-slate-700">{{ $users->total() }}</span>
            </p>
        </div>

        <a href="{{ route('users.create') }}"
            class="w-full md:w-auto inline-flex items-center justify-center bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm transition shadow-lg shadow-emerald-600/20">
            + Tambah User
        </a>
    </div>

    <form id="users-search-form" action="{{ route('users.index') }}" method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1 sm:max-w-md">
            <input id="users-search-input" type="text" name="search" value="{{ $search }}"
                placeholder="Cari berdasarkan NIP atau Nama Lengkap..."
                class="w-full pl-4 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit"
                class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold transition">
                Cari
            </button>
            <a id="users-reset-btn" href="{{ route('users.index') }}"
                class="{{ $search !== '' ? '' : 'hidden' }} flex-1 sm:flex-none text-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition">
                Reset
            </a>
        </div>
    </form>

    {{-- Mobile Card List (< md) --}}
    <div id="users-mobile-list" class="md:hidden space-y-3 mb-4">
        @forelse ($users as $index => $user)
            @php
                $isSelf = (int) Auth::guard('web')->id() === (int) $user->id;
                $satkerNama = $user->satker?->NamaSatker ?? ($user->id_satker ? 'ID Satker: ' . $user->id_satker : '-');
                $levelText = $user->level_satker !== null ? $user->level_satker : '-';
                $detailPayload = [
                    'nip' => $user->nip,
                    'nama' => $user->nama,
                    'role' => $user->roleLabel(),
                    'satker' => $satkerNama,
                    'level_satker' => $levelText,
                    'access_all' => $user->access_all ? 'Ya' : 'Tidak',
                    'status' => $user->is_active ? 'Aktif' : 'Tidak Aktif',
                ];
            @endphp
            <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-800 truncate">{{ $user->nama }}</div>
                        <div class="text-xs font-mono text-slate-500 mt-0.5">{{ $user->nip }}</div>
                    </div>
                    <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $user->role === 'superadmin' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700' }}">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
                <div class="text-xs text-slate-600 space-y-1">
                    <div><span class="text-slate-400">Satker:</span> <span class="font-semibold text-slate-700">{{ $satkerNama }}</span></div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        <span><span class="text-slate-400">Level:</span> <strong class="text-slate-700">{{ $levelText }}</strong></span>
                        <span><span class="text-slate-400">Access All:</span> <strong class="text-slate-700">{{ $user->access_all ? 'Ya' : 'Tidak' }}</strong></span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                    <form class="user-toggle-form inline-flex items-center" action="{{ route('users.toggle-status', $user) }}" data-user-id="{{ $user->id }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" role="switch" aria-checked="{{ $user->is_active ? 'true' : 'false' }}" {{ $isSelf ? 'disabled' : '' }}
                            class="inline-flex items-center gap-2 {{ $isSelf ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }}">
                            <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors {{ $user->is_active ? 'bg-emerald-600' : 'bg-slate-300' }}">
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $user->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                            </span>
                            <span class="text-xs font-bold {{ $user->is_active ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $user->is_active ? 'Aktif' : 'Tidak Aktif' }}
                            </span>
                        </button>
                    </form>
                    <div class="flex items-center gap-1.5">
                        <button type="button" data-detail='@json($detailPayload)' onclick="openUserDetail(JSON.parse(this.dataset.detail))"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold">Lihat</button>
                        <a href="{{ route('users.edit', $user) }}"
                            class="px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-bold">Edit</a>
                        @if (!$isSelf)
                            <form class="user-delete-form" action="{{ route('users.destroy', $user) }}" data-user-id="{{ $user->id }}" data-user-label="{{ $user->nama }} ({{ $user->nip }})" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-slate-400 text-sm font-medium rounded-xl border border-slate-200">
                Belum ada data user yang sesuai.
            </div>
        @endforelse
    </div>

    {{-- Desktop Table (>= md) --}}
    <div class="hidden md:block overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-600 text-[11px] uppercase tracking-wider font-extrabold border-b border-slate-200">
                    <th class="p-4">No.</th>
                    <th class="p-4">NIP</th>
                    <th class="p-4">Nama Lengkap</th>
                    <th class="p-4">Role</th>
                    <th class="p-4">Satuan Kerja</th>
                    <th class="p-4 text-center">Level Satker</th>
                    <th class="p-4 text-center">Access All</th>
                    <th class="p-4 text-center">Status</th>
                    <th class="p-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="users-desktop-tbody" class="divide-y divide-slate-100 text-sm">
                @forelse ($users as $index => $user)
                    @php
                        $isSelf = (int) Auth::guard('web')->id() === (int) $user->id;
                        $satkerNama = $user->satker?->NamaSatker ?? ($user->id_satker ? 'ID Satker: ' . $user->id_satker : '-');
                        $levelText = $user->level_satker !== null ? $user->level_satker : '-';
                        $detailPayload = [
                            'nip' => $user->nip,
                            'nama' => $user->nama,
                            'role' => $user->roleLabel(),
                            'satker' => $satkerNama,
                            'level_satker' => $levelText,
                            'access_all' => $user->access_all ? 'Ya' : 'Tidak',
                            'status' => $user->is_active ? 'Aktif' : 'Tidak Aktif',
                        ];
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="p-4 font-semibold text-slate-500">
                            {{ $users->firstItem() + $index }}
                        </td>
                        <td class="p-4 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">
                            {{ $user->nip }}
                        </td>
                        <td class="p-4 font-bold text-slate-800">
                            {{ $user->nama }}
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            @if ($user->role === 'superadmin')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700">
                                    {{ $user->roleLabel() }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-700">
                                    {{ $user->roleLabel() }}
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-slate-600">
                            {{ $satkerNama }}
                        </td>
                        <td class="p-4 text-center font-semibold text-slate-700">
                            {{ $levelText }}
                        </td>
                        <td class="p-4 text-center whitespace-nowrap">
                            @if ($user->access_all)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                    Ya
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                                    Tidak
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-center whitespace-nowrap">
                            <form class="user-toggle-form inline-flex items-center justify-center" action="{{ route('users.toggle-status', $user) }}" data-user-id="{{ $user->id }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    role="switch"
                                    aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
                                    title="{{ $isSelf ? 'Akun yang sedang login tidak dapat dinonaktifkan' : ($user->is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan') }}"
                                    {{ $isSelf ? 'disabled' : '' }}
                                    class="inline-flex items-center gap-2 focus:outline-none {{ $isSelf ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }}">
                                    <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors {{ $user->is_active ? 'bg-emerald-600' : 'bg-slate-300' }}">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $user->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                    </span>
                                    <span class="text-xs font-bold {{ $user->is_active ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                </button>
                            </form>
                        </td>
                        <td class="p-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <button type="button"
                                    data-detail='@json($detailPayload)'
                                    onclick="openUserDetail(JSON.parse(this.dataset.detail))"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                    Lihat
                                </button>
                                <a href="{{ route('users.edit', $user) }}"
                                    class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-bold transition">
                                    Edit
                                </a>
                                @if (!$isSelf)
                                    <form class="user-delete-form" action="{{ route('users.destroy', $user) }}" data-user-id="{{ $user->id }}" data-user-label="{{ $user->nama }} ({{ $user->nip }})" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="p-12 text-center text-slate-400 font-medium">
                            Belum ada data user yang sesuai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div id="users-pagination" class="mt-6">
        @if ($users->hasPages())
            {{ $users->links() }}
        @endif
    </div>
</div>

{{-- Modal Detail User --}}
<div id="user-detail-modal" class="hidden fixed inset-0 z-[200] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-base font-extrabold tracking-tight">Detail Akun User</h3>
            <button type="button" onclick="closeUserDetail()" class="text-slate-400 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <div class="p-6 space-y-3 text-sm">
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <span class="text-slate-500 font-medium">NIP</span>
                <span id="detail-nip" class="font-mono font-bold text-slate-800"></span>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <span class="text-slate-500 font-medium">Nama Lengkap</span>
                <span id="detail-nama" class="font-bold text-slate-800 text-right"></span>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <span class="text-slate-500 font-medium">Role</span>
                <span id="detail-role" class="font-bold text-slate-800"></span>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <span class="text-slate-500 font-medium">Satuan Kerja</span>
                <span id="detail-satker" class="font-semibold text-slate-800 text-right"></span>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <span class="text-slate-500 font-medium">Level Satker</span>
                <span id="detail-level" class="font-bold text-slate-800"></span>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <span class="text-slate-500 font-medium">Access All</span>
                <span id="detail-access" class="font-bold text-slate-800"></span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-slate-500 font-medium">Status</span>
                <span id="detail-status" class="font-bold text-slate-800"></span>
            </div>
        </div>
        <div class="px-6 py-4 bg-slate-50 flex justify-end">
            <button type="button" onclick="closeUserDetail()"
                class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold uppercase tracking-wider">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function openUserDetail(data) {
        document.getElementById('detail-nip').textContent = data.nip;
        document.getElementById('detail-nama').textContent = data.nama;
        document.getElementById('detail-role').textContent = data.role;
        document.getElementById('detail-satker').textContent = data.satker;
        document.getElementById('detail-level').textContent = data.level_satker;
        document.getElementById('detail-access').textContent = data.access_all;
        document.getElementById('detail-status').textContent = data.status;
        document.getElementById('user-detail-modal').classList.remove('hidden');
    }

    function closeUserDetail() {
        document.getElementById('user-detail-modal').classList.add('hidden');
    }

    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const flashBanner = document.getElementById('users-flash-banner');
        const flashText = document.getElementById('users-flash-text');
        const totalCountEl = document.getElementById('users-total-count');
        const searchForm = document.getElementById('users-search-form');
        const searchInput = document.getElementById('users-search-input');
        const resetBtn = document.getElementById('users-reset-btn');
        const mobileList = document.getElementById('users-mobile-list');
        const desktopTbody = document.getElementById('users-desktop-tbody');
        const paginationWrap = document.getElementById('users-pagination');
        let currentPage = {{ $users->currentPage() }};

        try {
            const pendingFlash = sessionStorage.getItem('users_api_flash');
            if (pendingFlash) {
                sessionStorage.removeItem('users_api_flash');
                showFlash(pendingFlash, 'success');
            }
        } catch (err) {}

        function showFlash(message, type = 'success') {
            flashBanner.className = 'mb-6 p-4 border-l-4 rounded-r-xl flex items-center justify-between shadow-sm ' +
                (type === 'error' ? 'bg-rose-50 border-rose-500 text-rose-800' : 'bg-emerald-50 border-emerald-500 text-emerald-800');
            flashText.textContent = message;
            flashBanner.classList.remove('hidden');
        }

        function esc(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function renderUsers(rows, meta) {
            totalCountEl.textContent = meta.total ?? rows.length;
            const startIndex = meta.from ? meta.from : 1;

            if (!rows || rows.length === 0) {
                mobileList.innerHTML = '<div class="p-8 text-center text-slate-400 text-sm font-medium rounded-xl border border-slate-200">Belum ada data user yang sesuai.</div>';
                desktopTbody.innerHTML = '<tr><td colspan="9" class="p-12 text-center text-slate-400 font-medium">Belum ada data user yang sesuai.</td></tr>';
                paginationWrap.innerHTML = '';
                return;
            }

            mobileList.innerHTML = rows.map(u => {
                const detail = JSON.stringify({
                    nip: u.nip,
                    nama: u.nama,
                    role: u.role_label,
                    satker: u.satker_nama,
                    level_satker: u.level_satker ?? '-',
                    access_all: u.access_all ? 'Ya' : 'Tidak',
                    status: u.is_active ? 'Aktif' : 'Tidak Aktif',
                }).replace(/'/g, '&#39;');

                return `
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-800 truncate">${esc(u.nama)}</div>
                                <div class="text-xs font-mono text-slate-500 mt-0.5">${esc(u.nip)}</div>
                            </div>
                            <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold ${u.role === 'superadmin' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'}">${esc(u.role_label)}</span>
                        </div>
                        <div class="text-xs text-slate-600 space-y-1">
                            <div><span class="text-slate-400">Satker:</span> <span class="font-semibold text-slate-700">${esc(u.satker_nama)}</span></div>
                            <div class="flex flex-wrap gap-x-4 gap-y-1">
                                <span><span class="text-slate-400">Level:</span> <strong class="text-slate-700">${esc(u.level_satker ?? '-')}</strong></span>
                                <span><span class="text-slate-400">Access All:</span> <strong class="text-slate-700">${u.access_all ? 'Ya' : 'Tidak'}</strong></span>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                            <form class="user-toggle-form inline-flex items-center" data-user-id="${u.id}">
                                <button type="submit" role="switch" aria-checked="${u.is_active ? 'true' : 'false'}" ${u.is_self ? 'disabled' : ''}
                                    class="inline-flex items-center gap-2 ${u.is_self ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}">
                                    <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors ${u.is_active ? 'bg-emerald-600' : 'bg-slate-300'}">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform ${u.is_active ? 'translate-x-6' : 'translate-x-1'}"></span>
                                    </span>
                                    <span class="text-xs font-bold ${u.is_active ? 'text-emerald-700' : 'text-rose-700'}">${u.is_active ? 'Aktif' : 'Tidak Aktif'}</span>
                                </button>
                            </form>
                            <div class="flex items-center gap-1.5">
                                <button type="button" data-detail='${detail}' onclick="openUserDetail(JSON.parse(this.dataset.detail))"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold">Lihat</button>
                                <a href="${u.edit_url}" class="px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-bold">Edit</a>
                                ${u.is_self ? '' : `<form class="user-delete-form" data-user-id="${u.id}" data-user-label="${esc(u.nama)} (${esc(u.nip)})"><button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold">Hapus</button></form>`}
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            desktopTbody.innerHTML = rows.map((u, idx) => {
                const detail = JSON.stringify({
                    nip: u.nip,
                    nama: u.nama,
                    role: u.role_label,
                    satker: u.satker_nama,
                    level_satker: u.level_satker ?? '-',
                    access_all: u.access_all ? 'Ya' : 'Tidak',
                    status: u.is_active ? 'Aktif' : 'Tidak Aktif',
                }).replace(/'/g, '&#39;');

                return `
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="p-4 font-semibold text-slate-500">${startIndex + idx}</td>
                        <td class="p-4 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">${esc(u.nip)}</td>
                        <td class="p-4 font-bold text-slate-800">${esc(u.nama)}</td>
                        <td class="p-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold ${u.role === 'superadmin' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'}">${esc(u.role_label)}</span>
                        </td>
                        <td class="p-4 text-slate-600">${esc(u.satker_nama)}</td>
                        <td class="p-4 text-center font-semibold text-slate-700">${esc(u.level_satker ?? '-')}</td>
                        <td class="p-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold ${u.access_all ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'}">${u.access_all ? 'Ya' : 'Tidak'}</span>
                        </td>
                        <td class="p-4 text-center whitespace-nowrap">
                            <form class="user-toggle-form inline-flex items-center justify-center" data-user-id="${u.id}">
                                <button type="submit" role="switch" aria-checked="${u.is_active ? 'true' : 'false'}" ${u.is_self ? 'disabled' : ''}
                                    class="inline-flex items-center gap-2 focus:outline-none ${u.is_self ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}">
                                    <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors ${u.is_active ? 'bg-emerald-600' : 'bg-slate-300'}">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform ${u.is_active ? 'translate-x-6' : 'translate-x-1'}"></span>
                                    </span>
                                    <span class="text-xs font-bold ${u.is_active ? 'text-emerald-700' : 'text-rose-700'}">${u.is_active ? 'Aktif' : 'Tidak Aktif'}</span>
                                </button>
                            </form>
                        </td>
                        <td class="p-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <button type="button" data-detail='${detail}' onclick="openUserDetail(JSON.parse(this.dataset.detail))"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">Lihat</button>
                                <a href="${u.edit_url}" class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-bold transition">Edit</a>
                                ${u.is_self ? '' : `<form class="user-delete-form" data-user-id="${u.id}" data-user-label="${esc(u.nama)} (${esc(u.nip)})"><button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold transition">Hapus</button></form>`}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            const lastPage = meta.last_page || 1;
            if (lastPage > 1) {
                const btns = [];
                for (let i = 1; i <= lastPage; i++) {
                    btns.push(`<button type="button" data-page="${i}" class="px-3 py-1.5 rounded-lg text-xs font-bold ${i === meta.current_page ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">${i}</button>`);
                }
                paginationWrap.innerHTML = `<div class="flex flex-wrap gap-1.5">${btns.join('')}</div>`;
            } else {
                paginationWrap.innerHTML = '';
            }
        }

        function fetchUsers(page = 1, syncUrl = false) {
            currentPage = page;
            const search = searchInput.value.trim();
            resetBtn.classList.toggle('hidden', search === '');

            const params = new URLSearchParams();
            if (search !== '') params.set('search', search);
            if (page > 1) params.set('page', String(page));
            const qs = params.toString() ? '?' + params.toString() : '';

            if (syncUrl) {
                window.history.replaceState({}, '', '{{ route("users.index") }}' + qs);
            }

            fetch('{{ route("api.v1.users.index") }}' + qs, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    renderUsers(res.data || [], res.meta || {});
                }
            })
            .catch(() => {});
        }

        searchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            fetchUsers(1, true);
        });

        resetBtn.addEventListener('click', function (e) {
            e.preventDefault();
            searchInput.value = '';
            fetchUsers(1, true);
        });

        document.addEventListener('click', function (e) {
            const pageBtn = e.target.closest('#users-pagination button[data-page]');
            if (pageBtn) {
                fetchUsers(Number(pageBtn.dataset.page), true);
            }
        });

        document.addEventListener('submit', function (e) {
            const toggleForm = e.target.closest('.user-toggle-form');
            if (toggleForm) {
                e.preventDefault();
                const userId = toggleForm.dataset.userId;
                fetch(`/api/v1/users/${userId}/toggle-status`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                .then(async r => ({ ok: r.ok, body: await r.json() }))
                .then(({ ok, body }) => {
                    showFlash(body.message || 'Status diperbarui.', ok ? 'success' : 'error');
                    if (ok) fetchUsers(currentPage, false);
                })
                .catch(() => showFlash('Gagal menghubungi API status user.', 'error'));
                return;
            }

            const deleteForm = e.target.closest('.user-delete-form');
            if (deleteForm) {
                e.preventDefault();
                const label = deleteForm.dataset.userLabel || 'user ini';
                if (!confirm(`Hapus permanen akun ${label}?`)) return;
                const userId = deleteForm.dataset.userId;
                fetch(`/api/v1/users/${userId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                .then(async r => ({ ok: r.ok, body: await r.json() }))
                .then(({ ok, body }) => {
                    showFlash(body.message || 'Akun dihapus.', ok ? 'success' : 'error');
                    if (ok) fetchUsers(currentPage, false);
                })
                .catch(() => showFlash('Gagal menghubungi API hapus user.', 'error'));
            }
        });

        // Initial hydration from RESTful API
        fetchUsers(currentPage, false);
    })();
</script>
@endsection

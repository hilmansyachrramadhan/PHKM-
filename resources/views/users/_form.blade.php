@php
    $isEdit = isset($user);
    $defaultSatkerValue = ($isEdit && $user->id_satker === null && $user->access_all) ? 'all' : ($user->id_satker ?? '');
    $selectedSatkerId = (string) old('id_satker', $defaultSatkerValue);
    $selectedLevel = old('level_satker', $user->level_satker ?? '');
    $isActiveChecked = (bool) old('is_active', $user->is_active ?? true);
    $accessAllChecked = (bool) old('access_all', $user->access_all ?? false);
@endphp

@if ($errors->any())
    <div id="api-validation-summary" class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-xl text-sm" role="alert">
        <p class="font-bold mb-1">Periksa kembali input berikut:</p>
        <ul id="api-validation-list" class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@else
    <div id="api-validation-summary" class="hidden mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-xl text-sm" role="alert">
        <p class="font-bold mb-1">Periksa kembali input berikut:</p>
        <ul id="api-validation-list" class="list-disc list-inside space-y-0.5"></ul>
    </div>
@endif

<form id="user-management-form" action="{{ $formAction }}" data-api-action="{{ $isEdit ? route('api.v1.users.update', $user) : route('api.v1.users.store') }}" data-api-method="{{ $isEdit ? 'PUT' : 'POST' }}" method="POST" class="space-y-8" novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Bagian 1: Informasi Pengguna --}}
    <section class="p-4 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/40">
        <h3 class="text-base font-extrabold text-slate-800 mb-4 pb-2 border-b border-slate-200">
            Informasi Pengguna
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="nip" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    NIP <span class="text-rose-600">*</span>
                </label>
                <input id="nip" name="nip" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="18"
                    value="{{ old('nip', $user->nip ?? '') }}"
                    placeholder="Masukkan 8–18 digit NIP"
                    required
                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('nip') ? 'border-rose-500' : 'border-slate-200' }} bg-white text-sm font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                <p id="nip-client-error" class="mt-1 text-xs font-semibold text-rose-600 {{ $errors->has('nip') ? '' : 'hidden' }}">
                    {{ $errors->first('nip') }}
                </p>
            </div>

            <div>
                <label for="nama" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Nama Lengkap <span class="text-rose-600">*</span>
                </label>
                <input id="nama" name="nama" type="text"
                    value="{{ old('nama', $user->nama ?? '') }}"
                    placeholder="Masukkan nama lengkap"
                    required
                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('nama') ? 'border-rose-500' : 'border-slate-200' }} bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                @error('nama')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Role <span class="text-rose-600">*</span>
                </label>
                <select id="role" name="role" required
                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('role') ? 'border-rose-500' : 'border-slate-200' }} bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    <option value="">-- Pilih Role --</option>
                    <option value="superadmin" {{ old('role', $user->role ?? '') === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
                    <option value="staff_admin" {{ old('role', $user->role ?? '') === 'staff_admin' ? 'selected' : '' }}>Staff Admin</option>
                </select>
                @error('role')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    {{-- Bagian 2: Informasi Akun --}}
    <section class="p-4 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/40">
        <h3 class="text-base font-extrabold text-slate-800 mb-4 pb-2 border-b border-slate-200">
            Informasi Akun
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Password @if (!$isEdit)<span class="text-rose-600">*</span>@else<span class="text-slate-400 normal-case font-normal">(opsional, isi jika ingin mengganti)</span>@endif
                </label>
                <div class="relative">
                    <input id="password" name="password" type="password"
                        placeholder="{{ $isEdit ? 'Biarkan kosong jika tidak diubah' : 'Minimal 6 karakter' }}"
                        {{ $isEdit ? '' : 'required' }}
                        class="w-full px-4 py-2.5 pr-16 rounded-xl border {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-200' }} bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    <button type="button" data-toggle-target="password"
                        class="toggle-pwd-btn absolute right-2.5 top-1/2 -translate-y-1/2 px-2 py-1 text-xs font-bold text-slate-500 hover:text-slate-800">
                        Tampil
                    </button>
                </div>
                <p id="password-client-error" class="mt-1 text-xs font-semibold text-rose-600 {{ $errors->has('password') ? '' : 'hidden' }}">
                    {{ $errors->first('password') }}
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Konfirmasi Password @if (!$isEdit)<span class="text-rose-600">*</span>@endif
                </label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password"
                        placeholder="Ulangi password"
                        {{ $isEdit ? '' : 'required' }}
                        class="w-full px-4 py-2.5 pr-16 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    <button type="button" data-toggle-target="password_confirmation"
                        class="toggle-pwd-btn absolute right-2.5 top-1/2 -translate-y-1/2 px-2 py-1 text-xs font-bold text-slate-500 hover:text-slate-800">
                        Tampil
                    </button>
                </div>
                <p id="password-confirm-client-error" class="mt-1 text-xs font-semibold text-rose-600 hidden"></p>
            </div>

            <div class="md:col-span-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-white border border-slate-200">
                <div>
                    <p class="text-sm font-bold text-slate-800">Status Akun</p>
                    <p class="text-xs text-slate-500">Akun aktif dapat login ke sistem (<span id="is-active-label" class="font-bold">{{ $isActiveChecked ? 'Aktif' : 'Tidak Aktif' }}</span>).</p>
                </div>
                <label class="inline-flex items-center cursor-pointer gap-3 select-none">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" name="is_active" type="checkbox" value="1" {{ $isActiveChecked ? 'checked' : '' }}
                        class="sr-only peer">
                    <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-slate-300 transition-colors peer-checked:bg-emerald-600 peer-focus:ring-2 peer-focus:ring-emerald-500/30 after:content-[''] after:inline-block after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform after:translate-x-1 peer-checked:after:translate-x-6"></span>
                    <span class="text-sm font-bold text-slate-700">{{ $isActiveChecked ? 'Aktif' : 'Tidak Aktif' }}</span>
                </label>
            </div>
        </div>
    </section>

    {{-- Bagian 3: Informasi Satuan Kerja --}}
    <section class="p-4 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/40">
        <h3 class="text-base font-extrabold text-slate-800 mb-4 pb-2 border-b border-slate-200">
            Informasi Satuan Kerja
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="satker-search" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Satuan Kerja <span class="text-rose-600">*</span>
                </label>
                <input id="satker-search" type="text" placeholder="Ketik untuk mencari Satuan Kerja..."
                    class="w-full mb-2 px-4 py-2 rounded-xl border border-slate-200 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                <select id="id_satker" name="id_satker" required
                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('id_satker') ? 'border-rose-500' : 'border-slate-200' }} bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    <option value="" data-level="">-- Pilih Satuan Kerja --</option>
                    <option value="all" data-level="1" {{ $selectedSatkerId === 'all' ? 'selected' : '' }}>Semua Satuan Kerja</option>
                    @foreach ($satkers as $satker)
                        <option value="{{ $satker->IdSatker }}"
                            data-level="{{ $satker->LevelSatker }}"
                            {{ $selectedSatkerId === (string) $satker->IdSatker ? 'selected' : '' }}>
                            {{ $satker->NamaSatker }}
                        </option>
                    @endforeach
                </select>
                @error('id_satker')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="level_satker" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Level Satker
                </label>
                <input id="level_satker" name="level_satker" type="text" readonly
                    value="{{ $selectedLevel }}"
                    placeholder="Terisi otomatis dari Satuan Kerja"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-sm font-bold text-slate-700 cursor-not-allowed">
                <p class="mt-1 text-xs text-slate-500">Diambil otomatis dari `tmst_satker.LevelSatker` dan tidak dapat diubah manual.</p>
            </div>

            <div class="md:col-span-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-white border border-slate-200">
                <div>
                    <p class="text-sm font-bold text-slate-800">Access All</p>
                    <p class="text-xs text-slate-500">Status akses seluruh Satuan Kerja (<span id="access-all-label" class="font-bold">{{ $accessAllChecked ? 'Ya' : 'Tidak' }}</span>).</p>
                </div>
                <label class="inline-flex items-center cursor-pointer gap-3 select-none">
                    <input type="hidden" name="access_all" value="0">
                    <input id="access_all" name="access_all" type="checkbox" value="1" {{ $accessAllChecked ? 'checked' : '' }}
                        class="sr-only peer">
                    <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-slate-300 transition-colors peer-checked:bg-emerald-600 peer-focus:ring-2 peer-focus:ring-emerald-500/30 after:content-[''] after:inline-block after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform after:translate-x-1 peer-checked:after:translate-x-6"></span>
                    <span class="text-sm font-bold text-slate-700">Ya (Semua Satker)</span>
                </label>
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2">
        <a href="{{ route('users.index') }}"
            class="w-full sm:w-auto text-center px-6 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition">
            Batal
        </a>
        <button id="submit-user-btn" type="submit"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition shadow-lg shadow-emerald-600/20 disabled:opacity-60 disabled:cursor-not-allowed">
            <span id="submit-user-spinner" class="hidden w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
            <span id="submit-user-text">Simpan</span>
        </button>
    </div>
</form>

<script>
    (function () {
        const isEdit = @json($isEdit);
        const form = document.getElementById('user-management-form');
        const nipInput = document.getElementById('nip');
        const nipError = document.getElementById('nip-client-error');
        const pwdInput = document.getElementById('password');
        const pwdError = document.getElementById('password-client-error');
        const confirmInput = document.getElementById('password_confirmation');
        const confirmError = document.getElementById('password-confirm-client-error');
        const satkerSearch = document.getElementById('satker-search');
        const satkerSelect = document.getElementById('id_satker');
        const levelInput = document.getElementById('level_satker');
        const isActiveCheckbox = document.getElementById('is_active');
        const isActiveLabel = document.getElementById('is-active-label');
        const accessAllCheckbox = document.getElementById('access_all');
        const accessAllLabel = document.getElementById('access-all-label');
        const submitBtn = document.getElementById('submit-user-btn');
        const submitSpinner = document.getElementById('submit-user-spinner');
        const submitText = document.getElementById('submit-user-text');

        let isSubmitting = false;

        // Cache original satker options for fast client-side filtering
        let allSatkerOptions = Array.from(satkerSelect.options).map(opt => ({
            value: opt.value,
            text: opt.text,
            level: opt.dataset.level || ''
        }));

        // Hydrate Satuan Kerja options from RESTful API
        fetch('{{ route("api.v1.satker.index", ["scope" => "all"]) }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.status !== 'success' || !Array.isArray(res.data)) return;
            const currentVal = String(satkerSelect.value || '');
            allSatkerOptions = [
                { value: '', text: '-- Pilih Satuan Kerja --', level: '' },
                { value: 'all', text: 'Semua Satuan Kerja', level: '1' }
            ].concat(
                res.data.map(s => ({
                    value: String(s.IdSatker),
                    text: s.NamaSatker,
                    level: s.LevelSatker ?? ''
                }))
            );
            satkerSelect.innerHTML = '';
            allSatkerOptions.forEach(item => {
                const option = document.createElement('option');
                option.value = item.value;
                option.text = item.text;
                option.dataset.level = item.level;
                if (item.value === currentVal) option.selected = true;
                satkerSelect.appendChild(option);
            });
            syncLevelSatker();
        })
        .catch(() => {});

        function syncLevelSatker() {
            const selectedOption = satkerSelect.options[satkerSelect.selectedIndex];
            levelInput.value = selectedOption ? (selectedOption.dataset.level || '') : '';
            if (satkerSelect.value === 'all') {
                accessAllCheckbox.checked = true;
                accessAllLabel.textContent = 'Ya';
            }
        }

        syncLevelSatker();
        satkerSelect.addEventListener('change', function () {
            syncLevelSatker();
            if (satkerSelect.value === 'all') {
                accessAllCheckbox.checked = true;
                accessAllLabel.textContent = 'Ya';
            } else if (satkerSelect.value !== '') {
                accessAllCheckbox.checked = false;
                accessAllLabel.textContent = 'Tidak';
            }
        });

        satkerSearch.addEventListener('input', function () {
            const keyword = this.value.trim().toLowerCase();
            const currentValue = satkerSelect.value;

            satkerSelect.innerHTML = '';
            allSatkerOptions.forEach(item => {
                if (item.value === '' || item.value === 'all' || item.value === currentValue || item.text.toLowerCase().includes(keyword)) {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.text = item.text;
                    option.dataset.level = item.level;
                    if (item.value === currentValue) {
                        option.selected = true;
                    }
                    satkerSelect.appendChild(option);
                }
            });
            syncLevelSatker();
        });

        // Enforce numeric-only NIP input
        nipInput.addEventListener('input', function () {
            const digitsOnly = this.value.replace(/\D/g, '');
            if (this.value !== digitsOnly) {
                this.value = digitsOnly;
            }
            nipError.classList.add('hidden');
        });

        // Password show/hide toggles
        document.querySelectorAll('.toggle-pwd-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const target = document.getElementById(this.dataset.toggleTarget);
                const hidden = target.type === 'password';
                target.type = hidden ? 'text' : 'password';
                this.textContent = hidden ? 'Sembunyi' : 'Tampil';
            });
        });

        isActiveCheckbox.addEventListener('change', function () {
            const text = this.checked ? 'Aktif' : 'Tidak Aktif';
            isActiveLabel.textContent = text;
            this.parentElement.querySelector('span:last-child').textContent = text;
        });

        accessAllCheckbox.addEventListener('change', function () {
            accessAllLabel.textContent = this.checked ? 'Ya' : 'Tidak';
        });

        form.addEventListener('submit', function (e) {
            if (isSubmitting) {
                e.preventDefault();
                return;
            }

            let hasError = false;
            const nipVal = nipInput.value.trim();
            const pwdVal = pwdInput.value;
            const confirmVal = confirmInput.value;

            nipError.classList.add('hidden');
            pwdError.classList.add('hidden');
            confirmError.classList.add('hidden');

            if (!/^\d{8,18}$/.test(nipVal)) {
                nipError.textContent = 'NIP wajib berupa angka 8 sampai 18 digit.';
                nipError.classList.remove('hidden');
                hasError = true;
            }

            if ((!isEdit && pwdVal === '') || (pwdVal !== '' && pwdVal.length < 6)) {
                pwdError.textContent = 'Password minimal 6 karakter.';
                pwdError.classList.remove('hidden');
                hasError = true;
            }

            if (pwdVal !== confirmVal) {
                confirmError.textContent = 'Konfirmasi password tidak cocok.';
                confirmError.classList.remove('hidden');
                hasError = true;
            }

            if (hasError) {
                e.preventDefault();
                return;
            }

            isSubmitting = true;
            submitBtn.disabled = true;
            submitSpinner.classList.remove('hidden');
            submitText.textContent = 'Menyimpan...';

            e.preventDefault();
            const summaryBox = document.getElementById('api-validation-summary');
            const summaryList = document.getElementById('api-validation-list');
            summaryBox.classList.add('hidden');
            summaryList.innerHTML = '';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const payload = {
                nip: nipVal,
                nama: document.getElementById('nama').value.trim(),
                role: document.getElementById('role').value,
                password: pwdVal,
                password_confirmation: confirmVal,
                id_satker: satkerSelect.value,
                access_all: accessAllCheckbox.checked ? 1 : 0,
                is_active: isActiveCheckbox.checked ? 1 : 0,
            };

            fetch(form.dataset.apiAction, {
                method: form.dataset.apiMethod || 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            })
            .then(async res => ({ status: res.status, ok: res.ok, body: await res.json() }))
            .then(({ ok, body }) => {
                if (ok && body.status === 'success') {
                    try {
                        sessionStorage.setItem('users_api_flash', body.message || 'Data user berhasil disimpan.');
                    } catch (err) {}
                    window.location.href = '{{ route("users.index") }}';
                    return;
                }

                const errors = body.errors || {};
                const messages = Object.values(errors).flat();
                if (messages.length === 0 && body.message) {
                    messages.push(body.message);
                }
                summaryList.innerHTML = messages.map(msg => {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    return li.outerHTML;
                }).join('');
                summaryBox.classList.remove('hidden');

                if (errors.nip && errors.nip[0]) {
                    nipError.textContent = errors.nip[0];
                    nipError.classList.remove('hidden');
                }
                if (errors.password && errors.password[0]) {
                    pwdError.textContent = errors.password[0];
                    pwdError.classList.remove('hidden');
                }

                isSubmitting = false;
                submitBtn.disabled = false;
                submitSpinner.classList.add('hidden');
                submitText.textContent = 'Simpan';
            })
            .catch(() => {
                isSubmitting = false;
                submitBtn.disabled = false;
                submitSpinner.classList.add('hidden');
                submitText.textContent = 'Simpan';
                form.submit();
            });
        });
    })();
</script>

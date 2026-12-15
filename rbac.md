# Dokumentasi RBAC (Role-Based Access Control) & Data Scope SIKEP Analytics

Dokumen ini menjelaskan implementasi kontrol akses (**RBAC**) dan pembatasan cakupan data (**Satuan Kerja Data Scope**) yang berjalan pada codebase saat ini.

Secara arsitektural, sistem otorisasi dibagi menjadi **2 lapisan**:
1. **Lapisan 1 — Role-Based Access Control (Kontrol Fitur & Menu):** Menentukan halaman web dan endpoint admin mana yang boleh diakses berdasarkan role akun (`superadmin`, `staff_admin`, atau user `sso`).
2. **Lapisan 2 — Satuan Kerja Data Scope (Kontrol Cakupan Data):** Menentukan apakah user berhak melihat **Semua Satuan Kerja** secara nasional atau hanya dikunci pada **1 Satuan Kerja** miliknya (`access_all` dan `id_satker`), berlaku untuk seluruh role termasuk `superadmin`.

---

## 1. Autentikasi, Guard, dan Session

Aplikasi menggunakan dua guard autentikasi berbasis session yang didefinisikan pada `config/auth.php`:

| Guard | Model / Provider | Tabel Sumber | Mekanisme Login |
| :--- | :--- | :--- | :--- |
| `web` *(default)* | `App\Models\AppUser` (`users`) | `mysql_eksternal.app_users` | Form `/login` (`App\Http\Controllers\Auth\LoginController@login`) menggunakan `nip`, `password`, dan syarat `is_active = true`. |
| `sso` | `App\Models\User` (`sso_users`) | `mysql_eksternal.tmst_pegawai` | Endpoint `/sso/login` (`App\Http\Controllers\SSOController@login`) dengan verifikasi tanda tangan HMAC SHA-256 (`KEY_LARAVEL_DSS`) dan batas kedaluwarsa token 3600 detik. |

### Variabel Session Otorisasi
Saat login berhasil (baik via `LoginController` maupun `SSOController`), aplikasi menyimpan konteks satker pada session:
- `idSatker`: ID Satuan Kerja user (`unsignedBigInteger`, bernilai `null` jika memilih *Semua Satuan Kerja*).
- `levelSatker`: Level hierarki Satuan Kerja (`1`, `2`, `3`, atau `4`).
- `accesAll`: Flag boolean akses seluruh satker (`true` / `false`).

Pada `bootstrap/app.php`, group middleware `api` juga menyertakan `EncryptCookies`, `AddQueuedCookiesToResponse`, dan `StartSession` sehingga permintaan RESTful API (`/api/v1/*`) dari browser memakai session login yang sama dengan web.

---

## 2. Lapisan 1: Role-Based Access Control (Fitur & Endpoint)

Pada tabel `app_users` (`database/migrations/2026_12_12_000001_create_app_users_table.php`), kolom `role` divalidasi hanya menerima nilai `superadmin` atau `staff_admin` (`App\Services\UserManagementService::validateAndBuildPayload`).

### Daftar Role & Hak Akses

| Role / Guard | Cara Identifikasi | Akses Dashboard, SKP, Pensiun | Akses Manajemen User (`/users/*` & `/api/v1/users/*`) | Menu Sidebar **User** |
| :--- | :--- | :--- | :--- | :--- |
| **Superadmin** (`web`) | `app_users.role === 'superadmin'` | Ya *(sesuai scope satker akun)* | **Ya** (List, Tambah, Edit, Toggle Aktif/Nonaktif, Hapus) | **Tampil** |
| **Staff Admin** (`web`) | `app_users.role === 'staff_admin'` | Ya *(sesuai scope satker akun)* | **Ditolak (`403 Forbidden`)** | Tersembunyi |
| **Pegawai SSO** (`sso`) | Login via `/sso/login` | Ya *(sesuai payload SSO)* | **Ditolak (`403 Forbidden`)** | Tersembunyi |

### Mekanisme Penegakan Role
1. **Middleware `superadmin` (`App\Http\Middleware\EnsureSuperadmin`)**:
   - Didaftarkan sebagai alias `'superadmin'` pada `bootstrap/app.php`.
   - Mengecek `Auth::guard('web')->user()`. Jika tidak login via guard `web` atau `role !== 'superadmin'`, sistem mengembalikan **HTTP `403`** dengan pesan `"Akses ditolak. Hanya Superadmin yang dapat mengelola akun user."`.
   - Diterapkan pada grup route:
     - Web: `routes/web.php` (`prefix('users')`, dilindungi `auth:web,sso` + `superadmin`).
     - API: `routes/api.php` (`prefix('v1/users')`, dilindungi `auth:web,sso` + `superadmin` + `ValidateCsrfToken`).
2. **Gating Menu UI (`resources/views/layouts/main.blade.php`)**:
   - Tautan sidebar **User** (`route('users.index')`) hanya dirender jika `Auth::guard('web')->user()?->role === 'superadmin'`.
3. **Self-Protection pada Manajemen User**:
   - Di `App\Http\Controllers\UserManagementController` dan `App\Http\Controllers\Api\UserApiController`, pemeriksaan `UserManagementService::isSelf($user)` memblokir `superadmin` agar tidak dapat menonaktifkan (`toggleStatus`) atau menghapus (`destroy`) akunnya sendiri yang sedang login (mengembalikan **HTTP `422`** untuk JSON atau pesan error flash untuk form web).

### Akun Bawaan Seeder (`database/seeders/AppUserSeeder.php`)
- **Superadmin:** NIP `199001012020011001`, `role = 'superadmin'`, `id_satker = 1`, `level_satker = 1`, `access_all = true`, `is_active = true`.
- **Staff Admin:** NIP `199505052022012002`, `role = 'staff_admin'`, `id_satker = 7`, `level_satker = 2`, `access_all = false`, `is_active = true`.

---

## 3. Lapisan 2: Satuan Kerja Data Scope (`access_all` & `id_satker`)

Pembatasan data per satuan kerja tidak bergantung pada nama role (`superadmin` vs `staff_admin`), melainkan ditentukan oleh konfigurasi **Satuan Kerja / `access_all`** pada akun user.

Sumber kebenaran utamanya berada pada `App\Services\SatkerService` dan `App\Traits\FilterableSatkerAccess`:

### A. Penentuan Mode Akses (`SatkerService::canAccessAllSatker()`)
- **Guard `web` (`AppUser`):** Mengembalikan nilai boolean dari `session('accesAll')` (atau fallback `$user->access_all` bila session belum di-set). Role `superadmin` **tidak** otomatis mendapat akses semua satker apabila akunnya disetel ke 1 satker dengan `access_all = false`.
- **Guard `sso`:** Bernilai `true` apabila `session('accesAll')` aktif, atau `levelSatker == 1` dengan `idSatker` termasuk Eselon 1 Nasional (`config('sikep.idSatkerBUA')` = `1`, `idSatkerBawas` = `6`, `idSatkerMA` = `920`).

### B. Perilaku Dua Mode Scope

#### Mode 1: Semua Satuan Kerja (`canAccessAllSatker() === true`)
- **Dropdown & API Filter (`/api/v1/filters`, `/api/v1/satker`):**
  - `allow_all_satker = true`.
  - Daftar satker mengembalikan seluruh satker di `tmst_satker` ditambah opsi **"Semua Satuan Kerja"** (`value="all"`).
  - `pilihan_unit` menyediakan kedua opsi: `1` (*Beserta satker di bawahnya*) dan `2` (*Hanya satker ini saja*).
- **Dashboard, Peta GIS, SKP, & Pensiun:**
  - Jika parameter `?satker` belum dikirim atau bernilai `all`, `SatkerService::resolveSatkerFilter()` mengembalikan `['filterSatker' => 'all', 'satkerData' => null]`.
  - Seluruh service analitik (`ProfilingService`, `SpatialService`, `SkpService`, `PensiunService`) melewatkan filter `IdSatker`, sehingga peta GIS menampilkan semua titik satker Indonesia dan agregasi menampilkan skala nasional.
  - User bebas memilih satker spesifik tertentu dari dropdown atau mengubah `pilihanUnitRingkas`.

#### Mode 2: Hanya 1 Satuan Kerja (`canAccessAllSatker() === false`)
- **Dropdown & API Filter (`/api/v1/filters`, `/api/v1/satker`):**
  - `allow_all_satker = false`.
  - Trait `FilterableSatkerAccess::scopeFilterSatker()` membatasi query ke `tmst_satker.IdSatker = $idSatker` (tepat **1 satker** milik user).
  - `pilihan_unit` hanya menyediakan `2` (*Hanya satker ini saja*).
- **Penguncian Ketat Anti-Bypass (`resolveSatkerFilter()` & `resolveUnitScope()`):**
  - `resolveSatkerFilter()` selalu mengunci `$filterSatker` ke `effectiveSatkerId()`, mengabaikan parameter `?satker=all` maupun `?satker=<id_lain>`.
  - `resolveUnitScope()` selalu memaksa `pilihanUnitRingkas = 2`, mengabaikan `?pilihanUnitRingkas=1`.
  - Pada `/top-pensiun` & `/api/v1/pensiun/top`, `PensiunService::getTopPensiunMultiHorizon()` ikut dikunci ke 1 satker user tersebut.
  - Pada `/get-pensiun-detail` & `/api/v1/pensiun/detail`, parameter `id` dikunci ke `effectiveSatkerId()`.
  - Pada `/api/v1/spatial/islands` & `/api/v1/spatial/offices`, query `SpatialService::getSebaranPulau()` dan `getSebaranPusatKantor()` ikut difilter ke 1 satker tersebut.

### C. Pengaturan di Manajemen User & Sinkronisasi Session
- Pada form user (`resources/views/users/_form.blade.php`) dan `UserManagementService`:
  - Memilih **"Semua Satuan Kerja"** (`id_satker = 'all'`) menyimpan `id_satker = null`, `level_satker = 1`, `access_all = true`, dan ditampilkan sebagai `"Semua Satuan Kerja"` oleh `AppUser::satkerLabel()`.
  - Memilih **1 Satker spesifik** otomatis menonaktifkan centang `Access All` pada UI form (dengan validasi ID satker harus ada di `mysql_eksternal.tmst_satker`).
- Jika `superadmin` memperbarui akun miliknya sendiri lewat `UserManagementService::updateUser()`, session `idSatker`, `levelSatker`, dan `accesAll` langsung disinkronkan tanpa perlu login ulang.

---

## 4. Matriks Hak Akses Route Web & RESTful API

### A. Web Routes (`routes/web.php`)

| Method & Path | Middleware | Role Diizinkan | Scope Satker Berlaku |
| :--- | :--- | :--- | :--- |
| `GET /` | *(publik)* | Semua *(redirect ke `/dashboard`)* | — |
| `GET /sso/login` | *(publik)* | Guest dengan token HMAC valid | Mengisi session dari payload SSO |
| `GET, POST /login` | `guest:web,sso` | Hanya guest belum login | Mengisi session dari `app_users` |
| `POST /logout` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Menghapus session satker |
| `GET /dashboard` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Sesuai `access_all` / `id_satker` |
| `GET /performance` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Sesuai `access_all` / `id_satker` |
| `GET /top-pensiun` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Sesuai `access_all` / `id_satker` |
| `GET /get-pensiun-detail` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Dikunci ke `effectiveSatkerId()` bila `access_all = false` |
| `GET /prediksi-pensiun` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Sesuai `access_all` / `id_satker` |
| `GET/POST/PUT /pegawai/*` | `auth:web,sso` | `superadmin`, `staff_admin`, `sso` | Tidak memakai scope satker *(lihat Bagian 5)* |
| `GET/POST/PUT/PATCH/DELETE /users/*` | `auth:web,sso`, `superadmin` | **Hanya `superadmin`** (`web`) | Self-protection pada toggle & delete |

### B. RESTful API Routes (`routes/api.php`, prefix `/api/v1`)

| Method & Endpoint | Middleware | Akses Saat Ini | Scope Satker Berlaku |
| :--- | :--- | :--- | :--- |
| `GET /api/v1/profiling` | *(api group — session aktif)* | Terbuka / terautentikasi *(lihat Bagian 5)* | Terkunci jika login `access_all = false`; nasional jika `access_all = true` |
| `GET /api/v1/spatial/markers` | *(api group)* | Terbuka / terautentikasi | Terkunci 1 titik jika `access_all = false` |
| `GET /api/v1/spatial/islands` | *(api group)* | Terbuka / terautentikasi | Terfilter jika `access_all = false` |
| `GET /api/v1/spatial/offices` | *(api group)* | Terbuka / terautentikasi | Terfilter jika `access_all = false` |
| `GET /api/v1/pensiun/top` | *(api group)* | Terbuka / terautentikasi | Terkunci jika `access_all = false` |
| `GET /api/v1/pensiun/detail` | *(api group)* | Terbuka / terautentikasi | Dikunci ke `effectiveSatkerId()` jika `access_all = false` |
| `GET /api/v1/pensiun/list` | *(api group)* | Terbuka / terautentikasi | Terkunci jika `access_all = false` |
| `GET /api/v1/performance` | *(api group)* | Terbuka / terautentikasi | Terkunci jika `access_all = false` |
| `GET /api/v1/satker` | *(api group)* | Terbuka / terautentikasi | `1` satker jika `access_all = false` *(kecuali `?scope=all`)* |
| `GET /api/v1/filters` | *(api group)* | Terbuka / terautentikasi | Mengembalikan `allow_all_satker`, daftar satker & unit sesuai scope |
| `apiResource /api/v1/pegawai` | *(api group)* | Terbuka / terautentikasi | Tidak memakai scope satker |
| `GET/POST/PUT/PATCH/DELETE /api/v1/users/*` | `auth:web,sso`, `superadmin`, `ValidateCsrfToken` | **Hanya `superadmin`** (`web`) + CSRF | Self-protection pada toggle & delete |

---

## 5. Celah & Catatan Teknis Saat Ini

Berdasarkan inspeksi langsung pada kode saat ini, terdapat beberapa hal yang perlu diperhatikan bila aplikasi akan dibawa ke lingkungan produksi:

1. **Endpoint `/api/v1/*` selain `users` belum memiliki `auth:web,sso`:**
   - Pada `routes/api.php`, seluruh endpoint analitik, filter, dan `pegawai` tidak dibungkus `auth:web,sso`. Permintaan HTTP tanpa session cookie (guest) dapat memanggil `/api/v1/profiling`, `/api/v1/performance`, `/api/v1/pensiun/*`, maupun `/api/v1/satker?scope=all` dan memperoleh data agregasi nasional secara langsung (perilaku ini saat ini juga diuji oleh `tests/Feature/ApiEndpointTest.php` tanpa login).
   - Selain itu, pada `SatkerApiController::index()`, parameter `?scope=all` (yang dipakai form Manajemen User) mengembalikan seluruh `tmst_satker` tanpa middleware `superadmin` atau pengecekan `canAccessAllSatker()`.
2. **Route `/pegawai/*` dan `/api/v1/pegawai` belum memakai pembatasan role/satker:**
   - Menu *Kelola Pegawai* sudah tidak ditampilkan di sidebar `layouts/main.blade.php`, tetapi route `/pegawai/*` di `routes/web.php` (masih terbuka untuk semua user login `auth:web,sso`) dan `/api/v1/pegawai` di `routes/api.php` masih terdaftar aktif.
3. **Label Satuan Kerja pada Popover Akun (`resources/views/layouts/main.blade.php`):**
   - Di header/popover akun (baris 72–74), pengecekan masih menggunakan `$activeUser->id_satker` alih-alih `$activeUser->satkerLabel()`. Akibatnya, untuk user yang memilih *"Semua Satuan Kerja"* (`id_satker = null`, `access_all = true`), baris informasi Satuan Kerja di popover akun tidak ditampilkan.

---

## 6. Cakupan Pengujian Otomatis RBAC

Aturan autentikasi, RBAC role, dan penguncian scope satker diuji pada:
- `tests/Feature/AuthLoginTest.php`: Redirect guest ke `/login`, login NIP + password, pengisian session `idSatker`/`levelSatker`/`accesAll`, dan logout.
- `tests/Feature/UserManagementTest.php`: Blokir guest & `staff_admin` / `sso` (`403`) pada `/users/*`, CRUD user oleh `superadmin`, assign opsi `all`, serta proteksi toggle/hapus akun sendiri.
- `tests/Feature/UserApiTest.php`: Blokir guest (`401`) & `staff_admin` (`403`) pada `/api/v1/users/*`, serta CRUD + self-guard via API JSON.
- `tests/Feature/ApiEndpointTest.php`: Pengujian `superadmin` mode semua satker vs `staff_admin` dan `superadmin` mode 1 satker (`access_all = false`) beserta penolakan bypass `?satker=all` dan `?pilihanUnitRingkas=1`.

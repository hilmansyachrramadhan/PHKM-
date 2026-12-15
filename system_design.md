# Desain Sistem & Tech Stack — SIKEP Analytics Platform

Dokumen ini menjelaskan arsitektur perangkat lunak, alur data, pola desain (*design pattern*), serta rincian *tech stack* yang terpasang dan berjalan pada codebase **SIKEP Analytics Platform** saat ini.

---

## 1. Gambaran Umum Arsitektur Sistem

Aplikasi ini dibangun dengan pola **Modular Monolith (Controller – Service – Model)** di atas **Laravel 12 (PHP 8.2+)** dan dilengkapi dua jalur integrasi data:

1. **Jalur Aplikasi Web & RESTful API (Real-Time Operational Serving):**
   - Halaman dirender secara *server-side* melalui **Blade Templates** (`resources/views/`), lalu dihidrasi dan difilter secara dinamis di sisi klien melalui endpoint **RESTful API v1** (`/api/v1/*`) menggunakan `fetch` / AJAX.
   - Seluruh logika bisnis dan kueri kepegawaian dipisahkan ke lapisan **Service** (`app/Services/`) dan **Helper** (`app/Helpers/QueryHelper.php`), bukan di controller maupun view.
   - Data kepegawaian SIKEP dibaca dari koneksi `mysql_eksternal` (`data_sikep_final`), sedangkan session, cache, queue, dan CRUD `pegawais` menggunakan koneksi default `mysql` (`db_dinas_digital`).
2. **Jalur Medallion Data Engineering Pipeline (Batch ETL):**
   - Dipicu oleh perintah Artisan `php artisan data:pipeline-run` (`app/Console/Commands/RunDataPipeline.php`) yang mengeksekusi tiga skrip Python berurutan (**Bronze → Silver → Gold**) di `database/pipelines/`, lalu memanggil `Cache::flush()`.

---

## 2. Diagram Arsitektur Sistem

```mermaid
flowchart TD
    Browser["Browser Client (Blade UI, Tailwind, Chart.js, Leaflet 1.9.4, Fetch API)"]

    subgraph HttpLayer["HTTP Kernel & Routing (bootstrap/app.php)"]
        WebRoutes["Web Routes (routes/web.php)"]
        ApiRoutes["RESTful API v1 (routes/api.php + Session Cookies)"]
        AuthMw["Middleware: auth:web,sso & superadmin (EnsureSuperadmin)"]
    end

    subgraph Controllers["Controllers Layer"]
        WebCtrl["Web Controllers (Dashboard, Pensiun, UserManagement, Pegawai, Auth, SSO)"]
        ApiCtrl["API Controllers (DashboardApi, PerformanceApi, PensiunApi, SatkerApi, UserApi, PegawaiApi)"]
    end

    subgraph Services["Service & Helper Layer"]
        SatkerSvc["SatkerService & FilterableSatkerAccess (Scope & RBAC Data)"]
        DomainSvc["ProfilingService, SpatialService, SkpService, PensiunService"]
        UserSvc["UserManagementService"]
        Helper["QueryHelper (applyWhereBySatker & applyWhereByTingkatPeradilan)"]
    end

    subgraph DataLayer["Dual MySQL Storage (.env & config/database.php)"]
        DbExt["mysql_eksternal: data_sikep_final (app_users, tmst_*, tref_*, trans_*)"]
        DbLocal["mysql: db_dinas_digital (sessions, cache, jobs, pegawais, users, dim_*, fact_*, gold_*)"]
    end

    subgraph Pipeline["Medallion ETL Pipeline (Artisan + Python)"]
        ArtisanCmd["RunDataPipeline (php artisan data:pipeline-run)"]
        Bronze["ingest_bronze.py (CSV + MD5 -> ingestion_logs)"]
        Silver["ingest_silver.py (Quality + Quarantine -> dim_* & fact_sikep_transaksi)"]
        Gold["aggregate_gold.py (Pre-Aggregate -> gold_dashboard_summary & gold_performance_summary)"]
    end

    Browser -->|"HTTP SSR Request"| WebRoutes
    Browser -->|"JSON Fetch + Session Cookie"| ApiRoutes
    WebRoutes --> AuthMw --> WebCtrl
    ApiRoutes --> ApiCtrl
    WebCtrl --> SatkerSvc
    WebCtrl --> DomainSvc
    WebCtrl --> UserSvc
    ApiCtrl --> SatkerSvc
    ApiCtrl --> DomainSvc
    ApiCtrl --> UserSvc
    DomainSvc --> Helper
    SatkerSvc --> DbExt
    DomainSvc --> DbExt
    UserSvc --> DbExt
    WebCtrl -->|"sessions / pegawais"| DbLocal
    ApiCtrl -->|"pegawais / session"| DbLocal
    ArtisanCmd --> Bronze --> Silver --> Gold
    Bronze --> DbLocal
    Silver --> DbExt
    Silver --> DbLocal
    Gold --> DbLocal
```

---

## 3. Alur Autentikasi, RBAC Scope, & Hybrid Hydration

```mermaid
sequenceDiagram
    actor Admin as Admin / Pegawai
    participant UI as Browser (Blade + JS)
    participant Auth as LoginController / SSOController
    participant Session as MySQL sessions (db_dinas_digital)
    participant API as RESTful API (/api/v1/*)
    participant Svc as SatkerService & Domain Services
    participant DB as data_sikep_final (mysql_eksternal)

    alt Login Web (NIP & Password)
        Admin->>Auth: POST /login (nip, password)
        Auth->>DB: Cek AppUser (is_active = true)
        DB-->>Auth: Data user + id_satker + level_satker + access_all
    else Login SSO
        Admin->>Auth: GET /sso/login?data=...&sig=...
        Auth->>Auth: Verifikasi HMAC SHA-256 (KEY_LARAVEL_DSS) & TTL 3600s
        Auth->>DB: Ambil User dari tmst_pegawai
    end

    Auth->>Session: Simpan idSatker, levelSatker, accesAll
    Auth-->>UI: Redirect ke /dashboard

    UI->>UI: Render awal HTML + data SSR
    UI->>API: GET /api/v1/filters (dengan session cookie)
    API->>Svc: SatkerService::canAccessAllSatker() & getListSatker()
    Svc->>DB: Query tmst_satker (semua satker atau 1 satker)
    API-->>UI: JSON {allow_all_satker, satkers, pilihan_unit, tahun_skp}

    UI->>API: GET /api/v1/profiling & /api/v1/spatial/markers?satker=...
    API->>Svc: resolveSatkerFilter() & resolveUnitScope()
    Svc->>DB: Query tmst_pegawai, tmst_satker, trans_riwayat_*
    API-->>UI: JSON agregasi demografi & koordinat peta Leaflet
```

---

## 4. Tech Stack Lengkap

Seluruh versi dan komponen di bawah tercatat langsung pada [`composer.json`](file:///Users/hilmansyachrramadhan/Downloads/Capstone-Update-main/composer.json), [`package.json`](file:///Users/hilmansyachrramadhan/Downloads/Capstone-Update-main/package.json), [`vite.config.js`](file:///Users/hilmansyachrramadhan/Downloads/Capstone-Update-main/vite.config.js), [`database/pipelines/requirements.txt`](file:///Users/hilmansyachrramadhan/Downloads/Capstone-Update-main/database/pipelines/requirements.txt), [`.env`](file:///Users/hilmansyachrramadhan/Downloads/Capstone-Update-main/.env), dan file view di `resources/views/`.

### A. Backend & Autentikasi
| Teknologi / Paket | Versi / Konfigurasi | Peran dalam Sistem |
| :--- | :--- | :--- |
| **PHP** | `^8.2` | Bahasa pemrograman server-side utama |
| **Laravel Framework** | `^12.0` | Framework MVC, Routing, Validation, Middleware, Eloquent, Query Builder |
| **Laravel Tinker** | `^2.10.1` | REPL CLI untuk inspeksi query, model, dan pengujian cepat |
| **Laravel Auth (Dual Guard)** | `web` (`AppUser`) & `sso` (`User`) | Autentikasi NIP/Password lokal & token HMAC SHA-256 SSO (`KEY_LARAVEL_DSS`) |
| **RBAC Middleware** | `EnsureSuperadmin` (`superadmin`) | Pembatasan fitur Manajemen User (`/users/*` dan `/api/v1/users/*`) |

### B. Frontend, Styling, & Visualisasi Data
| Teknologi / Paket | Versi / Sumber | Peran dalam Sistem |
| :--- | :--- | :--- |
| **Laravel Blade** | Bawaan Laravel `^12.0` | Template engine SSR (`layouts/main.blade.php`, `layouts/auth.blade.php`, halaman modul) |
| **Tailwind CSS** | `@tailwindcss/vite` `^4.0.0` + CDN (`cdn.tailwindcss.com`) | Utilitas styling UI responsif (sidebar collapsible, card, modal, form) |
| **Vite & Laravel Vite Plugin** | `vite` `^7.0.7`, `laravel-vite-plugin` `^2.0.0` | Bundler aset (`resources/css/app.css`, `resources/js/app.js`) |
| **JavaScript (Vanilla Fetch API)** | Native Browser | Komunikasi asinkron ke RESTful API v1 (`/api/v1/*`) & manipulasi DOM filter |
| **Axios** | `^1.11.0` | HTTP client pada bundle JS (`package.json`) |
| **jQuery** | `3.6.0` & `3.7.1` (CDN) | Handler event form/filter & modal AJAX di Dashboard, SKP, dan Pensiun |
| **Chart.js & DataLabels Plugin** | `chart.js` + `chartjs-plugin-datalabels@2.2.0` (CDN) | Grafik demografi pegawai, SKP 4 tahun, blok pulau, lokasi, dan jabatan pensiun |
| **Leaflet & OpenStreetMap HOT** | `leaflet@1.9.4` (CDN) + Tile `openstreetmap.fr/hot` | Peta interaktif GIS sebaran satuan kerja & jumlah pegawai |
| **Google Fonts & Icons** | `Plus Jakarta Sans`, `Playfair Display`, `Raleway`, `Red Hat Mono`, `Material Symbols Outlined` | Tipografi antarmuka dashboard, halaman login, dan ikon |

### C. Database, Session, Cache, & Queue Infrastructure
| Komponen | Konfigurasi Aktual (`.env` & `config/database.php`) | Fungsi |
| :--- | :--- | :--- |
| **MySQL (Koneksi `mysql`)** | `127.0.0.1:3306` → `db_dinas_digital` | Menyimpan `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `users`, `pegawais`, serta tabel Medallion Pipeline (`dim_*`, `fact_*`, `gold_*`, `ingestion_logs`, `quarantine_logs`) |
| **MySQL (Koneksi `mysql_eksternal`)** | `127.0.0.1:3306` → `data_sikep_final` | Menyimpan `app_users` (RBAC/login) serta data SIKEP (`tmst_*`, `tref_*`, `trans_*`) |
| **Session Driver** | `SESSION_DRIVER=database` (`SESSION_LIFETIME=120`) | Menyimpan session login termasuk state `idSatker`, `levelSatker`, `accesAll` dan dibagi ke route `/api/v1/*` |
| **Cache Store** | `CACHE_STORE=database` | Penyimpanan cache aplikasi (di-flush otomatis oleh `RunDataPipeline`) |
| **Queue Connection** | `QUEUE_CONNECTION=database` | Backend antrean job (`jobs`, `job_batches`, `failed_jobs`) |

### D. Medallion Data Pipeline (Python ETL)
| Teknologi / Paket (`requirements.txt`) | Versi Minimum | Peran dalam Pipeline (`database/pipelines/`) |
| :--- | :--- | :--- |
| **Polars** | `>=0.20.0` | Pemrosesan data tabular performa tinggi |
| **PyArrow** | `>=15.0.0` | Dukungan format kolom / interoperabilitas data |
| **DuckDB** | `>=0.10.0` | Mesin analitik in-process untuk transformasi/pengujian ETL |
| **SQLAlchemy** | `>=2.0.0` | Abstraksi koneksi database Python (`db_connection.py`) |
| **PyMySQL** | `>=1.1.0` | Driver MySQL murni Python untuk eksekusi query Bronze, Silver, Gold |
| **python-dotenv** | `>=1.0.0` | Membaca konfigurasi koneksi database dari file `.env` root proyek |

### E. Testing, Orchestration, & Developer Tooling
| Paket / Skrip | Versi / Sumber | Fungsi |
| :--- | :--- | :--- |
| **PHPUnit** | `^11.5.50` | Feature & Unit test suite (`tests/Feature/*`, `tests/Unit/*`) |
| **Mockery & FakerPHP** | `^1.6` & `^1.23` | Mocking dan generator data uji |
| **Laravel Pint** | `^1.29` | Formatter gaya kode PHP PSR/Laravel |
| **Laravel Pail** | `^1.2.2` | Streaming log aplikasi real-time via CLI |
| **Laravel Sail** | `^1.41` | Lingkungan kontainer Docker opsional untuk pengembangan lokal |
| **Collision** | `^8.6` | Pelaporan error & test CLI yang terstruktur |
| **Concurrently** | `^9.0.1` | Menjalankan Laravel server & Vite serentak (`composer dev` dan `./run.sh`) |

---

## 5. Struktur Direktori Inti

- **`app/Http/Controllers/` & `app/Http/Controllers/Api/`:** Pemisahan controller SSR Web (`DashboardController`, `PensiunController`, `UserManagementController`, `PegawaiController`, `Auth\LoginController`, `SSOController`) dan controller JSON RESTful API v1 (`DashboardApiController`, `PerformanceApiController`, `PensiunApiController`, `SatkerApiController`, `UserApiController`, `PegawaiApiController`).
- **`app/Http/Middleware/`:** Middleware khusus (`EnsureSuperadmin`).
- **`app/Services/` & `app/Helpers/`:** Enkapsulasi query domain dan resolusi scope satker (`SatkerService`, `ProfilingService`, `SpatialService`, `SkpService`, `PensiunService`, `UserManagementService`, `QueryHelper`).
- **`app/Traits/` & `app/Models/`:** Scope akses satker (`FilterableSatkerAccess`) dan 8 model Eloquent (`AppUser`, `User`, `Satker`, `Pegawai`, `DimPegawai`, `DimUnitKerja`, `FactSikepTransaksi`, `GoldDashboardSummary`).
- **`app/Console/Commands/` & `database/pipelines/`:** Orkestrasi ETL Medallion (`RunDataPipeline` `data:pipeline-run`), benchmarking (`BenchmarkPerformance` `app:benchmark`), serta skrip Python (`ingest_bronze.py`, `ingest_silver.py`, `aggregate_gold.py`, `ingest_sikep.py`, `db_connection.py`).
- **`resources/views/` & `routes/`:** Tampilan Blade responsif serta definisi route di `routes/web.php` dan `routes/api.php`.

---

## 6. Catatan Teknis & Trade-Off Arsitektur Saat Ini

1. **Hybrid Styling/Script CDN vs Vite:** Meskipun Vite (`vite.config.js`) dan `@tailwindcss/vite` terpasang di `package.json`, layout utama (`layouts/main.blade.php`, `layouts/auth.blade.php`, `auth/login.blade.php`) serta view chart/peta saat ini masih memuat Tailwind CSS, Chart.js, Leaflet, dan jQuery langsung lewat CDN eksternal.
2. **Pemisahan Dual Database (`mysql` vs `mysql_eksternal`):** Data SIKEP tetap terisolasi di `data_sikep_final`, namun tabel `app_users` ikut disimpan di `mysql_eksternal` sehingga transaksi `sessions` (di `db_dinas_digital`) dan query relasi user terjadi lintas koneksi tanpa constraint FK fisik lintas database.
3. **Kesiapan Integrasi Tabel Gold Pipeline:** Skrip ETL Medallion (`dim_*`, `fact_sikep_transaksi`, `gold_dashboard_summary`, `gold_performance_summary`) beserta model Eloquent-nya sudah tersedia, tetapi endpoint Web & API dashboard saat ini masih melakukan agregasi langsung ke tabel transaksional `tmst_*` dan `trans_*` di `mysql_eksternal` (dan skrip Python `ingest_silver.py` / `aggregate_gold.py` masih menuliskan prefix skema `sikep_data.*`).

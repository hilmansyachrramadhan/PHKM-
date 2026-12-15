# ERD dari Kode Backend (`erd_backend.md`)

Dokumen ini menggambarkan **Entity Relationship Diagram (ERD)** persis sebagaimana diimplementasikan dalam kode backend Laravel saat ini (`config/database.php`, `database/migrations/`, `app/Models/`, `app/Services/`, `app/Http/Controllers/`, dan `app/Console/Commands/`).

Pada konfigurasi backend saat ini (`.env` & `config/database.php`), aplikasi menggunakan **2 koneksi database terpisah**:
1. **Koneksi `mysql`** (`DB_DATABASE=db_dinas_digital`) — database utama Laravel (sistem session/cache/queue, CRUD `pegawais`, serta tabel Medallion Pipeline `dim_*`, `fact_*`, `gold_*`).
2. **Koneksi `mysql_eksternal`** (`DB_EXT_DATABASE=data_sikep_final`) — database autentikasi admin (`app_users`) dan data kepegawaian SIKEP yang di-query oleh seluruh Service & Model eksternal.

---

## 1. ERD Koneksi `mysql` (`db_dinas_digital`)

Seluruh tabel di bawah dibuat oleh migrasi default Laravel (`0001_01_01_*`, `2026_03_13_*`, `2026_10_*`) pada koneksi default `mysql`.

```mermaid
erDiagram
    dim_pegawai ||--o{ fact_sikep_transaksi : "hasMany (nip -> nip)"
    dim_unit_kerja ||--o{ fact_sikep_transaksi : "hasMany (id -> kode_unit)"
    dim_unit_kerja ||--o| gold_dashboard_summary : "hasOne (id -> kode_unit)"
    dim_unit_kerja ||--o{ gold_performance_summary : "logical FK (id -> kode_unit)"
    users ||--o{ password_reset_tokens : "email"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    password_reset_tokens {
        varchar email PK
        varchar token
        timestamp created_at
    }

    sessions {
        varchar id PK
        bigint user_id "index"
        varchar ip_address
        text user_agent
        longtext payload "Menyimpan idSatker, levelSatker, accesAll"
        integer last_activity "index"
    }

    cache {
        varchar key PK
        mediumtext value
        integer expiration "index"
    }

    cache_locks {
        varchar key PK
        varchar owner
        integer expiration "index"
    }

    jobs {
        bigint id PK
        varchar queue
        longtext payload
        tinyint attempts
        integer reserved_at
        integer available_at
        integer created_at
    }

    job_batches {
        varchar id PK
        varchar name
        integer total_jobs
        integer pending_jobs
        integer failed_jobs
        longtext failed_job_ids
        mediumtext options
        integer cancelled_at
        integer created_at
        integer finished_at
    }

    failed_jobs {
        bigint id PK
        varchar uuid UK
        text connection
        text queue
        longtext payload
        longtext exception
        timestamp failed_at
    }

    pegawais {
        bigint id PK "Model: Pegawai"
        varchar nama
        varchar nip UK
        varchar jabatan
        enum status "Aktif | Cuti | Non-Aktif"
        timestamp created_at
        timestamp updated_at
    }

    ingestion_logs {
        bigint id PK
        varchar file_name "index"
        varchar file_hash "MD5 32 char"
        enum status "PENDING | PROCESSING | SUCCESS | FAILED"
        integer row_count
        text error_message
        timestamp processed_at
        timestamp created_at
        timestamp updated_at
    }

    quarantine_logs {
        bigint id PK
        varchar file_name "index"
        json raw_payload
        varchar reason "index"
        timestamp created_at
        timestamp updated_at
    }

    dim_jabatan {
        varchar id PK
        varchar nama_jabatan
        timestamp created_at
        timestamp updated_at
    }

    dim_unit_kerja {
        varchar id PK "Model: DimUnitKerja"
        varchar nama_unit
        varchar kode_satker
        varchar id_pulau
        varchar blok_pulau
        varchar id_lokasi
        varchar nama_lokasi
        varchar id_banding "index"
        varchar nama_banding
        varchar id_banding_lingkungan_peradilan "index"
        decimal latitude
        decimal longitude
        timestamp created_at
        timestamp updated_at
    }

    dim_pegawai {
        varchar nip PK "Model: DimPegawai"
        varchar id_pegawai "index"
        varchar nama
        varchar jenis_kelamin
        date tanggal_lahir
        varchar kode_golongan "index"
        varchar id_jabatan
        varchar nama_jabatan
        varchar is_jabatan_teknis "index"
        varchar id_tingkat_pendidikan
        varchar nama_pendidikan
        integer urutan_pendidikan
        varchar jenis_pegawai
        integer status_pegawai "index"
        varchar kode_unit "index"
        integer thn_masa_kerja
        text kegemaran_hobi
        text ciri_khusus
        varchar nik
        timestamp created_at
        timestamp updated_at
    }

    fact_sikep_transaksi {
        bigint id PK "Model: FactSikepTransaksi"
        varchar nip FK "uniq_nip_unit"
        varchar kode_unit FK "uniq_nip_unit"
        decimal skor_kinerja
        varchar golongan
        enum sumber_data "HRIS_BATCH | WEB_CRUD"
        timestamp created_at
        timestamp updated_at
    }

    gold_dashboard_summary {
        varchar kode_unit PK "Model: GoldDashboardSummary"
        integer total_pegawai
        decimal avg_skor_kinerja
        timestamp last_calculated_at
        timestamp created_at
        timestamp updated_at
    }

    gold_performance_summary {
        bigint id PK
        integer tahun_skp "index"
        varchar kode_unit FK "index"
        varchar predikat_kinerja
        varchar rating_hasil
        varchar rating_perilaku
        integer total
        timestamp created_at
        timestamp updated_at
    }
```

---

## 2. ERD Koneksi `mysql_eksternal` (`data_sikep_final`)

Seluruh entitas di bawah berada di koneksi `mysql_eksternal`. Tabel `app_users` dimigrasi oleh backend (`2026_12_12_000001_create_app_users_table.php`), sedangkan tabel `tmst_*`, `tref_*`, dan `trans_*` adalah skema SIKEP yang di-query langsung oleh Model & Service backend (hanya kolom yang dipakai kode backend yang dicantumkan).

```mermaid
erDiagram
    tmst_satker ||--o{ tmst_satker : "IdBanding / ParentIdSatker"
    tmst_satker ||--o{ app_users : "belongsTo (id_satker -> IdSatker)"
    tmst_satker ||--o{ tmst_struktur_organisasi : "JOIN (IdSatker)"
    tref_lokasi ||--o{ tmst_struktur_organisasi : "JOIN (LokasiStrukturOrganisasi -> IdLokasi)"

    tmst_struktur_organisasi ||--o{ tmst_pegawai : "JOIN (IdStrukturOrganisasi -> IdRefStrukturOrganisasi)"
    tref_jabatan ||--o{ tmst_pegawai : "JOIN (IdJabatan -> IdNamaJabatan)"
    tref_kelompok_jabatan ||--o{ tref_jabatan : "JOIN (IdKelompokJabatan)"
    tref_jenis_pegawai ||--o{ tmst_pegawai : "JOIN (JenisPegawai -> IdJenisPegawai)"
    tref_status_pegawai ||--o{ tmst_pegawai : "JOIN (StatusPegawai -> IdStatusPegawai)"
    tref_golongan_ruang ||--o{ tmst_pegawai : "JOIN (KodeGolonganRuang -> IdGolonganRuang)"
    tref_tingkat_pendidikan ||--o{ tmst_pegawai : "JOIN (IdTingkatPendidikan -> IdRefTingkatPendidikan)"

    tmst_pegawai ||--o{ trans_riwayat_jabatan : "JOIN (IdPegawai)"
    tmst_pegawai ||--o{ trans_riwayat_skp : "JOIN (IdPegawai)"

    app_users {
        bigint id PK "Model: AppUser"
        varchar nip UK
        varchar nama
        varchar role "superadmin | staff_admin"
        varchar password
        bigint id_satker FK "nullable = Semua Satker"
        tinyint level_satker
        boolean access_all
        boolean is_active
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    tmst_satker {
        text IdSatker PK "Model: Satker"
        text ParentIdSatker
        text LevelSatker
        text KodeSatker
        text NamaSatker
        text IdPulau
        text latitude_dec
        text longitude_dec
        text IdBanding FK
        text IdBandingLingkunganPeradilan
    }

    tmst_struktur_organisasi {
        text IdRefStrukturOrganisasi PK
        text IdSatker FK
        text LokasiStrukturOrganisasi FK
    }

    tref_lokasi {
        text IdLokasi PK
        text NamaLokasi
    }

    tmst_pegawai {
        text IdPegawai PK "Model: User (SSO)"
        text NIPBaru
        text NIK
        text NamaLengkap
        text JenisKelamin
        text TanggalLahir
        text KodeGolonganRuang FK
        text StatusPegawai FK
        text JenisPegawai FK
        text IdJabatan FK
        text IdStrukturOrganisasi FK
        text IdTingkatPendidikan FK
        text KegemaranHobi
        text CiriKhusus
    }

    tref_jabatan {
        text IdNamaJabatan PK
        text NamaJabatan
        text UsiaPensiunJabatan
        text IsJabatanTeknis
        text IdKelompokJabatan FK
    }

    tref_kelompok_jabatan {
        text IdKelompokJabatan PK
        text NamaKelompokJabatan
    }

    tref_jenis_pegawai {
        text IdJenisPegawai PK
        text NamaJenisPegawai
    }

    tref_status_pegawai {
        text IdStatusPegawai PK
        text StatusPegawai
    }

    tref_golongan_ruang {
        text IdGolonganRuang PK
        text KodeGolonganRuang
    }

    tref_tingkat_pendidikan {
        text IdRefTingkatPendidikan PK
        text NamaTingkatPendidikan
        text UrutanTingkatPendidikan
    }

    trans_riwayat_jabatan {
        text IdPegawai FK
        text TMTJabatanMulai
    }

    trans_riwayat_skp {
        text IdPegawai FK
        text TahunSKP
        text PredikatKinerjaPegawai
        text RatingHasilKerja
        text RatingPerilakuKerja
    }
```

---

## 3. Pemetaan Kode Backend (`Model / Service / Controller / Command -> Tabel`)

### A. Eloquent Models (`app/Models/`)

| Model | Koneksi | Tabel | Primary Key | Relasi di Kode |
| :--- | :--- | :--- | :--- | :--- |
| `AppUser` | `mysql_eksternal` | `app_users` | `id` | `belongsTo(Satker, 'id_satker', 'IdSatker')` |
| `User` *(SSO)* | `mysql_eksternal` | `tmst_pegawai` | `IdPegawai` *(string)* | `—` |
| `Satker` | `mysql_eksternal` | `tmst_satker` | `IdSatker` *(non-incrementing)* | Memakai `FilterableSatkerAccess` (`scopeFilterSatker`) |
| `Pegawai` | `mysql` | `pegawais` | `id` | `—` |
| `DimPegawai` | `mysql` | `dim_pegawai` | `nip` *(string)* | `hasMany(FactSikepTransaksi, 'nip', 'nip')` |
| `DimUnitKerja` | `mysql` | `dim_unit_kerja` | `id` *(string)* | `hasMany(FactSikepTransaksi)`, `hasOne(GoldDashboardSummary)` |
| `FactSikepTransaksi` | `mysql` | `fact_sikep_transaksi` | `id` | `belongsTo(DimPegawai)`, `belongsTo(DimUnitKerja)` |
| `GoldDashboardSummary` | `mysql` | `gold_dashboard_summary` | `kode_unit` *(string)* | `belongsTo(DimUnitKerja, 'kode_unit', 'id')` |

### B. Services & Query Builder (`app/Services/`)

| Service | Koneksi | Tabel / Model yang Diakses | Dipakai Oleh Controller |
| :--- | :--- | :--- | :--- |
| `UserManagementService` | `mysql_eksternal` | `AppUser` (`app_users`), `Satker` (`tmst_satker`) | `UserManagementController`, `Api\UserApiController` |
| `SatkerService` | `mysql_eksternal` | `Satker` (`tmst_satker`) | `DashboardController`, `PensiunController`, `Api\DashboardApiController`, `Api\PerformanceApiController`, `Api\PensiunApiController`, `Api\SatkerApiController` |
| `ProfilingService` | `mysql_eksternal` | `tmst_pegawai`, `tmst_struktur_organisasi`, `tmst_satker`, `tref_jenis_pegawai`, `tref_status_pegawai`, `tref_jabatan`, `tref_golongan_ruang`, `tref_tingkat_pendidikan`, `trans_riwayat_jabatan` | `DashboardController`, `Api\DashboardApiController` |
| `SpatialService` | `mysql_eksternal` | `tmst_pegawai`, `tmst_struktur_organisasi`, `tmst_satker`, `tref_lokasi` | `DashboardController`, `Api\DashboardApiController` |
| `SkpService` | `mysql_eksternal` | `trans_riwayat_skp`, `tmst_pegawai`, `tmst_struktur_organisasi`, `tmst_satker` | `DashboardController`, `Api\PerformanceApiController` |
| `PensiunService` | `mysql_eksternal` | `tmst_pegawai`, `tref_jabatan`, `tref_kelompok_jabatan`, `tmst_struktur_organisasi`, `tmst_satker` | `PensiunController`, `Api\PensiunApiController` |

### C. Auth Controllers, CRUD Pegawai, & Artisan Commands

| Komponen | Koneksi | Tabel / Model yang Diakses |
| :--- | :--- | :--- |
| `Auth\LoginController` | `mysql_eksternal` + `mysql` | Autentikasi `AppUser` (`app_users`) dan menulis konteks satker ke session (`sessions`) |
| `SSOController` | `mysql_eksternal` + `mysql` | Autentikasi `User` (`tmst_pegawai`) dan menulis konteks satker ke session (`sessions`) |
| `PegawaiController` & `Api\PegawaiApiController` | `mysql` | `Pegawai` (`pegawais`) |
| `Console\Commands\RunDataPipeline` (`data:pipeline-run`) | `mysql` + `mysql_eksternal` *(via Python scripts di `database/pipelines/`)* | `ingestion_logs`, `quarantine_logs`, `dim_jabatan`, `dim_unit_kerja`, `dim_pegawai`, `fact_sikep_transaksi`, `gold_dashboard_summary`, `gold_performance_summary` |
| `Console\Commands\BenchmarkPerformance` (`app:benchmark`) | `mysql` + `mysql_eksternal` | Memanggil `DashboardController` & `PensiunController` serta mengecek `DB::table('dim_pegawai')->exists()` |

### D. Catatan Arsitektur Backend Saat Ini
1. **Lintas Koneksi (`AppUser` & `sessions`):** `sessions` berada di koneksi default `mysql` (`db_dinas_digital`), sedangkan `AppUser` dan `User` (SSO) berada di `mysql_eksternal` (`data_sikep_final`). Laravel menyimpan `user_id` di `sessions` secara logis tanpa constraint FK lintas database.
2. **Model Pipeline Belum Dipakai Controller Web/API:** Empat model Star Schema (`DimPegawai`, `DimUnitKerja`, `FactSikepTransaksi`, `GoldDashboardSummary`) sudah didefinisikan dan dimigrasi di koneksi `mysql`, tetapi controller web dan API dashboard saat ini masih membaca langsung ke `mysql_eksternal` melalui `ProfilingService`, `SpatialService`, `SkpService`, dan `PensiunService`.

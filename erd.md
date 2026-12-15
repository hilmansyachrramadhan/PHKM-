# Entity Relationship Diagram (ERD) — Single Database SIKEP Analytics

Dokumen ini memodelkan **ERD dalam arsitektur Single Database** (seluruh tabel autentikasi/RBAC, aplikasi, domain SIKEP — Profiling, Spasial, BUP/Pensiun, SKP — serta tabel Medallion Pipeline berada dalam **1 database lokal yang sama**).

> **Catatan Konsolidasi Single-DB vs Kondisi Multi-DB Saat Ini:**
> - Pada konfigurasi `.env` dan `config/database.php` saat ini, tabel masih terbagi di `mysql` (`db_dinas_digital`: `sessions`, `users`, `pegawais`, tabel pipeline `dim_*`/`fact_*`/`gold_*`) dan `mysql_eksternal` (`data_sikep_final`: `app_users`, `tmst_*`, `tref_*`, `trans_*`).
> - Pada tabel fisik `data_sikep_final`, kolom bertipe `text` dan belum memiliki constraint Foreign Key (`FK`) level database. Dalam model **Single Database**, seluruh entitas tersebut digabung ke 1 schema sehingga seluruh relasi di bawah dapat memakai Foreign Key & SQL `JOIN` langsung.

---

## 1. ERD Utama: Autentikasi, RBAC, Spasial, Profiling, BUP/Pensiun, & SKP

```mermaid
erDiagram
    tmst_satker ||--o{ tmst_satker : "ParentIdSatker / IdBanding"
    tmst_satker ||--o{ app_users : "id_satker (nullable jika Semua Satker)"
    tmst_satker ||--o{ tmst_struktur_organisasi : "IdSatker"
    tref_lokasi ||--o{ tmst_struktur_organisasi : "LokasiStrukturOrganisasi"

    tmst_struktur_organisasi ||--o{ tmst_pegawai : "IdStrukturOrganisasi"
    tref_jabatan ||--o{ tmst_pegawai : "IdJabatan"
    tref_kelompok_jabatan ||--o{ tref_jabatan : "IdKelompokJabatan"
    tref_jenis_pegawai ||--o{ tmst_pegawai : "JenisPegawai"
    tref_status_pegawai ||--o{ tmst_pegawai : "StatusPegawai"
    tref_golongan_ruang ||--o{ tmst_pegawai : "KodeGolonganRuang"
    tref_tingkat_pendidikan ||--o{ tmst_pegawai : "IdTingkatPendidikan"

    tmst_pegawai ||--o{ trans_riwayat_jabatan : "IdPegawai"
    tmst_struktur_organisasi ||--o{ trans_riwayat_jabatan : "IdStrukturOrganisasi"
    tref_jabatan ||--o{ trans_riwayat_jabatan : "IdNamaJabatan"

    tmst_pegawai ||--o{ trans_riwayat_skp : "IdPegawai"
    app_users ||--o{ sessions : "user_id (web)"
    tmst_pegawai ||--o{ sessions : "user_id (sso)"
    users ||--o{ password_reset_tokens : "email"

    app_users {
        bigint id PK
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

    sessions {
        varchar id PK
        bigint user_id FK "nullable"
        varchar ip_address
        text user_agent
        longtext payload "idSatker, levelSatker, accesAll"
        integer last_activity
    }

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

    pegawais {
        bigint id PK
        varchar nama
        varchar nip UK
        varchar jabatan
        enum status "Aktif | Cuti | Non-Aktif"
        timestamp created_at
        timestamp updated_at
    }

    tmst_satker {
        text IdSatker PK
        text ParentIdSatker FK
        text IdBanding FK
        text LevelSatker
        text KodeSatker
        text NamaSatker
        text IdPulau
        text IdPropinsiSatker
        text IdKabupatenSatker
        text IdBandingLingkunganPeradilan
        text latitude_dec
        text longitude_dec
        text LatitudeDec
        text LongitudeDec
        text IsAktif
    }

    tref_lokasi {
        text IdLokasi PK
        text NamaLokasi "Pusat / Kantor Wilayah"
    }

    tmst_struktur_organisasi {
        text IdRefStrukturOrganisasi PK
        text NamaStrukturOrganisasi
        text IdSatker FK
        text LokasiStrukturOrganisasi FK
    }

    tmst_pegawai {
        text IdPegawai PK
        text NIPBaru
        text NIPLama
        text NIK
        text NamaLengkap
        text JenisKelamin
        text TanggalLahir "Basis hitung Umur, Generasi, & BUP"
        text KodeGolonganRuang FK
        text StatusPegawai FK
        text JenisPegawai FK
        text IdJabatan FK
        text IdStrukturOrganisasi FK
        text IdTingkatPendidikan FK
        text KegemaranHobi
        text CiriKhusus
        text FotoPegawai
        text MasaKerja
    }

    tref_kelompok_jabatan {
        text IdKelompokJabatan PK
        text NamaKelompokJabatan
    }

    tref_jabatan {
        text IdNamaJabatan PK
        text NamaJabatan
        text UsiaPensiunJabatan "Basis hitung BUP / Pensiun"
        text isJabatanTeknis "Y | N"
        text IdKelompokJabatan FK
    }

    tref_jenis_pegawai {
        text IdJenisPegawai PK
        text NamaJenisPegawai "PNS, PPPK, TNI, POLRI"
    }

    tref_status_pegawai {
        text IdStatusPegawai PK
        text isPegawaiActive
        text StatusPegawai
    }

    tref_golongan_ruang {
        text IdGolonganRuang PK
        text KodeGolonganRuang
        text NamaGolongan
        text NamaPangkatHakim
        text UrutanGolonganRuang
    }

    tref_tingkat_pendidikan {
        text IdRefTingkatPendidikan PK
        text NamaTingkatPendidikan
        text UrutanTingkatPendidikan
    }

    trans_riwayat_jabatan {
        text IdRiwayatJabatanPegawai PK
        text IdPegawai FK
        text IdJabatan
        text IdNamaJabatan FK
        text TMTJabatanMulai "Basis hitung Masa Kerja"
        text TMTJabatanSelesai
        text NomorSK
        text TanggalSK
        text IdStrukturOrganisasi FK
    }

    trans_riwayat_skp {
        text IdRiwayatSKP PK
        text IdPegawai FK
        text TahunSKP "2022 - 2025"
        text PredikatKinerjaPegawai
        text RatingHasilKerja
        text RatingPerilakuKerja
        text NilaiSKP
        text NilaiKinerjaPegawai
    }
```

---

## 2. ERD Tambahan: Medallion Pipeline (`Bronze -> Silver -> Gold`)

Selain tabel operasional di atas, codebase memiliki skema **Star Schema & Pre-Aggregation** (dijalankan melalui `php artisan data:pipeline-run` di `database/pipelines/`) yang juga berada dalam **Single Database** yang sama:

```mermaid
erDiagram
    dim_pegawai ||--o{ fact_sikep_transaksi : "nip"
    dim_unit_kerja ||--o{ fact_sikep_transaksi : "kode_unit"
    dim_unit_kerja ||--o| gold_dashboard_summary : "kode_unit"
    dim_unit_kerja ||--o{ gold_performance_summary : "kode_unit"

    ingestion_logs {
        bigint id PK
        varchar file_name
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
        varchar file_name
        json raw_payload
        varchar reason "Anomali kualitas data"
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
        varchar id PK "IdSatker"
        varchar nama_unit
        varchar kode_satker
        varchar id_pulau
        varchar blok_pulau
        varchar id_lokasi
        varchar nama_lokasi
        varchar id_banding
        varchar nama_banding
        varchar id_banding_lingkungan_peradilan
        decimal latitude
        decimal longitude
        timestamp created_at
        timestamp updated_at
    }

    dim_pegawai {
        varchar nip PK
        varchar id_pegawai
        varchar nama
        varchar jenis_kelamin
        date tanggal_lahir
        varchar kode_golongan
        varchar id_jabatan
        varchar nama_jabatan
        varchar is_jabatan_teknis
        varchar id_tingkat_pendidikan
        varchar nama_pendidikan
        integer urutan_pendidikan
        varchar jenis_pegawai
        integer status_pegawai
        varchar kode_unit
        integer thn_masa_kerja
        text kegemaran_hobi
        text ciri_khusus
        varchar nik
        timestamp created_at
        timestamp updated_at
    }

    fact_sikep_transaksi {
        bigint id PK
        varchar nip FK "uniq_nip_unit"
        varchar kode_unit FK "uniq_nip_unit"
        decimal skor_kinerja
        varchar golongan
        enum sumber_data "HRIS_BATCH | WEB_CRUD"
        timestamp created_at
        timestamp updated_at
    }

    gold_dashboard_summary {
        varchar kode_unit PK
        integer total_pegawai
        decimal avg_skor_kinerja
        timestamp last_calculated_at
        timestamp created_at
        timestamp updated_at
    }

    gold_performance_summary {
        bigint id PK
        integer tahun_skp
        varchar kode_unit FK
        varchar predikat_kinerja
        varchar rating_hasil
        varchar rating_perilaku
        integer total
        timestamp created_at
        timestamp updated_at
    }
```

---

## 3. Penjelasan Relasi & Fungsi Tiap Kelompok Tabel

### A. Autentikasi, RBAC, & Session
- **`app_users` -> `tmst_satker` (`N : 1`, nullable):** Setiap admin login via `nip` + `password` (`app_users`). Jika memilih 1 satuan kerja, `id_satker` merujuk ke `tmst_satker.IdSatker`; jika memilih *"Semua Satuan Kerja"*, `id_satker` bernilai `NULL` dan `access_all = 1`.
- **`app_users` / `tmst_pegawai` -> `sessions` (`1 : N`):** Session login disimpan di tabel `sessions` (`SESSION_DRIVER=database`) termasuk payload `idSatker`, `levelSatker`, dan `accesAll` untuk kontrol data scope.
- **`pegawais` & `users`:** `users` + `password_reset_tokens` adalah tabel bawaan migrasi awal Laravel (`0001_01_01_000000`), sedangkan `pegawais` (`2026_03_13_074250`) dipakai oleh `PegawaiController` / `PegawaiApiController`.

### B. Spasial & Hierarki Organisasi
- **`tmst_satker` (Self-Relation `1 : N`):** `ParentIdSatker` dan `IdBanding` mereferensikan `tmst_satker.IdSatker` untuk membentuk hierarki tingkat banding (`LevelSatker = 2`) serta lingkungan peradilan (`IdBandingLingkunganPeradilan`). Kolom `latitude_dec`, `longitude_dec`, dan `IdPulau` dipakai oleh `SpatialService` untuk peta Leaflet dan grafik blok pulau.
- **`tmst_satker` & `tref_lokasi` -> `tmst_struktur_organisasi` (`1 : N`):** Setiap unit struktur organisasi memetakan pegawai ke satu satker (`IdSatker`) dan lokasi kantor (`LokasiStrukturOrganisasi` -> `tref_lokasi.IdLokasi` untuk grafik Pusat vs Daerah).

### C. Profiling Demografi, BUP/Pensiun, & SKP
- **`tmst_pegawai` (Entitas Inti):** Terhubung ke struktur organisasi (`IdStrukturOrganisasi`), referensi jabatan (`IdJabatan`), golongan (`KodeGolonganRuang`), status (`StatusPegawai`), jenis pegawai (`JenisPegawai`), dan pendidikan (`IdTingkatPendidikan`).
- **Perhitungan BUP / Proyeksi Pensiun (`PensiunService`):** Dihitung dari `tmst_pegawai.TanggalLahir` + `tref_jabatan.UsiaPensiunJabatan` (`DATE_ADD(TanggalLahir, INTERVAL UsiaPensiunJabatan YEAR)`), lalu dikelompokkan per `tref_kelompok_jabatan` dan `tmst_satker`.
- **Perhitungan Masa Kerja (`ProfilingService`):** Dihitung dari `MIN(trans_riwayat_jabatan.TMTJabatanMulai)` per `IdPegawai`.
- **Monitoring Kinerja SKP (`SkpService`):** Mengagregasi `trans_riwayat_skp` (`TahunSKP` 2022–2025, `PredikatKinerjaPegawai`, `RatingHasilKerja`, `RatingPerilakuKerja`) per `IdPegawai` dan disaring per `tmst_satker` lewat `tmst_struktur_organisasi`.

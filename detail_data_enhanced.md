Berikut adalah ringkasan peningkatan (**enhancements**) yang telah dibangun dan diterapkan pada repositori ini sejak awal, khususnya pada arsitektur **Data Processing**:

---

### 1. Arsitektur Data Processing (Medallion Architecture)

| Layer | Kondisi Awal | Enhancement yang Telah Dibuat |
| :--- | :--- | :--- |
| **Bronze Layer** *(Ingestion & Checksum)* | Script ingest membaca data secara langsung tanpa tracking history, hash, atau status duplikasi. | • Dibuat tabel `ingestion_logs`.<br>• Dibuat `ingest_bronze.py`: membaca file raw CSV (`database/pipelines/raw_data/`), menghitung **MD5 checksum**, melakukan pengecekan duplikasi (**incremental loading** — skip file ber-hash sama), serta deteksi entitas dinamis berdasarkan header. |
| **Silver Layer** *(Cleaning & Star Schema)* | Belum ada validasi NIP dan tidak ada penampung data bermasalah; hanya ada 2 tabel dimensi awal (`dim_pegawai`, `dim_unit_kerja`). | • Dibuat tabel `quarantine_logs` untuk menampung data corrupt/anomali tanpa menghentikan pipeline.<br>• Validasi NIP (18 digit numeric).<br>• Ditambahkan dimensi baru: `dim_jabatan` via migrasi baru.<br>• Dibuat `ingest_silver.py` yang menerapkan **Hybrid Sync Protection**: batch HRIS tidak menimpa data manual yang berlabel `WEB_CRUD`. |
| **Gold Layer** *(Pre-Aggregation & Serving)* | Query agregasi dijalankan langsung/ad-hoc. | • Pemisahan script agregasi `aggregate_gold.py` yang mengisi `gold_dashboard_summary`.<br>• Kecepatan query dashboard ditekan hingga di bawah **50 ms** (~0.11 detik untuk pra-kalkulasi 1.868 unit). |
| **Orkestrator Pipeline** | Belum terintegrasi penuh ke alur Laravel. | • Perintah Artisan `php artisan data:pipeline-run` kini menjalankan alur bertahap: **Bronze $\rightarrow$ Silver $\rightarrow$ Gold** secara otomatis melalui Python environment terisolasi. |

---

### 2. Pembersihan & Perampingan Repositori (Scope Alignment)

1. **Pelepasan Fitur Kelola Pegawai (CRUD Lokal)**:
   - Sesuai requirement di mana data pegawai murni berasal dari migrasi sistem HR, controller `PegawaiController`, model `Pegawai`, route `/pegawai/*`, dan view CRUD lokal telah dihapus.
   - Navigasi "Kelola Pegawai" pada sidebar layout utama telah dibersihkan.
2. **Pembersihan File Redundan**:
   - Menghapus artefak OS/editor (`.DS_Store`, `.editorconfig`, `.vscode`).
   - Menghapus file seed sekali pakai (`reload_skp.sql`).

---

*Catatan / Resiko:* Pipeline saat ini membaca data dari `database/pipelines/raw_data/`. Jika ada file CSV ekspor SIKEP baru, cukup letakkan di folder tersebut dan jalankan `php artisan data:pipeline-run`.
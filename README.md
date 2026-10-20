# SIMPEG & SIKEP Analytics Dashboard & Pipeline

Dashboard analytics dan data pipeline kepegawaian (SIKEP/SIMPEG) berbasis **Arsitektur Medallion (Bronze → Silver → Gold)** untuk pengolahan dan visualisasi data kepegawaian skala nasional.

---

## 📌 Ringkasan Proyek

Repositori ini menggabungkan:
1. **Automated ETL Data Pipeline (Python)**:
   - **Bronze Layer** (`ingest_bronze.py`): Ingestion audit log & checksum tracking file mentah CSV.
   - **Silver Layer** (`ingest_silver.py`): Pembersihan data, karantina anomali (NIP invalid), normalisasi *Star Schema* (`dim_pegawai`, `dim_unit_kerja`, `dim_jabatan`, `fact_sikep_transaksi`), dan sinkronisasi hybrid (proteksi `WEB_CRUD` vs `HRIS_BATCH`).
   - **Gold Layer** (`aggregate_gold.py`): Pra-kalkulasi agregat eksekutif ke tabel serving `gold_dashboard_summary` dan `gold_performance_summary`.
2. **Web Serving & Executive Dashboard (Laravel 12 + Vite)**:
   - **Dashboard Utama (`/dashboard`)**: Sebaran generasi, kelompok umur, masa kerja, sebaran pulau/wilayah kerja, peta satker interaktif, dan status kepegawaian nasional/satker.
   - **Performance SKP (`/performance`)**: Monitoring rating hasil kerja, rating perilaku, dan predikat kinerja pegawai, dilengkapi fitur export Excel.
   - **Prediksi Pensiun (`/top-pensiun` & `/prediksi-pensiun`)**: Analisis Top 5 satker pensiun terbanyak (1, 3, dan 5 tahun ke depan) beserta rincian nama pegawai.

---

## 🛠️ Tech Stack

- **Backend**: Laravel 12 (PHP 8.2+)
- **Pipeline ETL**: Python 3 (PyMySQL, SQLAlchemy, python-dotenv)
- **Frontend**: Blade, Vite, TailwindCSS, Chart.js, Leaflet.js
- **Database**: MySQL / MariaDB (`db_dinas_digital` sebagai DW lokal, `sikep_data` sebagai database sumber)

---

## 🚀 Cara Menjalankan

### 1. Menjalankan Web Dashboard

Gunakan script otomatis:
```bash
./run.sh
```
*Script ini otomatis mengecek file `.env`, dependensi composer/npm, dan menjalankan Laravel backend serta Vite frontend secara bersamaan di **http://127.0.0.1:8000**.*

Atau jalankan manual:
```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

### 2. Menjalankan Pipeline ETL (Sinkronisasi Data)

Untuk memproses data mentah dari sumber ke lapisan Bronze, Silver, dan Gold:
```bash
php artisan data:pipeline-run
```
*Perintah ini otomatis menginvalidasi/membersihkan cache aplikasi (`Cache::flush()`) sehingga dashboard langsung menampilkan data terbaru.*

---

## ⚡ Pengujian & Benchmark Performa (Testing)

Aplikasi dilengkapi dengan alat pengujian performa bawaan untuk memvalidasi pemenuhan SLA target response time (**< 50 ms**):

### 1. Benchmark Controller & Cache Web
Jalankan artisan command benchmark:
```bash
php artisan app:benchmark
```

**Hasil Pengujian Response Time:**
| Endpoint / Fitur | Sebelum Optimasi | Pasca Optimasi (Warm Load) | SLA Target | Status |
| :--- | :--- | :--- | :--- | :--- |
| **`/dashboard`** | ~3.285 ms | **~10 – 26 ms** | < 50 ms | ✅ **Lolos** |
| **`/performance`** | ~1.882 ms | **~10 – 23 ms** | < 30 ms | ✅ **Lolos** |
| **`/top-pensiun`** | ~310 ms | **~1 – 5 ms** | < 40 ms | ✅ **Lolos** |

### 2. Benchmark Query Antar-Layer Pipeline
Untuk menguji waktu eksekusi query antar lapisan data (Bronze, Silver Star Schema, Gold Serving):
```bash
database/pipelines/venv/bin/python database/pipelines/test_performance_layers.py
```
*(Query tabel Gold serving berjalan dalam **~0.2 – 0.5 ms**).*
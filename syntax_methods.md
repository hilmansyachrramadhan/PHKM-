Bagian syntax yang melakukan **otomatisasi migrasi/sinkronisasi dari data HRIS (SIKEP)** terbagi menjadi 3 file utama:

---

### 1. Trigger Otomatisasi (Laravel Artisan Console)
📍 [app/Console/Commands/RunDataPipeline.php](file:///Users/renhardjh/capstone-dashboard/Capstone-SIMPEG-Pipeline/app/Console/Commands/RunDataPipeline.php#L22-L41)

Menjalankan pipeline ETL secara otomatis dari Laravel (bisa dipasang di cron job / scheduler `schedule:run`):
```php
// Step 1: Bronze (Ingestion & Checksum)
$res1 = Process::path($baseDir)->run("{$pythonBin} ingest_bronze.py");

// Step 2: Silver (Transformasi & Migrasi Star Schema dari HRIS)
$res2 = Process::path($baseDir)->run("{$pythonBin} ingest_silver.py");

// Step 3: Gold (Pra-kalkulasi Dashboard)
$res3 = Process::path($baseDir)->run("{$pythonBin} aggregate_gold.py");
```

---

### 2. Syntax Migrasi & Ekstraksi Data HRIS (Silver Layer)
📍 [database/pipelines/ingest_silver.py](file:///Users/renhardjh/capstone-dashboard/Capstone-SIMPEG-Pipeline/database/pipelines/ingest_silver.py#L90-L135)

Bagian ini yang secara spesifik **mengambil data mentah HRIS (`sikep_data`)**, melakukan join dimensi, lalu memigrasikannya ke `fact_sikep_transaksi`:

```sql
INSERT INTO fact_sikep_transaksi (nip, kode_unit, skor_kinerja, golongan, sumber_data, created_at, updated_at)
SELECT 
    TRIM(tp.IdPegawai) AS nip,
    ts.IdSatker AS kode_unit,
    COALESCE(
        CASE 
            WHEN trs.NilaiSKP IS NOT NULL AND trs.NilaiSKP > 0 THEN trs.NilaiSKP
            WHEN trs.PredikatKinerjaPegawai LIKE '%Sangat Baik%' THEN 95.00
            WHEN trs.PredikatKinerjaPegawai LIKE '%Baik%' THEN 85.00
            WHEN trs.PredikatKinerjaPegawai LIKE '%Perbaikan%' THEN 70.00
            WHEN trs.PredikatKinerjaPegawai LIKE '%Kurang%' THEN 55.00
            ELSE 80.00
        END, 80.00
    ) AS skor_kinerja,
    COALESCE(tgr.KodeGolonganRuang, tp.KodeGolonganRuang, 'III/a') AS golongan,
    'HRIS_BATCH' AS sumber_data,
    NOW() AS created_at,
    NOW() AS updated_at
FROM sikep_data.tmst_pegawai tp
JOIN sikep_data.tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
JOIN sikep_data.tmst_satker ts ON tso.IdSatker = ts.IdSatker
LEFT JOIN sikep_data.tref_golongan_ruang tgr ON tp.KodeGolonganRuang = tgr.IdGolonganRuang
LEFT JOIN (
    SELECT IdPegawai, MAX(NilaiSKP) AS NilaiSKP, MAX(PredikatKinerjaPegawai) AS PredikatKinerjaPegawai
    FROM sikep_data.trans_riwayat_skp
    WHERE TahunSKP >= 2022
    GROUP BY IdPegawai
) trs ON tp.IdPegawai = trs.IdPegawai
WHERE tp.IdPegawai IS NOT NULL AND TRIM(tp.IdPegawai) != ''
ON DUPLICATE KEY UPDATE
    skor_kinerja = IF(fact_sikep_transaksi.sumber_data = 'WEB_CRUD', fact_sikep_transaksi.skor_kinerja, VALUES(skor_kinerja)),
    golongan = IF(fact_sikep_transaksi.sumber_data = 'WEB_CRUD', fact_sikep_transaksi.golongan, VALUES(golongan)),
    updated_at = IF(fact_sikep_transaksi.sumber_data = 'WEB_CRUD', fact_sikep_transaksi.updated_at, NOW());
```

---

### 3. Syntax Deteksi & Ingest File Ekspor CSV HRIS (Bronze Layer)
📍 [database/pipelines/ingest_bronze.py](file:///Users/renhardjh/capstone-dashboard/Capstone-SIMPEG-Pipeline/database/pipelines/ingest_bronze.py#L16-L48)

Jika data HRIS masuk dalam bentuk batch file CSV:
```python
# 1. Cek duplikasi via MD5 agar tidak re-ingest file yang sama
cursor.execute(
    "SELECT status FROM ingestion_logs WHERE file_hash = %s AND status = 'SUCCESS' LIMIT 1",
    (file_hash,)
)

# 2. Deteksi otomatis jenis tabel HRIS dari header kolom
if {"IdPegawai", "NamaLengkap", "NIPBaru"}.issubset(header_set):
    return "tmst_pegawai"
```

---

*Catatan: Jika ingin migrasi ini terjadwal otomatis berkala (misal tiap jam/hari), syntax trigger `php artisan data:pipeline-run` cukup didaftarkan ke `routes/console.php` menggunakan Schedule Laravel.*
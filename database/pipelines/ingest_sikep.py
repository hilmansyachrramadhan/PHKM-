import os
import sys
from datetime import datetime
from db_connection import get_connection, get_ext_db_name

def run_ingestion():
    print("==================================================")
    print("🚀 [PIPELINE INGESTION] Starting Star Schema Ingest")
    print("==================================================")
    start_time = datetime.now()

    ext_db = get_ext_db_name()
    conn = get_connection()
    cursor = conn.cursor()

    # 1. UPSERT DIM_UNIT_KERJA
    print("--> 1. Ingesting dim_unit_kerja from tmst_satker...")
    upsert_unit_sql = f"""
    INSERT INTO dim_unit_kerja (id, nama_unit, created_at, updated_at)
    SELECT 
        ts.IdSatker AS id,
        COALESCE(ts.NamaSatker, 'Satker Tanpa Nama') AS nama_unit,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.tmst_satker ts
    WHERE ts.IdSatker IS NOT NULL AND ts.IdSatker != ''
    ON DUPLICATE KEY UPDATE
        nama_unit = VALUES(nama_unit),
        updated_at = NOW();
    """
    cursor.execute(upsert_unit_sql)
    print(f"    ✓ dim_unit_kerja upserted: {cursor.rowcount} affected rows.")

    # 2. UPSERT DIM_PEGAWAI (Using IdPegawai as unique identifier)
    print("--> 2. Ingesting dim_pegawai from tmst_pegawai...")
    upsert_pegawai_sql = f"""
    INSERT INTO dim_pegawai (nip, nama, jenis_kelamin, created_at, updated_at)
    SELECT 
        TRIM(tp.IdPegawai) AS nip,
        COALESCE(TRIM(tp.NamaLengkap), 'Tanpa Nama') AS nama,
        CASE 
            WHEN tp.JenisKelamin IN ('1', 'L', 'Laki-laki', 'Pria') THEN 'L'
            WHEN tp.JenisKelamin IN ('2', 'P', 'Perempuan', 'Wanita') THEN 'P'
            ELSE NULL 
        END AS jenis_kelamin,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.tmst_pegawai tp
    WHERE tp.IdPegawai IS NOT NULL AND TRIM(tp.IdPegawai) != ''
    ON DUPLICATE KEY UPDATE
        nama = VALUES(nama),
        jenis_kelamin = VALUES(jenis_kelamin),
        updated_at = NOW();
    """
    cursor.execute(upsert_pegawai_sql)
    print(f"    ✓ dim_pegawai upserted: {cursor.rowcount} affected rows.")

    # 3. UPSERT FACT_SIKEP_TRANSAKSI (Hybrid Protection: Never overwrite WEB_CRUD)
    print("--> 3. Ingesting fact_sikep_transaksi (Protecting WEB_CRUD)...")
    upsert_fact_sql = f"""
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
    FROM `{ext_db}`.tmst_pegawai tp
    JOIN `{ext_db}`.tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
    JOIN `{ext_db}`.tmst_satker ts ON tso.IdSatker = ts.IdSatker
    LEFT JOIN `{ext_db}`.tref_golongan_ruang tgr ON tp.KodeGolonganRuang = tgr.IdGolonganRuang
    LEFT JOIN (
        SELECT IdPegawai, MAX(NilaiSKP) AS NilaiSKP, MAX(PredikatKinerjaPegawai) AS PredikatKinerjaPegawai
        FROM `{ext_db}`.trans_riwayat_skp
        WHERE TahunSKP >= 2022
        GROUP BY IdPegawai
    ) trs ON tp.IdPegawai = trs.IdPegawai
    WHERE tp.IdPegawai IS NOT NULL AND TRIM(tp.IdPegawai) != ''
    ON DUPLICATE KEY UPDATE
        skor_kinerja = IF(fact_sikep_transaksi.sumber_data = 'WEB_CRUD', fact_sikep_transaksi.skor_kinerja, VALUES(skor_kinerja)),
        golongan = IF(fact_sikep_transaksi.sumber_data = 'WEB_CRUD', fact_sikep_transaksi.golongan, VALUES(golongan)),
        updated_at = IF(fact_sikep_transaksi.sumber_data = 'WEB_CRUD', fact_sikep_transaksi.updated_at, NOW());
    """
    cursor.execute(upsert_fact_sql)
    print(f"    ✓ fact_sikep_transaksi upserted: {cursor.rowcount} affected rows.")

    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Ingestion completed successfully in {duration:.2f} seconds.")

if __name__ == "__main__":
    run_ingestion()

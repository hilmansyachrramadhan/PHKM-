import os
import sys
import json
import re
from datetime import datetime
from db_connection import get_connection

def is_valid_nip(nip_val: str) -> bool:
    if not nip_val:
        return False
    # NIP Validation: exactly 18 numeric digits
    return bool(re.fullmatch(r'\d{18}', str(nip_val).strip()))

def run_silver_transformation():
    print("==================================================")
    print("🥈 [SILVER LAYER] Data Quality & Star Schema Trans")
    print("==================================================")
    start_time = datetime.now()

    conn = get_connection()
    cursor = conn.cursor()

    # 1. Ingest dim_jabatan from tref_jabatan
    print("--> 1. Transforming & Upserting dim_jabatan...")
    upsert_jabatan_sql = """
    INSERT INTO dim_jabatan (id, nama_jabatan, created_at, updated_at)
    SELECT 
        CAST(IdNamaJabatan AS CHAR(50)) AS id,
        COALESCE(NamaJabatan, 'Jabatan Tidak Diketahui') AS nama_jabatan,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM sikep_data.tref_jabatan
    WHERE IdNamaJabatan IS NOT NULL
    ON DUPLICATE KEY UPDATE
        nama_jabatan = VALUES(nama_jabatan),
        updated_at = NOW();
    """
    cursor.execute(upsert_jabatan_sql)
    print(f"    ✓ dim_jabatan upserted: {cursor.rowcount} rows affected.")

    # 2. Ingest dim_unit_kerja from tmst_satker
    print("--> 2. Transforming & Upserting dim_unit_kerja...")
    upsert_unit_sql = """
    INSERT INTO dim_unit_kerja (id, nama_unit, created_at, updated_at)
    SELECT 
        ts.IdSatker AS id,
        COALESCE(ts.NamaSatker, 'Satker Tanpa Nama') AS nama_unit,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM sikep_data.tmst_satker ts
    WHERE ts.IdSatker IS NOT NULL AND ts.IdSatker != ''
    ON DUPLICATE KEY UPDATE
        nama_unit = VALUES(nama_unit),
        updated_at = NOW();
    """
    cursor.execute(upsert_unit_sql)
    print(f"    ✓ dim_unit_kerja upserted: {cursor.rowcount} rows affected.")

    # 3. Data Quality & Ingest dim_pegawai
    print("--> 3. Validating & Transforming dim_pegawai...")
    cursor.execute("""
        SELECT IdPegawai, NIPBaru, NamaLengkap, JenisKelamin
        FROM sikep_data.tmst_pegawai
        WHERE IdPegawai IS NOT NULL AND TRIM(IdPegawai) != ''
    """)
    pegawai_rows = cursor.fetchall()
    print(f"    Found {len(pegawai_rows)} pegawai records to evaluate.")

    valid_pegawai = []
    quarantine_entries = []

    for row in pegawai_rows:
        nip_cand = (row.get('NIPBaru') or '').strip()
        id_peg = str(row.get('IdPegawai') or '').strip()
        nama = (row.get('NamaLengkap') or 'Tanpa Nama').strip()
        jk_raw = str(row.get('JenisKelamin') or '').strip()

        # NIP validation (18 numeric digits)
        if not is_valid_nip(nip_cand):
            quarantine_entries.append((
                'tmst_pegawai',
                json.dumps({'IdPegawai': id_peg, 'NIPBaru': nip_cand, 'NamaLengkap': nama}),
                f"INVALID_NIP_FORMAT: '{nip_cand}' (Must be exactly 18 digits)"
            ))
            # Fallback to IdPegawai for dimension tracking if NIP invalid
            clean_nip = id_peg
        else:
            clean_nip = nip_cand

        jk_clean = 'L' if jk_raw in ('1', 'L', 'Laki-laki', 'Pria') else ('P' if jk_raw in ('2', 'P', 'Perempuan', 'Wanita') else None)
        valid_pegawai.append((clean_nip, nama, jk_clean))

    # Log quarantine records (batch sample to prevent flooding)
    if quarantine_entries:
        print(f"    ⚠️ Quarantined {len(quarantine_entries)} corrupted/non-standard pegawai records.")
        cursor.executemany("""
            INSERT INTO quarantine_logs (file_name, raw_payload, reason, created_at, updated_at)
            VALUES (%s, %s, %s, NOW(), NOW())
        """, quarantine_entries[:500])

    # Bulk Upsert dim_pegawai
    upsert_pegawai_sql = """
    INSERT INTO dim_pegawai (nip, nama, jenis_kelamin, created_at, updated_at)
    VALUES (%s, %s, %s, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        nama = VALUES(nama),
        jenis_kelamin = VALUES(jenis_kelamin),
        updated_at = NOW();
    """
    cursor.executemany(upsert_pegawai_sql, valid_pegawai)
    print(f"    ✓ dim_pegawai upserted: {len(valid_pegawai)} records processed.")

    # 4. Ingest fact_sikep_transaksi (Hybrid Sync - protect WEB_CRUD)
    print("--> 4. Upserting fact_sikep_transaksi (Protecting WEB_CRUD)...")
    upsert_fact_sql = """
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
    """
    cursor.execute(upsert_fact_sql)
    print(f"    ✓ fact_sikep_transaksi upserted: {cursor.rowcount} rows affected.")

    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Silver Transformation complete in {duration:.2f}s.")

if __name__ == "__main__":
    run_silver_transformation()

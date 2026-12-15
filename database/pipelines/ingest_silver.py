import os
import sys
from datetime import datetime
from db_connection import get_connection, get_ext_db_name

def run_silver_transformation():
    print("==================================================")
    print("🥈 [SILVER LAYER] Data Quality & Star Schema Trans")
    print("==================================================")
    start_time = datetime.now()

    ext_db = get_ext_db_name()
    conn = get_connection()
    cursor = conn.cursor()

    # 1. Ingest dim_jabatan from tref_jabatan
    print("--> 1. Transforming & Upserting dim_jabatan...")
    upsert_jabatan_sql = f"""
    INSERT INTO dim_jabatan (id, nama_jabatan, created_at, updated_at)
    SELECT 
        CAST(IdNamaJabatan AS CHAR(50)) AS id,
        COALESCE(NamaJabatan, 'Jabatan Tidak Diketahui') AS nama_jabatan,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.tref_jabatan
    WHERE IdNamaJabatan IS NOT NULL
    ON DUPLICATE KEY UPDATE
        nama_jabatan = VALUES(nama_jabatan),
        updated_at = NOW();
    """
    cursor.execute(upsert_jabatan_sql)
    print(f"    ✓ dim_jabatan upserted: {cursor.rowcount} rows affected.")

    # 2. Ingest dim_unit_kerja from tmst_satker
    print("--> 2. Transforming & Upserting dim_unit_kerja...")
    cursor.execute(
        """
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = %s AND TABLE_NAME = 'tmst_satker'
        """,
        (ext_db,),
    )
    satker_cols = {row["COLUMN_NAME"] for row in cursor.fetchall()}
    has_lokasi_col = "IdLokasiKerja" in satker_cols
    lokasi_select = "ts.IdLokasiKerja AS id_lokasi,\n        tl.NamaLokasi AS nama_lokasi," if has_lokasi_col else "NULL AS id_lokasi,\n        NULL AS nama_lokasi,"
    lokasi_join = f"LEFT JOIN `{ext_db}`.tref_lokasi tl ON ts.IdLokasiKerja = tl.IdLokasi" if has_lokasi_col else ""

    upsert_unit_sql = f"""
    INSERT INTO dim_unit_kerja (
        id, nama_unit, kode_satker, id_pulau, blok_pulau,
        id_lokasi, nama_lokasi, id_banding, nama_banding,
        id_banding_lingkungan_peradilan, latitude, longitude,
        created_at, updated_at
    )
    SELECT 
        ts.IdSatker AS id,
        COALESCE(ts.NamaSatker, 'Satker Tanpa Nama') AS nama_unit,
        ts.KodeSatker AS kode_satker,
        ts.IdPulau AS id_pulau,
        CASE 
            WHEN ts.IdPulau IN ('1') THEN 'Sumatra'
            WHEN ts.IdPulau IN ('2') THEN 'Jawa'
            WHEN ts.IdPulau IN ('10', '9', '3') THEN 'Bali, NTB, NTT'
            WHEN ts.IdPulau IN ('4') THEN 'Kalimantan'
            WHEN ts.IdPulau IN ('5', '6') THEN 'Sulawesi-Maluku'
            WHEN ts.IdPulau IN ('7') THEN 'Papua'
            ELSE 'Lainnya'
        END AS blok_pulau,
        {lokasi_select}
        ts.IdBanding AS id_banding,
        ts2.NamaSatker AS nama_banding,
        ts.IdBandingLingkunganPeradilan AS id_banding_lingkungan_peradilan,
        ts.latitude_dec AS latitude,
        ts.longitude_dec AS longitude,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.tmst_satker ts
    {lokasi_join}
    LEFT JOIN `{ext_db}`.tmst_satker ts2 ON ts.IdBanding = ts2.IdSatker
    WHERE ts.IdSatker IS NOT NULL AND ts.IdSatker != ''
    ON DUPLICATE KEY UPDATE
        nama_unit = VALUES(nama_unit),
        kode_satker = VALUES(kode_satker),
        id_pulau = VALUES(id_pulau),
        blok_pulau = VALUES(blok_pulau),
        id_lokasi = VALUES(id_lokasi),
        nama_lokasi = VALUES(nama_lokasi),
        id_banding = VALUES(id_banding),
        nama_banding = VALUES(nama_banding),
        id_banding_lingkungan_peradilan = VALUES(id_banding_lingkungan_peradilan),
        latitude = VALUES(latitude),
        longitude = VALUES(longitude),
        updated_at = NOW();
    """
    cursor.execute(upsert_unit_sql)
    print(f"    ✓ dim_unit_kerja upserted: {cursor.rowcount} rows affected.")

    # 3. Data Quality Quarantine Log (Batch SQL)
    print("--> 3. Checking Data Quality for quarantine...")
    quarantine_sql = """
    INSERT INTO quarantine_logs (file_name, raw_payload, reason, created_at, updated_at)
    SELECT 
        'tmst_pegawai',
        CONCAT('{\"IdPegawai\":\"', IdPegawai, '\",\"NIPBaru\":\"', COALESCE(NIPBaru, ''), '\"}'),
        CONCAT('INVALID_NIP_FORMAT: ''', COALESCE(NIPBaru, ''), ''' (Must be 18 digits)'),
        NOW(), NOW()
    FROM sikep_data.tmst_pegawai
    WHERE NIPBaru IS NULL OR CHAR_LENGTH(TRIM(NIPBaru)) != 18 OR TRIM(NIPBaru) REGEXP '^[0-9]+$' = 0
    LIMIT 500;
    """.replace("sikep_data.", f"`{ext_db}`.")
    cursor.execute(quarantine_sql)
    print(f"    ✓ quarantine_logs updated: {cursor.rowcount} anomalies logged.")

    # 4. Ingest dim_pegawai (Full Attribute & Tenure Transformation)
    print("--> 4. Transforming & Upserting dim_pegawai...")
    upsert_pegawai_sql = f"""
    INSERT INTO dim_pegawai (
        nip, id_pegawai, nama, jenis_kelamin, tanggal_lahir,
        kode_golongan, id_jabatan, nama_jabatan, is_jabatan_teknis,
        id_tingkat_pendidikan, nama_pendidikan, urutan_pendidikan,
        jenis_pegawai, status_pegawai, kode_unit, thn_masa_kerja,
        kegemaran_hobi, ciri_khusus, nik, created_at, updated_at
    )
    SELECT 
        COALESCE(NULLIF(TRIM(tp.NIPBaru), ''), TRIM(tp.IdPegawai)) AS nip,
        TRIM(tp.IdPegawai) AS id_pegawai,
        COALESCE(tp.NamaLengkap, 'Tanpa Nama') AS nama,
        CASE 
            WHEN tp.JenisKelamin IN ('1', 'L', 'Laki-laki', 'Pria') THEN 'L'
            WHEN tp.JenisKelamin IN ('2', 'P', 'Perempuan', 'Wanita') THEN 'P'
            ELSE NULL 
        END AS jenis_kelamin,
        CASE WHEN tp.TanggalLahir REGEXP '^[0-9]{{4}}-[0-9]{{2}}-[0-9]{{2}}$' AND tp.TanggalLahir != '0000-00-00' THEN tp.TanggalLahir ELSE NULL END AS tanggal_lahir,
        COALESCE(tgr.KodeGolonganRuang, tp.KodeGolonganRuang) AS kode_golongan,
        tp.IdJabatan AS id_jabatan,
        tj.NamaJabatan AS nama_jabatan,
        COALESCE(tj.IsJabatanTeknis, 'N') AS is_jabatan_teknis,
        tp.IdTingkatPendidikan AS id_tingkat_pendidikan,
        ttp.NamaTingkatPendidikan AS nama_pendidikan,
        COALESCE(ttp.UrutanTingkatPendidikan, 99) AS urutan_pendidikan,
        COALESCE(tjp.NamaJenisPegawai, 'Pejabat Negara') AS jenis_pegawai,
        tp.StatusPegawai AS status_pegawai,
        tso.IdSatker AS kode_unit,
        COALESCE(mk.ThnMasaKerja, 0) AS thn_masa_kerja,
        tp.KegemaranHobi AS kegemaran_hobi,
        tp.CiriKhusus AS ciri_khusus,
        tp.NIK AS nik,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.tmst_pegawai tp
    LEFT JOIN `{ext_db}`.tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
    LEFT JOIN `{ext_db}`.tref_jabatan tj ON tp.IdJabatan = tj.IdNamaJabatan
    LEFT JOIN `{ext_db}`.tref_jenis_pegawai tjp ON tp.JenisPegawai = tjp.IdJenisPegawai
    LEFT JOIN `{ext_db}`.tref_tingkat_pendidikan ttp ON tp.IdTingkatPendidikan = ttp.IdRefTingkatPendidikan
    LEFT JOIN `{ext_db}`.tref_golongan_ruang tgr ON tp.KodeGolonganRuang = tgr.IdGolonganRuang
    LEFT JOIN (
        SELECT IdPegawai, TIMESTAMPDIFF(YEAR, MIN(TMTJabatanMulai), NOW()) AS ThnMasaKerja
        FROM `{ext_db}`.trans_riwayat_jabatan
        WHERE TMTJabatanMulai REGEXP '^[0-9]{{4}}-[0-9]{{2}}-[0-9]{{2}}$' AND TMTJabatanMulai != '0000-00-00'
        GROUP BY IdPegawai
    ) mk ON tp.IdPegawai = mk.IdPegawai
    WHERE tp.IdPegawai IS NOT NULL AND TRIM(tp.IdPegawai) != ''
    ON DUPLICATE KEY UPDATE
        id_pegawai = VALUES(id_pegawai),
        nama = VALUES(nama),
        jenis_kelamin = VALUES(jenis_kelamin),
        tanggal_lahir = VALUES(tanggal_lahir),
        kode_golongan = VALUES(kode_golongan),
        id_jabatan = VALUES(id_jabatan),
        nama_jabatan = VALUES(nama_jabatan),
        is_jabatan_teknis = VALUES(is_jabatan_teknis),
        id_tingkat_pendidikan = VALUES(id_tingkat_pendidikan),
        nama_pendidikan = VALUES(nama_pendidikan),
        urutan_pendidikan = VALUES(urutan_pendidikan),
        jenis_pegawai = VALUES(jenis_pegawai),
        status_pegawai = VALUES(status_pegawai),
        kode_unit = VALUES(kode_unit),
        thn_masa_kerja = VALUES(thn_masa_kerja),
        kegemaran_hobi = VALUES(kegemaran_hobi),
        ciri_khusus = VALUES(ciri_khusus),
        nik = VALUES(nik),
        updated_at = NOW();
    """
    cursor.execute(upsert_pegawai_sql)
    print(f"    ✓ dim_pegawai upserted: {cursor.rowcount} records processed.")

    # 5. Ingest fact_sikep_transaksi (Hybrid Sync - protect WEB_CRUD)
    print("--> 5. Upserting fact_sikep_transaksi (Protecting WEB_CRUD)...")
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
    print(f"    ✓ fact_sikep_transaksi upserted: {cursor.rowcount} rows affected.")

    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Silver Transformation complete in {duration:.2f}s.")

if __name__ == "__main__":
    run_silver_transformation()

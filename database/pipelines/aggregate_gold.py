import os
import sys
from datetime import datetime
from db_connection import get_connection, get_ext_db_name

def run_aggregation():
    print("==================================================")
    print("⭐ [GOLD PRE-AGGREGATION] Starting Summary Aggregate")
    print("==================================================")
    start_time = datetime.now()

    ext_db = get_ext_db_name()
    conn = get_connection()
    cursor = conn.cursor()

    # 1. Update gold_dashboard_summary per unit
    print("--> 1. Aggregating gold_dashboard_summary...")
    upsert_gold_sql = """
    INSERT INTO gold_dashboard_summary (kode_unit, total_pegawai, avg_skor_kinerja, last_calculated_at, created_at, updated_at)
    SELECT 
        kode_unit,
        COUNT(DISTINCT nip) AS total_pegawai,
        ROUND(AVG(COALESCE(skor_kinerja, 80.0)), 2) AS avg_skor_kinerja,
        NOW() AS last_calculated_at,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM fact_sikep_transaksi
    WHERE kode_unit IS NOT NULL AND kode_unit != ''
    GROUP BY kode_unit
    ON DUPLICATE KEY UPDATE
        total_pegawai = VALUES(total_pegawai),
        avg_skor_kinerja = VALUES(avg_skor_kinerja),
        last_calculated_at = VALUES(last_calculated_at),
        updated_at = NOW();
    """
    cursor.execute(upsert_gold_sql)
    print(f"    ✓ gold_dashboard_summary updated: {cursor.rowcount} units calculated.")

    # 2. Pre-calculate gold_performance_summary
    print("--> 2. Pre-calculating gold_performance_summary...")
    cursor.execute("TRUNCATE TABLE gold_performance_summary;")
    
    insert_performance_sql = f"""
    INSERT INTO gold_performance_summary (
        tahun_skp, kode_unit, predikat_kinerja, rating_hasil, rating_perilaku, total, created_at, updated_at
    )
    SELECT 
        trs.TahunSKP AS tahun_skp,
        tso.IdSatker AS kode_unit,
        COALESCE(NULLIF(TRIM(trs.PredikatKinerjaPegawai), ''), 'Belum Set') AS predikat_kinerja,
        COALESCE(NULLIF(TRIM(trs.RatingHasilKerja), ''), 'Belum Set') AS rating_hasil,
        COALESCE(NULLIF(TRIM(trs.RatingPerilakuKerja), ''), 'Belum Set') AS rating_perilaku,
        COUNT(*) AS total,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.trans_riwayat_skp trs
    JOIN `{ext_db}`.tmst_pegawai tp ON trs.IdPegawai = tp.IdPegawai
    LEFT JOIN `{ext_db}`.tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
    WHERE trs.TahunSKP IN (2022, 2023, 2024, 2025)
    GROUP BY trs.TahunSKP, tso.IdSatker, predikat_kinerja, rating_hasil, rating_perilaku;
    """
    cursor.execute(insert_performance_sql)
    print(f"    ✓ gold_performance_summary calculated: {cursor.rowcount} aggregate records.")

    # 3. Pre-calculate gold_durasi_layanan
    print("--> 3. Pre-calculating gold_durasi_layanan...")
    cursor.execute("TRUNCATE TABLE gold_durasi_layanan;")

    cursor.execute(
        """
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = %s AND TABLE_NAME = 'trans_riwayat_jabatan'
        """,
        (ext_db,),
    )
    trj_cols = {row["COLUMN_NAME"] for row in cursor.fetchall()}

    pelantikan_count = "SUM(CASE WHEN trj.TanggalPelantikan IS NOT NULL AND trj.TanggalPelantikan != '' AND trj.TanggalPelantikan != '0000-00-00' AND DATEDIFF(trj.TanggalPelantikan, trj.TanggalSK) BETWEEN 0 AND 365 THEN 1 ELSE 0 END)" if "TanggalPelantikan" in trj_cols else "0"
    pelantikan_sum = "COALESCE(SUM(CASE WHEN trj.TanggalPelantikan IS NOT NULL AND trj.TanggalPelantikan != '' AND trj.TanggalPelantikan != '0000-00-00' AND DATEDIFF(trj.TanggalPelantikan, trj.TanggalSK) BETWEEN 0 AND 365 THEN DATEDIFF(trj.TanggalPelantikan, trj.TanggalSK) ELSE 0 END), 0)" if "TanggalPelantikan" in trj_cols else "0"
    spmt_count = "SUM(CASE WHEN trj.TanggalSPMT IS NOT NULL AND trj.TanggalSPMT != '' AND trj.TanggalSPMT != '0000-00-00' AND DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) BETWEEN 0 AND 365 THEN 1 ELSE 0 END)" if "TanggalSPMT" in trj_cols else "0"
    spmt_sum = "COALESCE(SUM(CASE WHEN trj.TanggalSPMT IS NOT NULL AND trj.TanggalSPMT != '' AND trj.TanggalSPMT != '0000-00-00' AND DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) BETWEEN 0 AND 365 THEN DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) ELSE 0 END), 0)" if "TanggalSPMT" in trj_cols else "0"
    spmj_count = "SUM(CASE WHEN trj.TanggalSPMJ IS NOT NULL AND trj.TanggalSPMJ != '' AND trj.TanggalSPMJ != '0000-00-00' AND DATEDIFF(trj.TanggalSPMJ, trj.TanggalSK) BETWEEN 0 AND 365 THEN 1 ELSE 0 END)" if "TanggalSPMJ" in trj_cols else "0"
    spmj_sum = "COALESCE(SUM(CASE WHEN trj.TanggalSPMJ IS NOT NULL AND trj.TanggalSPMJ != '' AND trj.TanggalSPMJ != '0000-00-00' AND DATEDIFF(trj.TanggalSPMJ, trj.TanggalSK) BETWEEN 0 AND 365 THEN DATEDIFF(trj.TanggalSPMJ, trj.TanggalSK) ELSE 0 END), 0)" if "TanggalSPMJ" in trj_cols else "0"
    sla_14 = "SUM(CASE WHEN trj.TanggalSPMT IS NOT NULL AND trj.TanggalSPMT != '' AND trj.TanggalSPMT != '0000-00-00' AND DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) BETWEEN 0 AND 14 THEN 1 ELSE 0 END)" if "TanggalSPMT" in trj_cols else "0"
    sla_30 = "SUM(CASE WHEN trj.TanggalSPMT IS NOT NULL AND trj.TanggalSPMT != '' AND trj.TanggalSPMT != '0000-00-00' AND DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) BETWEEN 15 AND 30 THEN 1 ELSE 0 END)" if "TanggalSPMT" in trj_cols else "0"
    sla_60 = "SUM(CASE WHEN trj.TanggalSPMT IS NOT NULL AND trj.TanggalSPMT != '' AND trj.TanggalSPMT != '0000-00-00' AND DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) BETWEEN 31 AND 60 THEN 1 ELSE 0 END)" if "TanggalSPMT" in trj_cols else "0"
    sla_gt = "SUM(CASE WHEN trj.TanggalSPMT IS NOT NULL AND trj.TanggalSPMT != '' AND trj.TanggalSPMT != '0000-00-00' AND DATEDIFF(trj.TanggalSPMT, trj.TanggalSK) BETWEEN 61 AND 365 THEN 1 ELSE 0 END)" if "TanggalSPMT" in trj_cols else "0"

    insert_durasi_sql = f"""
    INSERT INTO gold_durasi_layanan (
        tahun_sk, kode_unit, total_layanan,
        count_pelantikan, sum_sk_pelantikan,
        count_spmt, sum_sk_spmt,
        count_spmj, sum_sk_spmj,
        count_tmt, sum_sk_tmt,
        sla_lte_14, sla_15_30, sla_31_60, sla_gt_60,
        created_at, updated_at
    )
    SELECT
        YEAR(trj.TanggalSK) AS tahun_sk,
        tso.IdSatker AS kode_unit,
        COUNT(*) AS total_layanan,
        {pelantikan_count} AS count_pelantikan,
        {pelantikan_sum} AS sum_sk_pelantikan,
        {spmt_count} AS count_spmt,
        {spmt_sum} AS sum_sk_spmt,
        {spmj_count} AS count_spmj,
        {spmj_sum} AS sum_sk_spmj,
        SUM(CASE WHEN trj.TMTJabatanMulai REGEXP '^[0-9]{{4}}-[0-9]{{2}}-[0-9]{{2}}$' AND trj.TMTJabatanMulai != '0000-00-00' AND DATEDIFF(trj.TMTJabatanMulai, trj.TanggalSK) BETWEEN -365 AND 365 THEN 1 ELSE 0 END) AS count_tmt,
        COALESCE(SUM(CASE WHEN trj.TMTJabatanMulai REGEXP '^[0-9]{{4}}-[0-9]{{2}}-[0-9]{{2}}$' AND trj.TMTJabatanMulai != '0000-00-00' AND DATEDIFF(trj.TMTJabatanMulai, trj.TanggalSK) BETWEEN -365 AND 365 THEN DATEDIFF(trj.TMTJabatanMulai, trj.TanggalSK) ELSE 0 END), 0) AS sum_sk_tmt,
        {sla_14} AS sla_lte_14,
        {sla_30} AS sla_15_30,
        {sla_60} AS sla_31_60,
        {sla_gt} AS sla_gt_60,
        NOW() AS created_at,
        NOW() AS updated_at
    FROM `{ext_db}`.trans_riwayat_jabatan trj
    JOIN `{ext_db}`.tmst_pegawai tp ON trj.IdPegawai = tp.IdPegawai
    LEFT JOIN `{ext_db}`.tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
    WHERE trj.TanggalSK REGEXP '^[0-9]{{4}}-[0-9]{{2}}-[0-9]{{2}}$'
      AND trj.TanggalSK != '0000-00-00'
      AND YEAR(trj.TanggalSK) BETWEEN 2000 AND YEAR(CURDATE())
    GROUP BY YEAR(trj.TanggalSK), tso.IdSatker;
    """
    cursor.execute(insert_durasi_sql)
    print(f"    ✓ gold_durasi_layanan calculated: {cursor.rowcount} aggregate records.")
    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Pre-Aggregation completed successfully in {duration:.2f} seconds.")

if __name__ == "__main__":
    run_aggregation()

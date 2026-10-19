import os
import sys
from datetime import datetime
from db_connection import get_connection

def run_aggregation():
    print("==================================================")
    print("⭐ [GOLD PRE-AGGREGATION] Starting Summary Aggregate")
    print("==================================================")
    start_time = datetime.now()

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
    
    insert_performance_sql = """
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
    FROM sikep_data.trans_riwayat_skp trs
    JOIN sikep_data.tmst_pegawai tp ON trs.IdPegawai = tp.IdPegawai
    LEFT JOIN sikep_data.tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
    WHERE trs.TahunSKP IN (2022, 2023, 2024, 2025)
    GROUP BY trs.TahunSKP, tso.IdSatker, predikat_kinerja, rating_hasil, rating_perilaku;
    """
    cursor.execute(insert_performance_sql)
    print(f"    ✓ gold_performance_summary calculated: {cursor.rowcount} aggregate records.")

    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Pre-Aggregation completed successfully in {duration:.2f} seconds.")

if __name__ == "__main__":
    run_aggregation()

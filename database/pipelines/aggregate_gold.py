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

    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Pre-Aggregation completed successfully in {duration:.2f} seconds.")

if __name__ == "__main__":
    run_aggregation()

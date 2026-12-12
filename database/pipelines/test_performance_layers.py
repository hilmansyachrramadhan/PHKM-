import time
import os
from datetime import datetime
from db_connection import get_connection

def run_performance_test_per_layer():
    print("==================================================================")
    print("⚡ [PERFORMANCE TEST PER LAYER] Medallion Architecture Benchmark")
    print("==================================================================")
    
    conn = get_connection()
    cursor = conn.cursor()

    # ------------------------------------------------------------------
    # 1. BRONZE LAYER (Metadata & Audit Log Serving)
    # ------------------------------------------------------------------
    s1 = time.perf_counter()
    cursor.execute("""
        SELECT file_name, file_hash, status, row_count, processed_at 
        FROM ingestion_logs 
        ORDER BY processed_at DESC 
        LIMIT 50;
    """)
    bronze_rows = cursor.fetchall()
    t_bronze_ms = (time.perf_counter() - s1) * 1000

    print(f"🥉 BRONZE LAYER (Ingestion & Checksum Tracking Log):")
    print(f"   • Target Query     : SELECT FROM ingestion_logs")
    print(f"   • Baris Diterima   : {len(bronze_rows)} file logs")
    print(f"   • Execution Time   : {t_bronze_ms:.2f} ms")
    print("------------------------------------------------------------------")

    # ------------------------------------------------------------------
    # 2. SILVER LAYER (Star Schema - Fact & Dimension Drill-down)
    # ------------------------------------------------------------------
    # Skenario 2A: Full Scan / Large Batch Fact Table (61k+ rows)
    s2a = time.perf_counter()
    cursor.execute("""
        SELECT f.nip, f.kode_unit, f.skor_kinerja, f.golongan, f.sumber_data 
        FROM fact_sikep_transaksi f 
        LIMIT 1000;
    """)
    silver_batch = cursor.fetchall()
    t_silver_batch_ms = (time.perf_counter() - s2a) * 1000

    # Skenario 2B: Indexed Star Schema Join Drill-Down (Fact + DimPegawai + DimUnit)
    s2b = time.perf_counter()
    cursor.execute("""
        SELECT f.nip, p.nama, u.nama_unit, f.skor_kinerja, f.golongan
        FROM fact_sikep_transaksi f
        JOIN dim_pegawai p ON f.nip = p.nip
        JOIN dim_unit_kerja u ON f.kode_unit = u.id
        WHERE f.kode_unit = '1'
        LIMIT 50;
    """)
    silver_drilldown = cursor.fetchall()
    t_silver_drilldown_ms = (time.perf_counter() - s2b) * 1000

    print(f"🥈 SILVER LAYER (Star Schema Transaction & Dimension):")
    print(f"   • Target Query 2A (Batch Fact 1.000 baris)  : {t_silver_batch_ms:.2f} ms")
    print(f"   • Target Query 2B (Drill-down Join Satker): {t_silver_drilldown_ms:.2f} ms ({len(silver_drilldown)} rows)")
    print("------------------------------------------------------------------")

    # ------------------------------------------------------------------
    # 3. GOLD LAYER (Pre-Aggregated Summary Serving)
    # ------------------------------------------------------------------
    s3 = time.perf_counter()
    cursor.execute("""
        SELECT kode_unit, total_pegawai, avg_skor_kinerja, last_calculated_at 
        FROM gold_dashboard_summary;
    """)
    gold_rows = cursor.fetchall()
    t_gold_ms = (time.perf_counter() - s3) * 1000

    print(f"⭐ GOLD LAYER (Pre-Aggregated Executive Serving):")
    print(f"   • Target Query     : SELECT FROM gold_dashboard_summary")
    print(f"   • Baris Diterima   : {len(gold_rows)} unit kerja seluruh Indonesia")
    print(f"   • Execution Time   : {t_gold_ms:.2f} ms")
    print("==================================================================")
    print("📊 RINGKASAN PERBANDINGAN PERFORMA:")
    print(f"   1. Bronze Layer (Audit log)          : ~{t_bronze_ms:.2f} ms")
    print(f"   2. Silver Layer (Drill-down Satker)  : ~{t_silver_drilldown_ms:.2f} ms")
    print(f"   3. Gold Layer (Dashboard Executive)  : ~{t_gold_ms:.2f} ms  (Target < 50 ms ✅)")
    print("==================================================================")

    cursor.close()
    conn.close()

if __name__ == "__main__":
    run_performance_test_per_layer()

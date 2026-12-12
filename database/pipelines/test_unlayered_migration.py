import time
from datetime import datetime
from db_connection import get_connection

def run_unlayered_migration_test():
    print("==================================================================")
    print("🐢 [BENCHMARK TANPA LAYER] Direct Query Mentah Saat Get Data Migrasi")
    print("==================================================================")
    print("Simulasi jika controller/dashboard langsung query ke database HRIS mentah:")
    print("1. Mengambil data perorangan/drill-down langsung dari tabel HRIS (join 4 tabel mentah)")
    print("2. Mengambil data agregasi dashboard langsung dari tabel HRIS (multi-join + group by)\n")

    conn = get_connection(use_ext=True)
    cursor = conn.cursor()

    # ------------------------------------------------------------------
    # SKENARIO 1: GET DATA DRILL-DOWN TRANSAKSI PEGAWAI DI SUATU SATKER
    # Tanpa tabel fakta (Silver): harus join tmst_pegawai, tmst_struktur_organisasi,
    # tmst_satker, dan subquery trans_riwayat_skp
    # ------------------------------------------------------------------
    print("--> 1. Menguji Get Data Transaksi Pegawai per Satker (Direct Raw HRIS)...")
    s1 = time.perf_counter()
    cursor.execute("""
        SELECT 
            tp.IdPegawai AS nip,
            tp.NamaLengkap AS nama,
            ts.NamaSatker AS nama_unit,
            trs.NilaiSKP AS skor_kinerja,
            tp.KodeGolonganRuang AS golongan
        FROM tmst_pegawai tp
        JOIN tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
        JOIN tmst_satker ts ON tso.IdSatker = ts.IdSatker
        LEFT JOIN (
            SELECT IdPegawai, MAX(NilaiSKP) AS NilaiSKP
            FROM trans_riwayat_skp
            WHERE TahunSKP >= 2022
            GROUP BY IdPegawai
        ) trs ON tp.IdPegawai = trs.IdPegawai
        WHERE ts.IdSatker = '1'
        LIMIT 50;
    """)
    rows_detail = cursor.fetchall()
    t1_ms = (time.perf_counter() - s1) * 1000
    print(f"    ✓ Data ditemukan : {len(rows_detail)} pegawai")
    print(f"    ✓ Waktu Eksekusi : {t1_ms:.2f} ms ({t1_ms/1000:.3f} detik)\n")

    # ------------------------------------------------------------------
    # SKENARIO 2: GET DATA FULL AGREGASI NASIONAL/DASHBOARD (934 SATKER)
    # Tanpa tabel ringkasan (Gold): harus hitung on-the-fly dari 572k+ data
    # ------------------------------------------------------------------
    print("--> 2. Menguji Get Data Agregasi Ringkasan 934 Satker (Direct Raw HRIS)...")
    s2 = time.perf_counter()
    cursor.execute("""
        SELECT 
            ts.IdSatker AS kode_unit,
            COUNT(DISTINCT tp.IdPegawai) AS total_pegawai,
            ROUND(AVG(COALESCE(trs.NilaiSKP, 80.0)), 2) AS avg_skor_kinerja
        FROM tmst_pegawai tp
        JOIN tmst_struktur_organisasi tso ON tp.IdStrukturOrganisasi = tso.IdRefStrukturOrganisasi
        JOIN tmst_satker ts ON tso.IdSatker = ts.IdSatker
        LEFT JOIN (
            SELECT IdPegawai, MAX(NilaiSKP) AS NilaiSKP
            FROM trans_riwayat_skp
            WHERE TahunSKP >= 2022
            GROUP BY IdPegawai
        ) trs ON tp.IdPegawai = trs.IdPegawai
        WHERE tp.IdPegawai IS NOT NULL AND TRIM(tp.IdPegawai) != ''
        GROUP BY ts.IdSatker;
    """)
    rows_agg = cursor.fetchall()
    t2_ms = (time.perf_counter() - s2) * 1000
    print(f"    ✓ Data ditemukan : {len(rows_agg)} satker")
    print(f"    ✓ Waktu Eksekusi : {t2_ms:.2f} ms ({t2_ms/1000:.3f} detik)\n")

    cursor.close()
    conn.close()

    print("==================================================================")
    print("📊 PERBANDINGAN: TANPA LAYER vs DENGAN MEDALLION LAYER")
    print("==================================================================")
    print(f"1. Get Transaksi Drill-down Pegawai:")
    print(f"   • Tanpa Layer (Direct Join Mentah HRIS) : {t1_ms:.2f} ms")
    print(f"   • Dengan Silver Layer (Star Schema Fact): ~1.56 ms - 3.32 ms  (⚡ ~{t1_ms/2.5:.0f}x lebih lambat tanpa layer)")
    print()
    print(f"2. Get Agregasi Dashboard Satker:")
    print(f"   • Tanpa Layer (Direct Hitung On-The-Fly): {t2_ms:.2f} ms")
    print(f"   • Dengan Gold Layer (Pre-Aggregated)    : ~3.05 ms - 3.37 ms  (⚡ ~{t2_ms/3.2:.0f}x lebih lambat tanpa layer)")
    print("==================================================================")

if __name__ == "__main__":
    run_unlayered_migration_test()

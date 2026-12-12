import os
import glob
import hashlib
from datetime import datetime
from db_connection import get_connection

def compute_md5(filepath: str) -> str:
    hasher = hashlib.md5()
    with open(filepath, "rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            hasher.update(chunk)
    return hasher.hexdigest()

def detect_entity_type(header_set: set) -> str:
    if {"IdPegawai", "NamaLengkap", "NIPBaru"}.issubset(header_set):
        return "tmst_pegawai"
    if {"IdSatker", "NamaSatker"}.issubset(header_set):
        return "tmst_satker"
    if {"IdRefStrukturOrganisasi", "IdSatker"}.issubset(header_set):
        return "tmst_struktur_organisasi"
    if {"IdNamaJabatan", "NamaJabatan"}.issubset(header_set):
        return "tref_jabatan"
    if {"IdPegawai", "TahunSKP", "NilaiSKP"}.issubset(header_set):
        return "trans_riwayat_skp"
    return "unknown"

def run_bronze_ingestion():
    print("==================================================")
    print("🥉 [BRONZE LAYER] Ingestion & Checksum Tracking")
    print("==================================================")
    start_time = datetime.now()

    conn = get_connection()
    cursor = conn.cursor()

    raw_dir = os.path.join(os.path.dirname(__file__), "raw_data")
    csv_files = sorted(glob.glob(os.path.join(raw_dir, "*.csv")))
    print(f"Found {len(csv_files)} CSV files in {raw_dir}")

    processed_count = 0
    skipped_count = 0

    for filepath in csv_files:
        filename = os.path.basename(filepath)
        file_hash = compute_md5(filepath)

        # Check ingestion_logs
        cursor.execute(
            "SELECT status FROM ingestion_logs WHERE file_hash = %s AND status = 'SUCCESS' LIMIT 1",
            (file_hash,)
        )
        row = cursor.fetchone()
        if row:
            print(f"  ⏩ Skipping {filename} (Already ingested with matching MD5: {file_hash[:8]}...)")
            skipped_count += 1
            continue

        # Inspect header
        import csv
        with open(filepath, "r", encoding="utf-8", errors="ignore") as fp:
            reader = csv.reader(fp)
            try:
                headers = set(next(reader))
            except StopIteration:
                headers = set()

        entity_type = detect_entity_type(headers)

        # Count total rows
        row_count = 0
        with open(filepath, "r", encoding="utf-8", errors="ignore") as fp:
            row_count = max(0, sum(1 for _ in fp) - 1)

        print(f"  📥 Ingesting {filename} -> Type: [{entity_type}], Rows: {row_count}")

        cursor.execute(
            """
            INSERT INTO ingestion_logs (file_name, file_hash, status, row_count, processed_at, created_at, updated_at)
            VALUES (%s, %s, 'SUCCESS', %s, NOW(), NOW(), NOW())
            """,
            (filename, file_hash, row_count)
        )
        processed_count += 1

    cursor.close()
    conn.close()

    duration = (datetime.now() - start_time).total_seconds()
    print(f"✅ Bronze Ingestion complete: {processed_count} files processed, {skipped_count} skipped in {duration:.2f}s.")

if __name__ == "__main__":
    run_bronze_ingestion()

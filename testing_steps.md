Viewed web.php:30-55
Viewed web.php:1-10
Edited web.php
Edited web.php
Ran command: `php artisan route:list`

### Step-by-Step Test Plan

#### Phase 1: Verify Elimination of "Kelola Pegawai" (Clean Separation from HR System)
1. **Check Route Registration**:
   ```bash
   php artisan route:list | grep pegawai
   ```
   *Expected outcome:* Returns no routes for `pegawai.*` or `PegawaiController`.
2. **Web Browser / HTTP Check**:
   - Access `http://127.0.0.1:8000/pegawai` $\rightarrow$ Expect `404 Not Found`.
   - Access `http://127.0.0.1:8000/dashboard` $\rightarrow$ Confirm sidebar no longer contains the "Kelola Pegawai" navigation item.

---

#### Phase 2: Test Bronze Layer (Ingestion & Checksum Tracking)
1. **Verify Ingestion Tracking Table**:
   ```bash
   php artisan tinker --execute="echo DB::table('ingestion_logs')->select('file_name', 'status', 'row_count')->get();"
   ```
   *Expected outcome:* Displays rows for each ingested raw CSV with status `SUCCESS` and valid row counts.
2. **Test Incremental Load (MD5 Skipping)**:
   ```bash
   php artisan data:pipeline-run
   ```
   *Expected outcome:* Step 1 logs `Skipping <file_name> (Already ingested with matching MD5: ...)` and reports `0 files processed, 5 skipped`.

---

#### Phase 3: Test Silver Layer (Data Quality, Quarantine & Star Schema)
1. **Verify Quarantine Routing**:
   ```bash
   php artisan tinker --execute="echo 'Quarantine count: ' . DB::table('quarantine_logs')->count() . PHP_EOL; echo 'Sample reason: ' . DB::table('quarantine_logs')->value('reason');"
   ```
   *Expected outcome:* Non-standard/corrupted records are captured in `quarantine_logs` with a descriptive reason (e.g. `INVALID_NIP_FORMAT`).
2. **Verify Star Schema Dimensions and Fact Table**:
   ```bash
   php artisan tinker --execute="
   echo 'dim_pegawai: ' . DB::table('dim_pegawai')->count() . PHP_EOL;
   echo 'dim_unit_kerja: ' . DB::table('dim_unit_kerja')->count() . PHP_EOL;
   echo 'dim_jabatan: ' . DB::table('dim_jabatan')->count() . PHP_EOL;
   echo 'fact_sikep_transaksi: ' . DB::table('fact_sikep_transaksi')->count() . PHP_EOL;
   "
   ```
   *Expected outcome:* All dimension and fact counts match data sizes (~60k+ records, zero unhandled crash).
3. **Test Hybrid Sync Protection (`WEB_CRUD` vs `HRIS_BATCH`)**:
   - Manually insert or tag a test record in `fact_sikep_transaksi` with `sumber_data = 'WEB_CRUD'` and custom `skor_kinerja = 99.99`.
   - Re-run `php artisan data:pipeline-run`.
   - Inspect the record: `skor_kinerja` must remain `99.99` and not be overwritten by `HRIS_BATCH`.

---

#### Phase 4: Test Gold Layer & Dashboard Performance Target
1. **Verify Pre-Aggregated Summary Table**:
   ```bash
   php artisan tinker --execute="echo DB::table('gold_dashboard_summary')->take(3)->get();"
   ```
   *Expected outcome:* Valid entries with calculated `total_pegawai` and `avg_skor_kinerja`.
2. **Benchmark Query Performance (< 50ms requirement)**:
   ```bash
   php artisan tinker --execute="
   \$start = microtime(true);
   \$data = DB::table('gold_dashboard_summary')->get();
   \$ms = (microtime(true) - \$start) * 1000;
   echo 'Gold query time: ' . round(\$ms, 2) . ' ms (Count: ' . count(\$data) . ')' . PHP_EOL;
   "
   ```
   *Expected outcome:* Query completes well under 50ms.

---
*Skipped: Did not generate automatic unit test files (e.g. PHPUnit/Pest test suites) to keep test footprint minimal.*  
*Risk: If database connection config changes, ensure `.env` matches in both Laravel and Python pipelines.*

Viewed ExampleTest.php:1-17
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class RunDataPipeline extends Command
{
    protected $signature = 'data:pipeline-run';
    protected $description = 'Run Automated Medallion Data Processing Pipeline for SIKEP (Bronze -> Silver -> Gold)';

    public function handle()
    {
        $this->info('🚀 Starting SIKEP Medallion Data Engineering Pipeline...');

        $baseDir = base_path('database/pipelines');
        $pythonBin = file_exists("{$baseDir}/venv/bin/python") 
            ? "{$baseDir}/venv/bin/python" 
            : "python3";

        // 1. Bronze Layer (Checksum Tracking & Ingestion Logs)
        $this->line("\n[Step 1/3] Bronze Layer: Ingestion & Checksum Tracking...");
        $res1 = Process::path($baseDir)->run("{$pythonBin} ingest_bronze.py");
        if ($res1->failed()) {
            $this->error("Bronze Layer failed: \n" . $res1->errorOutput());
            return 1;
        }
        $this->info(trim($res1->output()));

        // 2. Silver Layer (Data Quality, Quarantine & Star Schema)
        $this->line("\n[Step 2/3] Silver Layer: Quality Rules, Quarantine & Star Schema Transformation...");
        $res2 = Process::path($baseDir)->run("{$pythonBin} ingest_silver.py");
        if ($res2->failed()) {
            $this->error("Silver Layer failed: \n" . $res2->errorOutput());
            return 1;
        }
        $this->info(trim($res2->output()));

        // 3. Gold Layer (Pre-Aggregation & Serving Layer)
        $this->line("\n[Step 3/3] Gold Layer: Pre-Aggregated Summary Serving Tables...");
        $res3 = Process::path($baseDir)->run("{$pythonBin} aggregate_gold.py");
        if ($res3->failed()) {
            $this->error("Gold Layer failed: \n" . $res3->errorOutput());
            return 1;
        }
        $this->info(trim($res3->output()));

        // ponytail: flush application cache so dashboard immediately reflects latest pipeline batch
        \Illuminate\Support\Facades\Cache::flush();
        $this->info('⚡ Application cache cleared (Dashboard, Performance, Pensiun synchronized).');

        $this->newLine();
        $this->info('✅ Full Medallion Pipeline executed successfully!');
        return 0;
    }
}

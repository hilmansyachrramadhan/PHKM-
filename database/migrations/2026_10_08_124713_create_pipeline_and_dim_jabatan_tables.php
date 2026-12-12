<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ingestion Logs (Bronze Layer tracking)
        Schema::create('ingestion_logs', function (Blueprint $table) {
            $table->id();
            $table->string('file_name')->index();
            $table->string('file_hash', 32)->index();
            $table->enum('status', ['PENDING', 'PROCESSING', 'SUCCESS', 'FAILED'])->default('PENDING');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // 2. Quarantine Logs (Silver Layer bad/orphan data routing)
        Schema::create('quarantine_logs', function (Blueprint $table) {
            $table->id();
            $table->string('file_name')->nullable()->index();
            $table->json('raw_payload');
            $table->string('reason')->index();
            $table->timestamps();
        });

        // 3. Dimension Jabatan (Star Schema)
        Schema::create('dim_jabatan', function (Blueprint $table) {
            $table->string('id', 50)->primary();
            $table->string('nama_jabatan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dim_jabatan');
        Schema::dropIfExists('quarantine_logs');
        Schema::dropIfExists('ingestion_logs');
    }
};

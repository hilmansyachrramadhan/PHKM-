<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fact_sikep_transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 25)->index();
            $table->string('kode_unit', 50)->index();
            $table->decimal('skor_kinerja', 8, 2)->nullable();
            $table->string('golongan', 50)->nullable();
            $table->enum('sumber_data', ['HRIS_BATCH', 'WEB_CRUD'])->default('HRIS_BATCH');
            $table->timestamps();

            // Unique key for fast idempotent upserts
            $table->unique(['nip', 'kode_unit'], 'uniq_nip_unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fact_sikep_transaksi');
    }
};

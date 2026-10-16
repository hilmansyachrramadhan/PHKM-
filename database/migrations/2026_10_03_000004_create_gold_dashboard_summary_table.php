<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_dashboard_summary', function (Blueprint $table) {
            $table->string('kode_unit', 50)->primary();
            $table->integer('total_pegawai')->default(0);
            $table->decimal('avg_skor_kinerja', 8, 2)->nullable();
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_dashboard_summary');
    }
};

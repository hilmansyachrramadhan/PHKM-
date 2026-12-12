<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_durasi_layanan', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun_sk')->index();
            $table->string('kode_unit', 50)->nullable()->index();
            $table->integer('total_layanan')->default(0);
            $table->integer('count_pelantikan')->default(0);
            $table->bigInteger('sum_sk_pelantikan')->default(0);
            $table->integer('count_spmt')->default(0);
            $table->bigInteger('sum_sk_spmt')->default(0);
            $table->integer('count_spmj')->default(0);
            $table->bigInteger('sum_sk_spmj')->default(0);
            $table->integer('count_tmt')->default(0);
            $table->bigInteger('sum_sk_tmt')->default(0);
            $table->integer('sla_lte_14')->default(0);
            $table->integer('sla_15_30')->default(0);
            $table->integer('sla_31_60')->default(0);
            $table->integer('sla_gt_60')->default(0);
            $table->timestamps();

            $table->index(['tahun_sk', 'kode_unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_durasi_layanan');
    }
};

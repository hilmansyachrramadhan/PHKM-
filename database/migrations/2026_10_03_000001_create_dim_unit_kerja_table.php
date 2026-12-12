<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dim_unit_kerja', function (Blueprint $table) {
            $table->string('id', 50)->primary(); // e.g. KodeSatker / IdSatker
            $table->string('nama_unit', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dim_unit_kerja');
    }
};

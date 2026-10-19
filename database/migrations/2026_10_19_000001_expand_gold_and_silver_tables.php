<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expand dim_pegawai
        Schema::table('dim_pegawai', function (Blueprint $table) {
            $table->string('id_pegawai', 50)->nullable()->after('nip')->index();
            $table->date('tanggal_lahir')->nullable()->after('jenis_kelamin');
            $table->string('kode_golongan', 50)->nullable()->after('tanggal_lahir')->index();
            $table->string('id_jabatan', 50)->nullable()->after('kode_golongan');
            $table->string('nama_jabatan', 255)->nullable()->after('id_jabatan');
            $table->string('is_jabatan_teknis', 5)->default('N')->after('nama_jabatan')->index();
            $table->string('id_tingkat_pendidikan', 50)->nullable()->after('is_jabatan_teknis');
            $table->string('nama_pendidikan', 100)->nullable()->after('id_tingkat_pendidikan');
            $table->integer('urutan_pendidikan')->default(99)->after('nama_pendidikan');
            $table->string('jenis_pegawai', 100)->nullable()->after('urutan_pendidikan');
            $table->integer('status_pegawai')->nullable()->after('jenis_pegawai')->index();
            $table->string('kode_unit', 50)->nullable()->after('status_pegawai')->index();
            $table->integer('thn_masa_kerja')->default(0)->after('kode_unit');
            $table->text('kegemaran_hobi')->nullable()->after('thn_masa_kerja');
            $table->text('ciri_khusus')->nullable()->after('kegemaran_hobi');
            $table->string('nik', 50)->nullable()->after('ciri_khusus');
        });

        // 2. Expand dim_unit_kerja
        Schema::table('dim_unit_kerja', function (Blueprint $table) {
            $table->string('kode_satker', 50)->nullable()->after('nama_unit');
            $table->string('id_pulau', 20)->nullable()->after('kode_satker');
            $table->string('blok_pulau', 50)->nullable()->after('id_pulau');
            $table->string('id_lokasi', 50)->nullable()->after('blok_pulau');
            $table->string('nama_lokasi', 100)->nullable()->after('id_lokasi');
            $table->string('id_banding', 50)->nullable()->after('nama_lokasi')->index();
            $table->string('nama_banding', 255)->nullable()->after('id_banding');
            $table->string('id_banding_lingkungan_peradilan', 50)->nullable()->after('nama_banding')->index();
            $table->decimal('latitude', 11, 8)->nullable()->after('id_banding_lingkungan_peradilan');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
        });

        // 3. Create gold_performance_summary
        Schema::create('gold_performance_summary', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun_skp')->index();
            $table->string('kode_unit', 50)->nullable()->index();
            $table->string('predikat_kinerja', 100)->nullable();
            $table->string('rating_hasil', 100)->nullable();
            $table->string('rating_perilaku', 100)->nullable();
            $table->integer('total')->default(0);
            $table->timestamps();

            $table->index(['tahun_skp', 'kode_unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_performance_summary');

        Schema::table('dim_unit_kerja', function (Blueprint $table) {
            $table->dropColumn([
                'kode_satker', 'id_pulau', 'blok_pulau', 'id_lokasi', 'nama_lokasi',
                'id_banding', 'nama_banding', 'id_banding_lingkungan_peradilan',
                'latitude', 'longitude'
            ]);
        });

        Schema::table('dim_pegawai', function (Blueprint $table) {
            $table->dropColumn([
                'id_pegawai', 'tanggal_lahir', 'kode_golongan', 'id_jabatan',
                'nama_jabatan', 'is_jabatan_teknis', 'id_tingkat_pendidikan',
                'nama_pendidikan', 'urutan_pendidikan', 'jenis_pegawai',
                'status_pegawai', 'kode_unit', 'thn_masa_kerja',
                'kegemaran_hobi', 'ciri_khusus', 'nik'
            ]);
        });
    }
};

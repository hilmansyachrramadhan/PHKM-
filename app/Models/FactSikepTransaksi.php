<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactSikepTransaksi extends Model
{
    protected $table = 'fact_sikep_transaksi';

    protected $fillable = [
        'nip',
        'kode_unit',
        'skor_kinerja',
        'golongan',
        'sumber_data',
    ];

    protected $casts = [
        'skor_kinerja' => 'float',
    ];

    public function pegawai()
    {
        return $this->belongsTo(DimPegawai::class, 'nip', 'nip');
    }

    public function unitKerja()
    {
        return $this->belongsTo(DimUnitKerja::class, 'kode_unit', 'id');
    }
}

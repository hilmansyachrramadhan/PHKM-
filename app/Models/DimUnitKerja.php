<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimUnitKerja extends Model
{
    protected $table = 'dim_unit_kerja';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'nama_unit',
    ];

    public function transaksi()
    {
        return $this->hasMany(FactSikepTransaksi::class, 'kode_unit', 'id');
    }

    public function goldSummary()
    {
        return $this->hasOne(GoldDashboardSummary::class, 'kode_unit', 'id');
    }
}

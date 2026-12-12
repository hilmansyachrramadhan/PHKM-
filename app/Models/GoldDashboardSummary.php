<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldDashboardSummary extends Model
{
    protected $table = 'gold_dashboard_summary';
    protected $primaryKey = 'kode_unit';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'kode_unit',
        'total_pegawai',
        'avg_skor_kinerja',
        'last_calculated_at',
    ];

    protected $casts = [
        'total_pegawai' => 'integer',
        'avg_skor_kinerja' => 'float',
        'last_calculated_at' => 'datetime',
    ];

    public function unitKerja()
    {
        return $this->belongsTo(DimUnitKerja::class, 'kode_unit', 'id');
    }
}

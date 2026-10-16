<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimPegawai extends Model
{
    protected $table = 'dim_pegawai';
    protected $primaryKey = 'nip';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'nip',
        'nama',
        'jenis_kelamin',
    ];

    public function transaksi()
    {
        return $this->hasMany(FactSikepTransaksi::class, 'nip', 'nip');
    }
}

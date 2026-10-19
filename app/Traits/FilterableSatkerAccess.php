<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait FilterableSatkerAccess
{
    /**
     * Local Scope untuk memfilter data Satker berdasarkan hak akses (Level Satker User).
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string|int|null $searchIdSatker ID Satker yang sedang dicari (dari parameter pencarian)
     * @param string|null $tableNameOpsional Jika butuh specify nama tabel
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFilterSatker(Builder $query, $tableNameOpsional = 'tmst_satker')
    {
        $idSatker = session('idSatker');
        $levelSatker = session('levelSatker');

        $accesAll = session('accesAll');

        // LOGIC UNTUK ESELON 1
        if ($levelSatker == 1 || $accesAll) {
            $idSatkerBUA_Bawas_MA = [
                config('sikep.idSatkerBUA'),
                config('sikep.idSatkerBawas'),
                config('sikep.idSatkerMA')
            ];

            if (in_array($idSatker, $idSatkerBUA_Bawas_MA)) {
                // Return all satker
                return $query;
            } elseif ($idSatker == config('sikep.idSatkerBadilag')) {
                $query->where(function ($q) use ($idSatker, $tableNameOpsional) {
                    $q->where('IdBandingLingkunganPeradilan', config('sikep.idLingkunganAgama'))
                        ->orWhere($tableNameOpsional . '.IdSatker', $idSatker);
                });
            } elseif ($idSatker == config('sikep.idSatkerBadilum')) {
                $query->where(function ($q) use ($idSatker, $tableNameOpsional) {
                    $q->where('IdBandingLingkunganPeradilan', config('sikep.idLingkunganUmum'))
                        ->orWhere($tableNameOpsional . '.IdSatker', $idSatker);
                });
            } elseif ($idSatker == config('sikep.idSatkerBadimiltun')) {
                $lingkunganMiltun = [
                    config('sikep.idLingkunganMiliter'),
                    config('sikep.idLingkunganTUN')
                ];
                $query->where(function ($q) use ($idSatker, $tableNameOpsional, $lingkunganMiltun) {
                    $q->whereIn('IdBandingLingkunganPeradilan', $lingkunganMiltun)
                        ->orWhere($tableNameOpsional . '.IdSatker', $idSatker);
                });
            }
        } elseif ($levelSatker == 2) {
            // LOGIC UNTUK TINGKAT BANDING (Level 2)
            $query->where(function ($q) use ($idSatker, $tableNameOpsional) {
                $q->where('IdBanding', $idSatker)
                    ->orWhere($tableNameOpsional . '.IdSatker', $idSatker);
            });
        } elseif ($levelSatker && $idSatker) {
            // LOGIC DEFAULT (Tingkat Pertama)
            $query->where($tableNameOpsional . '.IdSatker', $idSatker);
        }

        return $query;
    }
}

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
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            $accesAll = session()->has('accesAll') ? (bool) session('accesAll') : (bool) $user->access_all;
            if ($accesAll) {
                return $query;
            }

            $idSatker = session('idSatker') ?? $user->id_satker;

            return $query->where($tableNameOpsional . '.IdSatker', $idSatker);
        }

        $idSatker = session('idSatker');
        $levelSatker = session('levelSatker');
        $accesAll = session('accesAll');

        if (!Auth::guard('sso')->check() && !$idSatker && !$accesAll) {
            return $query;
        }

        if ($accesAll) {
            return $query;
        }

        if ($levelSatker == 1 && in_array($idSatker, [
            config('sikep.idSatkerBUA'),
            config('sikep.idSatkerBawas'),
            config('sikep.idSatkerMA'),
        ])) {
            return $query;
        }

        return $query->where($tableNameOpsional . '.IdSatker', $idSatker);
    }
}

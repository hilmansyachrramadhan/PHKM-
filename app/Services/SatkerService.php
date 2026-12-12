<?php

namespace App\Services;

use App\Models\Satker;

class SatkerService
{
    /**
     * Mengambil daftar satuan kerja dengan filter akses.
     */
    public function getListSatker()
    {
        $list = Satker::filterSatker()
            ->select('IdSatker', 'NamaSatker')
            ->orderBy('NamaSatker', 'asc')
            ->get();

        if ($list->isEmpty() && !session('idSatker')) {
            $list = Satker::select('IdSatker', 'NamaSatker')
                ->orderBy('NamaSatker', 'asc')
                ->get();
        }

        return $list;
    }

    /**
     * Mengambil data satu Satker berdasarkan ID.
     */
    public function getSatkerById($idSatker)
    {
        if (!$idSatker) {
            return null;
        }

        return Satker::where('IdSatker', $idSatker)->first();
    }
}

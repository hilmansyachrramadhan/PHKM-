<?php

namespace App\Services;

use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;

class SkpService
{
    /**
     * Mengambil seluruh data agregasi kinerja SKP berdasarkan filter satker dan tahun.
     */
    public function getPerformanceMetrics($filterSatker = null, $satkerData = null, $filterTahun = null, $pilihanUnitRingkas = 2)
    {
        $baseQuery = DB::connection('mysql_eksternal')->table('trans_riwayat_skp as trs')
            ->join('tmst_pegawai as tp', 'trs.IdPegawai', '=', 'tp.IdPegawai')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker');

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($baseQuery, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                QueryHelper::applyWhereBySatker($baseQuery, $satkerData, 'ts.IdSatker');
            }
        }

        if ($filterTahun) {
            $baseQuery->where('trs.TahunSKP', $filterTahun);
        } else {
            $baseQuery->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025]);
        }

        $skpStats = [
            'total_riwayat' => (clone $baseQuery)->count(),
            'unique_pegawai' => (clone $baseQuery)->distinct('trs.IdPegawai')->count('trs.IdPegawai'),
        ];

        $skpPredikat = (clone $baseQuery)
            ->select('trs.TahunSKP', 'trs.PredikatKinerjaPegawai', DB::raw('count(*) as total'))
            ->whereNotNull('trs.PredikatKinerjaPegawai')
            ->groupBy('trs.TahunSKP', 'trs.PredikatKinerjaPegawai')
            ->orderBy('trs.TahunSKP', 'DESC')
            ->get();

        $skpPerilaku = (clone $baseQuery)
            ->select('trs.TahunSKP', 'trs.RatingPerilakuKerja', DB::raw('count(*) as total'))
            ->whereNotNull('trs.RatingPerilakuKerja')
            ->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025])
            ->groupBy('trs.TahunSKP', 'trs.RatingPerilakuKerja')
            ->get();

        $skpHasil = (clone $baseQuery)
            ->select('trs.TahunSKP', 'trs.RatingHasilKerja', DB::raw('count(*) as total'))
            ->whereNotNull('trs.RatingHasilKerja')
            ->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025])
            ->groupBy('trs.TahunSKP', 'trs.RatingHasilKerja')
            ->get();

        return [
            'skp_stats' => $skpStats,
            'skp_predikat' => $skpPredikat,
            'skp_hasil' => $skpHasil,
            'skp_perilaku' => $skpPerilaku,
        ];
    }
}

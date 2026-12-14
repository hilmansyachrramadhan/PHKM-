<?php

namespace App\Services;

use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;

class SpatialService
{
    /**
     * Mengambil sebaran wilayah kerja berdasarkan blok pulau besar.
     */
    public function getSebaranPulau($filterSatker = null, $satkerData = null, $pilihanUnitRingkas = 2)
    {
        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->join('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->join('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->select(
                DB::raw("
                    CASE 
                        WHEN ts.IdPulau IN ('1') THEN 'Sumatra'
                        WHEN ts.IdPulau IN ('2') THEN 'Jawa'
                        WHEN ts.IdPulau IN ('10', '9', '3') THEN 'Bali, NTB, NTT'
                        WHEN ts.IdPulau IN ('4') THEN 'Kalimantan'
                        WHEN ts.IdPulau IN ('5', '6') THEN 'Sulawesi-Maluku'
                        WHEN ts.IdPulau IN ('7') THEN 'Papua'
                        ELSE 'Lainnya'
                    END as blok_pulau"),
                DB::raw('count(tp.IdPegawai) as total')
            )
            ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15]);

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                QueryHelper::applyWhereBySatker($query, $satkerData, 'ts.IdSatker');
            }
        }

        return $query->groupBy('blok_pulau')
            ->orderBy('total', 'desc')
            ->get();
    }

    /**
     * Mengambil sebaran pusat vs kantor wilayah.
     */
    public function getSebaranPusatKantor($filterSatker = null, $satkerData = null, $pilihanUnitRingkas = 2)
    {
        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->join('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->join('tref_lokasi as tl', 'tso.LokasiStrukturOrganisasi', '=', 'tl.IdLokasi')
            ->select(
                DB::raw('count(tp.IdPegawai) as total'),
                'tl.NamaLokasi'
            )
            ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15]);

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                QueryHelper::applyWhereBySatker($query, $satkerData, 'ts.IdSatker');
            }
        }

        return $query->groupBy('tl.NamaLokasi')
            ->orderBy('tl.NamaLokasi', 'desc')
            ->get();
    }

    /**
     * Mengambil titik koordinat Satker beserta jumlah pegawai untuk pemetaan GIS.
     */
    public function getMapCoordinates($filterSatker = null, $satkerData = null, $pilihanUnitRingkas = 2)
    {
        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tmst_struktur_organisasi as tso_base', 'tp.IdStrukturOrganisasi', '=', 'tso_base.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts_base', 'tso_base.IdSatker', '=', 'ts_base.IdSatker')
            ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15, 17, 999]);

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts_base.IdSatker', 'ts_base');
            } else {
                QueryHelper::applyWhereBySatker($query, $satkerData, 'ts_base.IdSatker');
            }
        }

        return $query
            ->leftJoin('tmst_satker as ts2', 'ts_base.IdBanding', '=', 'ts2.IdSatker')
            ->select(
                'ts_base.IdSatker',
                'ts_base.KodeSatker',
                'ts_base.NamaSatker',
                'ts_base.latitude_dec as lat',
                'ts_base.longitude_dec as lng',
                'ts2.NamaSatker as Banding',
                DB::raw('count(tp.IdPegawai) as total_pegawai')
            )
            ->groupBy(
                'ts_base.IdSatker',
                'ts_base.KodeSatker',
                'ts_base.NamaSatker',
                'ts2.NamaSatker',
                'ts_base.latitude_dec',
                'ts_base.longitude_dec'
            )
            ->having('total_pegawai', '>', 0)
            ->get();
    }
}

<?php

namespace App\Services;

use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;

class PensiunService
{
    /**
     * Menghitung proyeksi Top 5 Satker rawan pensiun untuk 3 horizon (T, T+3, T+5).
     */
    public function getTopPensiunMultiHorizon($filterSatker = null, $satkerData = null, $pilihanUnitRingkas = 2)
    {
        $tahunIni = (int) date('Y');
        $tahun3 = $tahunIni + 3;
        $tahun5 = $tahunIni + 5;

        $applySatkerScope = function ($query) use ($filterSatker, $satkerData, $pilihanUnitRingkas) {
            if ($filterSatker && $satkerData) {
                if ($pilihanUnitRingkas == 1) {
                    QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts.IdSatker', 'ts');
                } else {
                    QueryHelper::applyWhereBySatker($query, $satkerData, 'ts.IdSatker');
                }
            }
        };

        $getTop5 = function ($tahun) use ($applySatkerScope) {
            $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
                ->select(
                    'ts.IdSatker',
                    'ts.NamaSatker',
                    DB::raw('COUNT(tp.IdPegawai) as total')
                )
                ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
                ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahun]);

            $applySatkerScope($query);

            return $query->groupBy('ts.IdSatker', 'ts.NamaSatker')
                ->orderBy('total', 'desc')
                ->limit(5)
                ->get();
        };

        // Query sebaran kelompok jabatan pensiun tahun berjalan
        $statsQuery = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tref_kelompok_jabatan as tkj', 'tj.IdKelompokJabatan', '=', 'tkj.IdKelompokJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->select('tkj.NamaKelompokJabatan as label', DB::raw('COUNT(tp.IdPegawai) as jumlah'))
            ->whereNotNull('tkj.NamaKelompokJabatan')
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahunIni]);

        $applySatkerScope($statsQuery);

        $statsJabatan = $statsQuery->groupBy('label')
            ->orderBy('jumlah', 'desc')
            ->get();

        return [
            'tahun_ini' => $tahunIni,
            'tahun_3' => $tahun3,
            'tahun_5' => $tahun5,
            'top_ini' => $getTop5($tahunIni),
            'top_3' => $getTop5($tahun3),
            'top_5' => $getTop5($tahun5),
            'stats_labels' => $statsJabatan->pluck('label'),
            'stats_values' => $statsJabatan->pluck('jumlah'),
        ];
    }

    /**
     * Mengambil daftar rincian pegawai yang pensiun per satker (untuk modal detail).
     */
    public function getDetailSatker($idSatker, $tahun)
    {
        return DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->select(
                'tp.NamaLengkap',
                'tp.NIPBaru',
                'tj.NamaJabatan',
                DB::raw("DATE_FORMAT(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR), '%d-%m-%Y') as TglPensiun")
            )
            ->where('tso.IdSatker', $idSatker)
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahun])
            ->orderBy('TglPensiun', 'asc')
            ->get();
    }

    /**
     * Mengambil data paginasi pegawai untuk tabel rincian pensiun.
     */
    public function getPrediksiPensiunPaginated($filters = [], $perPage = 20)
    {
        $filterSatker = $filters['satker'] ?? null;
        $filterSearch = $filters['search'] ?? null;
        $filterJabatan = $filters['jabatan'] ?? null;
        $tahunTarget = $filters['tahun_target'] ?? date('Y');
        $pilihanUnitRingkas = $filters['pilihanUnitRingkas'] ?? 2;
        $satkerData = $filters['satkerData'] ?? null;

        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->select(
                'tp.IdPegawai',
                'tp.NamaLengkap',
                'tp.NIPBaru',
                'tp.TanggalLahir',
                'tj.NamaJabatan',
                'tj.UsiaPensiunJabatan',
                'ts.NamaSatker',
                DB::raw('DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR) as TanggalPensiun'),
                DB::raw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) as TahunPensiun'),
                DB::raw("DATE_FORMAT(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR), '%d-%m-%Y') as TglPensiunFormatted")
            )
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereNotNull('tp.TanggalLahir')
            ->where('tp.TanggalLahir', '!=', '0000-00-00');

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                QueryHelper::applyWhereBySatker($query, $satkerData, 'ts.IdSatker');
            }
        }

        if (!empty($tahunTarget)) {
            $query->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahunTarget]);
        }

        if (!empty($filterSearch)) {
            $query->where(function ($q) use ($filterSearch) {
                $q->where('tp.NamaLengkap', 'LIKE', "%{$filterSearch}%")
                  ->orWhere('tp.NIPBaru', 'LIKE', "%{$filterSearch}%");
            });
        }

        if (!empty($filterJabatan)) {
            $query->where('tj.NamaJabatan', 'LIKE', "%{$filterJabatan}%");
        }

        return $query->orderBy('TahunPensiun', 'asc')
            ->orderBy('tp.TanggalLahir', 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }
}

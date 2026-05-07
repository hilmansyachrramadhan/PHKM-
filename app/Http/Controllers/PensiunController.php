<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PensiunController extends Controller
{
    /**
     * Page Utama Baru: Menampilkan Top 5 Satker & Provinsi dengan jumlah pensiun terbanyak.
     * Periode: Tahun Ini, 3 Tahun Lagi, dan 5 Tahun Lagi.
     */
    public function topPensiun()
    {
        $tahunIni = date('Y');
        $tahun3   = $tahunIni + 3;
        $tahun5   = $tahunIni + 5;

        // Helper function untuk query Top 5 per tahun target
        $getTop5 = function($tahun) {
            return DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
                ->select(
                    'ts.NamaSatker',
                    'ts.NamaProvinsi',
                    DB::raw('COUNT(tp.IdPegawai) as total')
                )
                ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
                ->whereRaw("YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?", [$tahun])
                ->groupBy('ts.NamaSatker', 'ts.NamaProvinsi')
                ->orderBy('total', 'desc')
                ->limit(5)
                ->get();
        };

        return view('pegawai.top_pensiun', [
            'tahun_ini'   => $tahunIni,
            'tahun_3'     => $tahun3,
            'tahun_5'     => $tahun5,
            'top_ini'     => $getTop5($tahunIni),
            'top_3'       => $getTop5($tahun3),
            'top_5'       => $getTop5($tahun5),
        ]);
    }

    /**
     * Page Detail: Menampilkan daftar rincian pegawai pensiun (Link dari Notifikasi).
     */
    public function index(Request $request)
    {
        // Menangkap input filter dari user
        $filterSatker = $request->input('satker');
        $filterSearch = $request->input('search');
        $tahunTarget  = $request->input('tahun_target', date('Y')); 

        // List Satker untuk dropdown filter
        $listSatker = DB::connection('mysql_eksternal')->table('tmst_satker')
            ->select('IdSatker', 'NamaSatker')
            ->orderBy('NamaSatker', 'asc')
            ->get();

        // --- QUERY 1: DATA TABEL PEGAWAI ---
        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->select(
                'tp.NIPBaru', 
                'tp.NamaLengkap', 
                'tj.NamaJabatan', 
                'tp.TanggalLahir',
                'tj.UsiaPensiunJabatan', 
                'ts.NamaSatker',
                DB::raw("DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR) as TanggalPensiun")
            )
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw("YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?", [$tahunTarget]);

        if ($filterSearch) {
            $query->where(function($q) use ($filterSearch) {
                $q->where('tp.NamaLengkap', 'like', "%{$filterSearch}%")
                  ->orWhere('tp.NIPBaru', 'like', "%{$filterSearch}%");
            });
        }

        if ($filterSatker) {
            $query->where('ts.IdSatker', $filterSatker);
        }

        $dataPensiun = $query->orderBy('TanggalPensiun', 'asc')->paginate(20)->withQueryString();

        // --- QUERY 2: STATISTIK KELOMPOK JABATAN ---
        $statsQuery = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tref_kelompok_jabatan as tkj', 'tj.IdKelompokJabatan', '=', 'tkj.IdKelompokJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->select(
                'tkj.NamaKelompokJabatan as label', 
                DB::raw('COUNT(tp.IdPegawai) as jumlah')
            )
            ->whereNotNull('tkj.NamaKelompokJabatan') 
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw("YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?", [$tahunTarget]);

        if ($filterSatker) { 
            $statsQuery->where('tso.IdSatker', $filterSatker); 
        }

        $statsData = $statsQuery->groupBy('label')->orderBy('jumlah', 'desc')->get();

        return view('pegawai.prediksi_pensiun', [
            'data_pensiun'    => $dataPensiun,
            'list_satker'     => $listSatker,
            'selected_satker' => $filterSatker,
            'selected_tahun'  => $tahunTarget,
            'filter_search'   => $filterSearch,
            'stats_labels'    => $statsData->pluck('label'),
            'stats_values'    => $statsData->pluck('jumlah')
        ]);
    }
}
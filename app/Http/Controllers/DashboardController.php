<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Satker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filterSatker = $request->filled('satker') ? $request->input('satker') : session('idSatker');
        $levelSatker = session('levelSatker') ?? null;
        $filterJenis = $request->input('jenis');

        $pilihanUnitRingkas = $request->input('pilihanUnitRingkas', 2);

        $satkerData = null;
        if ($filterSatker) {
            $satkerData = Satker::where('IdSatker', $filterSatker)->first();
        }

        // ponytail: instant national cache serving (<15ms)
        $cacheKeyNasional = 'dashboard_nasional_payload_' . $pilihanUnitRingkas;
        if (!$filterSatker && Cache::has($cacheKeyNasional)) {
            $cached = Cache::get($cacheKeyNasional);
            $cached['list_satker'] = Satker::filterSatker()
                ->select('IdSatker', 'NamaSatker')
                ->orderBy('NamaSatker', 'asc')
                ->get();
            $cached['selected_satker'] = null;
            $cached['levelSatker'] = $levelSatker;
            return view('halaman_depan', $cached);
        }

        try {
            $listSatker = Satker::filterSatker()
                ->select('IdSatker', 'NamaSatker')
                ->orderBy('NamaSatker', 'asc')
                ->get();

            $totalNasional = DB::connection('mysql_eksternal')->table('tmst_pegawai')
                ->whereIn('StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
                ->count();

            // --- 1. QUERY INSIGHT CENTER (STATIS NASIONAL) ---

            // Sebaran Wilayah Kerja (Statis)
            $sebaranPulau = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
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
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
                ->groupBy('blok_pulau')
                ->orderBy('total', 'desc')
                ->get();

            // Sebaran Wilayah Kerja (Statis)
            $sebaranPusatKantor = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->join('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                ->join('tref_lokasi as tl', 'tso.LokasiStrukturOrganisasi', '=', 'tl.IdLokasi')
                ->select(
                    DB::raw('count(tp.IdPegawai) as total'),
                    'tl.NamaLokasi'
                )
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
                ->groupBy('tl.NamaLokasi')
                ->orderBy('tl.NamaLokasi', 'desc')
                ->get();

            $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->leftJoin('tmst_struktur_organisasi as tso_base', 'tp.IdStrukturOrganisasi', '=', 'tso_base.IdRefStrukturOrganisasi')
                ->leftJoin('tmst_satker as ts_base', 'tso_base.IdSatker', '=', 'ts_base.IdSatker')
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15, 17, 999]);

            if ($filterSatker && $satkerData) {
                if ($pilihanUnitRingkas == 1) {
                    \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts_base.IdSatker', 'ts_base');
                } else {
                    \App\Helpers\QueryHelper::applyWhereBySatker($query, $satkerData, 'ts_base.IdSatker');
                }
            }

            // Sebaran Generasi (Statis Nasional)
            $statistikGenerasi = (clone $query)
                ->select(
                    DB::raw("
                        CASE 
                            WHEN YEAR(tp.TanggalLahir) >= 2013 THEN 'Gen Alpha (2013-Sekarang)'
                            WHEN YEAR(tp.TanggalLahir) BETWEEN 1997 AND 2012 THEN 'Gen Z (1997-2012)'
                            WHEN YEAR(tp.TanggalLahir) BETWEEN 1981 AND 1996 THEN 'Gen Y/Milenial (1981-1996)'
                            WHEN YEAR(tp.TanggalLahir) BETWEEN 1965 AND 1980 THEN 'Gen X (1965-1980)'
                            WHEN YEAR(tp.TanggalLahir) BETWEEN 1946 AND 1964 THEN 'Baby Boomers (1946-1964)'
                            ELSE 'Lainnya'
                        END as label_generasi
                    "),
                    DB::raw('count(*) as total')
                )
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
                ->whereNotNull('tp.TanggalLahir')
                ->where('tp.TanggalLahir', '!=', '0000-00-00')
                ->groupBy('label_generasi')
                ->get();

            // --- TAMBAHAN: JENIS PEGAWAI TOTAL (STATIS NASIONAL TANPA LAINNYA) ---
            $statistikJenisTotal = (clone $query)
                ->join('tref_jenis_pegawai as tjp', 'tp.JenisPegawai', '=', 'tjp.IdJenisPegawai')
                ->select(
                    DB::raw("
                            CASE 
                                WHEN LOWER(tjp.NamaJenisPegawai) LIKE '%pns%' 
                                    OR LOWER(tjp.NamaJenisPegawai) LIKE '%pejabat negara%'
                                    THEN 'PNS'

                                WHEN LOWER(tjp.NamaJenisPegawai) = 'pppk'
                                    THEN 'PPPK'

                                WHEN LOWER(tjp.NamaJenisPegawai) LIKE '%militer%' 
                                    OR LOWER(tjp.NamaJenisPegawai) LIKE '%tni%'
                                    THEN 'TNI'

                                WHEN LOWER(tjp.NamaJenisPegawai) LIKE '%polri%'
                                    THEN 'POLRI'

                                ELSE 'Lainnya'
                            END as kelompok_jenis
                        "),
                    DB::raw('count(tp.IdPegawai) as total')
                )
                ->groupBy('kelompok_jenis')
                ->get()
                ->filter(fn($item) => $item->kelompok_jenis !== 'Lainnya')
                ->values();

            // --- 2. BASE QUERY UNTUK DATA DINAMIS (IKUT FILTER SATKER) ---

            // DATA GOLONGAN ALL (DINAMIS IKUT FILTER)
            $statistikGolonganAll = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->join('tref_golongan_ruang as tgr', 'tp.KodeGolonganRuang', '=', 'tgr.IdGolonganRuang')
                ->select('tgr.KodeGolonganRuang as nama_golongan', DB::raw('count(tp.IdPegawai) as total'))
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
                ->when($filterSatker, function ($q) use ($filterSatker, $satkerData, $pilihanUnitRingkas) {
                    $q->join('tmst_struktur_organisasi as tso_gol', 'tp.IdStrukturOrganisasi', '=', 'tso_gol.IdRefStrukturOrganisasi')
                        ->join('tmst_satker as ts_gol', 'tso_gol.IdSatker', '=', 'ts_gol.IdSatker');
                    if ($pilihanUnitRingkas == 1) {
                        \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($q, $satkerData, 'ts_gol.IdSatker', 'ts_gol');
                    } else {
                        \App\Helpers\QueryHelper::applyWhereBySatker($q, $satkerData, 'ts_gol.IdSatker');
                    }
                    return $q;
                })
                ->groupBy('tgr.IdGolonganRuang', 'tgr.KodeGolonganRuang')
                ->orderBy('tgr.IdGolonganRuang', 'asc')
                ->get();

            // DATA UNTUK 3 CARD UTAMA ATAS
            $cardAtas = [
                'total_aktif' => (clone $query)->count(),
                'total_teknis' => (clone $query)
                    ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                    ->where('tj.IsJabatanTeknis', 'Y')
                    ->count(),
                'total_non_teknis' => (clone $query)
                    ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                    ->where('tj.IsJabatanTeknis', 'N')
                    ->count(),
            ];

            // QUERY MAPPING
            $mapData = (clone $query)
                ->leftJoin('tmst_satker as ts2', 'ts_base.IdBanding', '=', 'ts2.IdSatker')
                ->select('ts_base.IdSatker', 'ts_base.KodeSatker', 'ts_base.NamaSatker', 'ts_base.latitude_dec as lat', 'ts_base.longitude_dec as lng', 'ts2.NamaSatker as Banding', DB::raw('count(tp.IdPegawai) as total_pegawai'))
                ->groupBy('ts_base.IdSatker', 'ts_base.KodeSatker', 'ts_base.NamaSatker', 'ts2.NamaSatker', 'ts_base.latitude_dec', 'ts_base.longitude_dec')
                ->having('total_pegawai', '>', 0)->get();

            $statistikGender = (clone $query)->select('JenisKelamin', DB::raw('count(*) as total'))->groupBy('JenisKelamin')->get();
            $statistikStatus = (clone $query)->leftJoin('tref_status_pegawai as tsp', 'tp.StatusPegawai', '=', 'tsp.IdStatusPegawai')->select(DB::raw('COALESCE(tsp.StatusPegawai, "Tidak Diketahui") as nama_status'), DB::raw('count(*) as total'))->groupBy('tsp.IdStatusPegawai', 'tsp.StatusPegawai')->get();
            $statistikJenis = (clone $query)->leftJoin('tref_jenis_pegawai as tjp', 'tp.JenisPegawai', '=', 'tjp.IdJenisPegawai')->leftJoin('tref_status_pegawai as tsp_active', 'tp.StatusPegawai', '=', 'tsp_active.IdStatusPegawai')->where('tsp_active.isPegawaiActive', 1)->select(DB::raw('COALESCE(tjp.NamaJenisPegawai, "Pejabat Negara") as nama_jenis'), DB::raw('count(*) as total'))->groupBy('tp.JenisPegawai', 'tjp.NamaJenisPegawai')->get();

            $statistikTeknis = (clone $query)
                ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                ->select(
                    DB::raw("CASE 
                        WHEN tj.IsJabatanTeknis = 'Y' THEN 'Pegawai Teknis'
                        WHEN tj.IsJabatanTeknis = 'N' THEN 'Pegawai Non-Teknis'
                        ELSE 'Lainnya / Belum Set'
                    END as label_teknis"),
                    DB::raw('count(tp.IdPegawai) as total')
                )
                ->groupBy('label_teknis')
                ->get();

            // REVISI GOLONGAN DETAIL (PNS, PPPK, DLL)
            $allGolongan = (clone $query)
                ->join('tref_golongan_ruang as tgr_detail', 'tp.KodeGolonganRuang', '=', 'tgr_detail.IdGolonganRuang')
                ->leftJoin('tref_jenis_pegawai as tjp_detail', 'tp.JenisPegawai', '=', 'tjp_detail.IdJenisPegawai')
                ->select(
                    'tgr_detail.KodeGolonganRuang as label',
                    'tjp_detail.NamaJenisPegawai as nama_jenis',
                    DB::raw('count(tp.IdPegawai) as total')
                )
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
                ->groupBy('tgr_detail.KodeGolonganRuang', 'tjp_detail.NamaJenisPegawai', 'tgr_detail.IdGolonganRuang')
                ->orderBy('tgr_detail.IdGolonganRuang', 'asc')
                ->get();

            // --- LOGIKA FILTERING TANPA KOLOM NAMA_PANGKAT ---

            // 1. PNS: Format 1/a, II/b, dsb
            $allowedPNS = ['PNS', 'Pejabat Negara'];
            $golPNS = $allGolongan
                ->filter(function ($item) use ($allowedPNS) {

                    return str_contains($item->label, '/')
                        && in_array($item->nama_jenis, $allowedPNS);
                })

                // gabungkan berdasarkan golongan
                ->groupBy('label')

                // jumlahkan total
                ->map(function ($group) {

                    return (object) [
                        'label' => $group->first()->label,
                        'nama_jenis' => 'PNS',
                        'total' => $group->sum('total'),
                    ];
                })
                ->values();

            // 2. PPPK: Hanya I sampai IX
            $allowedPPPK = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'];
            $golPPPK = $allGolongan->filter(function ($item) use ($allowedPPPK) {
                $jenis = strtolower($item->nama_jenis);

                return $jenis === 'pppk' && in_array($item->label, $allowedPPPK) && in_array($item->label, $allowedPPPK);
            })->values();

            // 3. TNI/MILITER: Ambil semua yang jenisnya TNI/Militer (pake label kode yg ada saja)
            $golMiliter = $allGolongan->filter(function ($item) {
                $jenis = strtolower($item->nama_jenis);

                return str_contains($jenis, 'tni') || str_contains($jenis, 'militer');
            })
                // Kelompokkan berdasarkan label (Nama Pangkat)
                ->groupBy('label')
                // Gabungkan totalnya
                ->map(function ($group) {
                    return (object) [
                        'label' => $group->first()->label,
                        'total' => $group->sum('total'),
                    ];
                })
                ->values();

            // 4. POLRI: Ambil semua yang jenisnya POLRI
            $golPolri = $allGolongan->filter(function ($item) {
                $jenis = strtolower($item->nama_jenis);

                return str_contains($jenis, 'polri');
            })->values();

            // --- UPDATE QUERY PENDIDIKAN (JOIN IdRefTingkatPendidikan & ORDER BY Urutan) ---
            $statistikPendidikan = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->join('tref_tingkat_pendidikan as ttp', 'tp.IdTingkatPendidikan', '=', 'ttp.IdRefTingkatPendidikan')
                ->select('ttp.NamaTingkatPendidikan as label', DB::raw('count(tp.IdPegawai) as total'))
                ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15, 17, 999])
                ->when($filterSatker, function ($q) use ($filterSatker, $satkerData, $pilihanUnitRingkas) {
                    $q->join('tmst_struktur_organisasi as tso_edu', 'tp.IdStrukturOrganisasi', '=', 'tso_edu.IdRefStrukturOrganisasi')
                        ->join('tmst_satker as ts_edu', 'tso_edu.IdSatker', '=', 'ts_edu.IdSatker');
                    if ($pilihanUnitRingkas == 1) {
                        \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($q, $satkerData, 'ts_edu.IdSatker', 'ts_edu');
                    } else {
                        \App\Helpers\QueryHelper::applyWhereBySatker($q, $satkerData, 'ts_edu.IdSatker');
                    }
                    return $q;
                })
                ->groupBy('ttp.IdRefTingkatPendidikan', 'ttp.NamaTingkatPendidikan', 'ttp.UrutanTingkatPendidikan')
                ->orderBy('ttp.UrutanTingkatPendidikan', 'asc')
                ->get();

            $statistikUmur = (clone $query)
                ->select(DB::raw("
                    CASE 
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) < 20 THEN '< 20 Thn'
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 20 AND 29 THEN '20-29 Thn'
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 30 AND 39 THEN '30-39 Thn'
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 40 AND 49 THEN '40-49 Thn'
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 50 AND 58 THEN '50-58 Thn'
                        ELSE '> 58 Thn'
                    END as kelompok_umur,
                    CASE 
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) < 20 THEN 1
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 20 AND 29 THEN 2
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 30 AND 39 THEN 3
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 40 AND 49 THEN 4
                        WHEN TIMESTAMPDIFF(YEAR, TanggalLahir, CURDATE()) BETWEEN 50 AND 58 THEN 5
                        ELSE 6
                    END as urutan,
                    count(*) as total
                "))
                ->whereNotNull('TanggalLahir')
                ->groupBy('kelompok_umur', 'urutan')
                ->orderBy('urutan', 'asc')
                ->get();

            // --- QUERY MASA KERJA (PONYTAIL OPTIMIZATION) ---
            // ponytail: read precalculated thn_masa_kerja from dim_pegawai if available, skipping 88MB join
            $hasDim = Schema::hasTable('dim_pegawai') && DB::table('dim_pegawai')->exists();
            if ($hasDim) {
                $queryMK = DB::table('dim_pegawai as dp')
                    ->select(DB::raw("
                        CASE 
                            WHEN dp.thn_masa_kerja BETWEEN 0 AND 5 THEN '0 - 5 thn'
                            WHEN dp.thn_masa_kerja BETWEEN 6 AND 10 THEN '6 - 10 thn'
                            WHEN dp.thn_masa_kerja BETWEEN 11 AND 15 THEN '11 - 15 thn'
                            WHEN dp.thn_masa_kerja BETWEEN 16 AND 20 THEN '16 - 20 thn'
                            WHEN dp.thn_masa_kerja BETWEEN 21 AND 25 THEN '21 - 25 thn'
                            ELSE '> 25 thn'
                        END AS label
                    "), DB::raw('COUNT(dp.id_pegawai) as total'))
                    ->whereIn('dp.status_pegawai', [1, 2, 3, 5, 6, 9, 14, 15]);

                if ($filterSatker) {
                    $queryMK->where('dp.kode_unit', $filterSatker);
                }

                $statistikMasaKerja = $queryMK->groupBy('label')
                    ->havingRaw('label IS NOT NULL')
                    ->orderByRaw("FIELD(label, '0 - 5 thn', '6 - 10 thn', '11 - 15 thn', '16 - 20 thn', '21 - 25 thn', '> 25 thn')")
                    ->get();
            } else {
                $mkSubquery = DB::connection('mysql_eksternal')->table('trans_riwayat_jabatan')
                    ->select('IdPegawai', DB::raw('TIMESTAMPDIFF(YEAR, MIN(TMTJabatanMulai), NOW()) AS ThnMasaKerja'))
                    ->groupBy('IdPegawai');

                $queryMK = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                    ->leftJoinSub($mkSubquery, 'mk', 'tp.IdPegawai', '=', 'mk.IdPegawai')
                    ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                    ->leftJoin('tmst_satker as ts_mk', 'tso.IdSatker', '=', 'ts_mk.IdSatker')
                    ->select(DB::raw("
                        CASE 
                            WHEN mk.ThnMasaKerja BETWEEN 0 AND 5 THEN '0 - 5 thn'
                            WHEN mk.ThnMasaKerja BETWEEN 6 AND 10 THEN '6 - 10 thn'
                            WHEN mk.ThnMasaKerja BETWEEN 11 AND 15 THEN '11 - 15 thn'
                            WHEN mk.ThnMasaKerja BETWEEN 16 AND 20 THEN '16 - 20 thn'
                            WHEN mk.ThnMasaKerja BETWEEN 21 AND 25 THEN '21 - 25 thn'
                            ELSE '> 25 thn'
                        END AS label
                    "), DB::raw('COUNT(tp.IdPegawai) as total'))
                    ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15]);

                if ($filterSatker && $satkerData) {
                    if ($pilihanUnitRingkas == 1) {
                        \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($queryMK, $satkerData, 'ts_mk.IdSatker', 'ts_mk');
                    } else {
                        \App\Helpers\QueryHelper::applyWhereBySatker($queryMK, $satkerData, 'ts_mk.IdSatker');
                    }
                }

                $statistikMasaKerja = $queryMK->groupBy('label')
                    ->havingRaw('label IS NOT NULL')
                    ->orderByRaw("FIELD(label, '0 - 5 thn', '6 - 10 thn', '11 - 15 thn', '16 - 20 thn', '21 - 25 thn', '> 25 thn')")
                    ->get();
            }

            $auditNull = [
                'hobi_null' => (clone $query)->where(function ($q) {
                    $q->whereNull('KegemaranHobi')->orWhere('KegemaranHobi', '');
                })->count(),
                'ciri_null' => (clone $query)->where(function ($q) {
                    $q->whereNull('CiriKhusus')->orWhere('CiriKhusus', '');
                })->count(),
                'nik_null' => (clone $query)->where(function ($q) {
                    $q->whereNull('NIK')->orWhere('NIK', '0000000000000000');
                })->count(),
            ];
        } catch (\Exception $e) {
            return 'Koneksi Bermasalah: ' . $e->getMessage();
        }

        $viewPayload = array_merge([
            'list_satker' => $listSatker,
            'selected_satker' => $filterSatker,
            'map_data' => $mapData,
            'total_nasional' => $totalNasional,
            'audit_null' => $auditNull,
            'statistik_gender' => $statistikGender,
            'statistik_status' => $statistikStatus,
            'gol_pns' => $golPNS,
            'gol_pppk' => $golPPPK,
            'gol_militer' => $golMiliter,
            'gol_polri' => $golPolri,
            'statistik_umur' => $statistikUmur,
            'statistik_generasi' => $statistikGenerasi,
            'sebaran_pulau' => $sebaranPulau,
            'statistik_jenis_total' => $statistikJenisTotal, // Kirim data Insight Center baru
            'statistik_golongan_all' => $statistikGolonganAll,
            'statistik_jenis' => $statistikJenis,
            'statistik_pendidikan' => $statistikPendidikan,
            'statistik_teknis' => $statistikTeknis,
            'card_atas' => $cardAtas,
            'statistik_masa_kerja' => $statistikMasaKerja,
            'sebaran_pusat_kantor' => $sebaranPusatKantor,
            'levelSatker' => $levelSatker,
        ]);

        if (!$filterSatker) {
            Cache::put($cacheKeyNasional, $viewPayload, 3600);
        }

        return view('halaman_depan', $viewPayload);
    }

    public function performance(Request $request)
    {
        $filterSatker = $request->filled('satker') ? $request->input('satker') : session('idSatker');
        $filterTahun = $request->input('tahun');
        $pilihanUnitRingkas = $request->input('pilihanUnitRingkas', 2);

        $satkerData = null;
        if ($filterSatker) {
            $satkerData = Satker::where('IdSatker', $filterSatker)->first();
        }

        // ponytail: instant performance cache serving (<10ms)
        $cacheKeyPerf = 'performance_page_' . ($filterSatker ?: 'all') . '_' . ($filterTahun ?: 'all') . '_' . $pilihanUnitRingkas;
        if (Cache::has($cacheKeyPerf)) {
            $cached = Cache::get($cacheKeyPerf);
            $cached['list_satker'] = Satker::filterSatker()
                ->select('IdSatker', 'NamaSatker')
                ->orderBy('NamaSatker', 'asc')
                ->get();
            return view('performance_skp', $cached);
        }

        try {
            $listSatker = Satker::filterSatker()
                ->select('IdSatker', 'NamaSatker')
                ->orderBy('NamaSatker', 'asc')
                ->get();

            // ponytail: query pre-aggregated gold_performance_summary for sub-10ms response
            $hasGold = Schema::hasTable('gold_performance_summary') && DB::table('gold_performance_summary')->exists();

            if ($hasGold) {
                $goldQuery = DB::table('gold_performance_summary');

                if ($filterSatker) {
                    $goldQuery->where('kode_unit', $filterSatker);
                }

                if ($filterTahun) {
                    $goldQuery->where('tahun_skp', $filterTahun);
                } else {
                    $goldQuery->whereIn('tahun_skp', [2022, 2023, 2024, 2025]);
                }

                $totalRiwayat = (int) (clone $goldQuery)->sum('total');

                // Cache unique count to avoid scanning 240k rows on every request
                $cacheKeyUnique = 'perf_unique_' . ($filterSatker ?: 'all') . '_' . ($filterTahun ?: 'all') . '_' . $pilihanUnitRingkas;
                $uniquePegawai = Cache::remember($cacheKeyUnique, 86400, function () use ($filterSatker, $satkerData, $pilihanUnitRingkas, $filterTahun) {
                    $baseQuery = DB::connection('mysql_eksternal')->table('trans_riwayat_skp as trs')
                        ->join('tmst_pegawai as tp', 'trs.IdPegawai', '=', 'tp.IdPegawai')
                        ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                        ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker');

                    if ($filterSatker && $satkerData) {
                        if ($pilihanUnitRingkas == 1) {
                            \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($baseQuery, $satkerData, 'ts.IdSatker', 'ts');
                        } else {
                            \App\Helpers\QueryHelper::applyWhereBySatker($baseQuery, $satkerData, 'ts.IdSatker');
                        }
                    }

                    if ($filterTahun) {
                        $baseQuery->where('trs.TahunSKP', $filterTahun);
                    } else {
                        $baseQuery->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025]);
                    }

                    return (clone $baseQuery)->distinct('trs.IdPegawai')->count('trs.IdPegawai');
                });

                $skp_stats = [
                    'total_riwayat' => $totalRiwayat,
                    'unique_pegawai' => $uniquePegawai,
                ];

                $skp_predikat = (clone $goldQuery)
                    ->select('tahun_skp as TahunSKP', 'predikat_kinerja as PredikatKinerjaPegawai', DB::raw('sum(total) as total'))
                    ->whereNotNull('predikat_kinerja')
                    ->where('predikat_kinerja', '!=', 'Belum Set')
                    ->groupBy('tahun_skp', 'predikat_kinerja')
                    ->orderBy('tahun_skp', 'DESC')
                    ->get();

                $skp_perilaku = (clone $goldQuery)
                    ->select('tahun_skp as TahunSKP', 'rating_perilaku as RatingPerilakuKerja', DB::raw('sum(total) as total'))
                    ->whereNotNull('rating_perilaku')
                    ->where('rating_perilaku', '!=', 'Belum Set')
                    ->groupBy('tahun_skp', 'rating_perilaku')
                    ->get();

                $skp_hasil = (clone $goldQuery)
                    ->select('tahun_skp as TahunSKP', 'rating_hasil as RatingHasilKerja', DB::raw('sum(total) as total'))
                    ->whereNotNull('rating_hasil')
                    ->where('rating_hasil', '!=', 'Belum Set')
                    ->groupBy('tahun_skp', 'rating_hasil')
                    ->get();
            } else {
                $baseQuery = DB::connection('mysql_eksternal')->table('trans_riwayat_skp as trs')
                    ->join('tmst_pegawai as tp', 'trs.IdPegawai', '=', 'tp.IdPegawai')
                    ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                    ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker');

                if ($filterSatker && $satkerData) {
                    if ($pilihanUnitRingkas == 1) {
                        \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($baseQuery, $satkerData, 'ts.IdSatker', 'ts');
                    } else {
                        \App\Helpers\QueryHelper::applyWhereBySatker($baseQuery, $satkerData, 'ts.IdSatker');
                    }
                }

                if ($filterTahun) {
                    $baseQuery->where('trs.TahunSKP', $filterTahun);
                } else {
                    $baseQuery->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025]);
                }

                $skp_stats = [
                    'total_riwayat' => (clone $baseQuery)->count(),
                    'unique_pegawai' => (clone $baseQuery)->distinct('trs.IdPegawai')->count('trs.IdPegawai'),
                ];

                $skp_predikat = (clone $baseQuery)
                    ->select('trs.TahunSKP', 'trs.PredikatKinerjaPegawai', DB::raw('count(*) as total'))
                    ->whereNotNull('trs.PredikatKinerjaPegawai')
                    ->groupBy('trs.TahunSKP', 'trs.PredikatKinerjaPegawai')
                    ->orderBy('trs.TahunSKP', 'DESC')
                    ->get();

                $skp_perilaku = (clone $baseQuery)
                    ->select('trs.TahunSKP', 'trs.RatingPerilakuKerja', DB::raw('count(*) as total'))
                    ->whereNotNull('trs.RatingPerilakuKerja')
                    ->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025])
                    ->groupBy('trs.TahunSKP', 'trs.RatingPerilakuKerja')
                    ->get();

                $skp_hasil = (clone $baseQuery)
                    ->select('trs.TahunSKP', 'trs.RatingHasilKerja', DB::raw('count(*) as total'))
                    ->whereNotNull('trs.RatingHasilKerja')
                    ->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025])
                    ->groupBy('trs.TahunSKP', 'trs.RatingHasilKerja')
                    ->get();
            }
        } catch (\Exception $e) {
            return 'Koneksi Database SKP Bermasalah: ' . $e->getMessage();
        }

        $perfPayload = [
            'skp_stats' => $skp_stats,
            'skp_predikat' => $skp_predikat,
            'skp_hasil' => $skp_hasil,
            'skp_perilaku' => $skp_perilaku,
            'list_satker' => $listSatker,
            'selected_satker' => $filterSatker,
            'selected_tahun' => $filterTahun,
        ];

        Cache::put($cacheKeyPerf, $perfPayload, 3600);

        return view('performance_skp', $perfPayload);
    }

    public function exportExcel(Request $request)
    {
        $filterSatker = $request->filled('satker') ? $request->input('satker') : session('idSatker');
        $filterTahun = $request->input('tahun');
        $pilihanUnitRingkas = $request->input('pilihanUnitRingkas', 2);

        $satkerData = null;
        if ($filterSatker) {
            $satkerData = Satker::where('IdSatker', $filterSatker)->first();
        }

        $baseQuery = DB::connection('mysql_eksternal')->table('trans_riwayat_skp as trs')
            ->join('tmst_pegawai as tp', 'trs.IdPegawai', '=', 'tp.IdPegawai')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker');

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($baseQuery, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                \App\Helpers\QueryHelper::applyWhereBySatker($baseQuery, $satkerData, 'ts.IdSatker');
            }
        }

        if ($filterTahun) {
            $baseQuery->where('trs.TahunSKP', $filterTahun);
        } else {
            $baseQuery->whereIn('trs.TahunSKP', [2022, 2023, 2024, 2025]);
        }

        $data = $baseQuery->select(
            'tp.NIPBaru',
            'tp.NamaLengkap',
            'ts.NamaSatker',
            'trs.TahunSKP',
            'trs.RatingHasilKerja',
            'trs.RatingPerilakuKerja',
            'trs.PredikatKinerjaPegawai'
        )
        ->orderBy('trs.TahunSKP', 'desc')
        ->orderBy('ts.NamaSatker', 'asc')
        ->limit(10000) // ponytail: limit for memory-safe xlsx output
        ->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Kinerja SKP');

        $headers = ['No', 'NIP', 'Nama Pegawai', 'Satuan Kerja', 'Tahun SKP', 'Rating Hasil Kerja', 'Rating Perilaku Kerja', 'Predikat Kinerja'];
        $sheet->fromArray([$headers], null, 'A1');

        $rows = [];
        foreach ($data as $index => $item) {
            $rows[] = [
                $index + 1,
                (string) $item->NIPBaru,
                $item->NamaLengkap,
                $item->NamaSatker ?? '-',
                $item->TahunSKP,
                $item->RatingHasilKerja ?? '-',
                $item->RatingPerilakuKerja ?? '-',
                $item->PredikatKinerjaPegawai ?? '-',
            ];
        }

        if (!empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $highestRow = count($rows) + 1;
        for ($r = 2; $r <= $highestRow; $r++) {
            $sheet->getCell("B{$r}")->setValueExplicit($rows[$r - 2][1], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '059669']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ]
        ]);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $satkerLabel = $satkerData ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $satkerData->NamaSatker) : 'SemuaSatker';
        $fileName = 'Performance_SKP_' . $satkerLabel . '_' . ($filterTahun ?: '2022-2025') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

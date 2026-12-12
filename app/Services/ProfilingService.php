<?php

namespace App\Services;

use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;

class ProfilingService
{
    /**
     * Membentuk base query pegawai dengan isolasi status aktif dan scope Satker.
     */
    public function getBaseQuery($filterSatker = null, $satkerData = null, $pilihanUnitRingkas = 2)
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

        return $query;
    }

    /**
     * Menghasilkan ringkasan komprehensif profiling kepegawaian.
     */
    public function getProfilingData($filterSatker = null, $satkerData = null, $pilihanUnitRingkas = 2)
    {
        $query = $this->getBaseQuery($filterSatker, $satkerData, $pilihanUnitRingkas);

        // 1. Total Nasional
        $totalNasional = DB::connection('mysql_eksternal')->table('tmst_pegawai')
            ->whereIn('StatusPegawai', [1, 2, 3, 5, 6, 9, 14, 15])
            ->count();

        // 2. Statistik Generasi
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

        // 3. Statistik Umur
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

        // 4. Jenis Total (PNS, PPPK, TNI, POLRI)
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

        // 5. Gender & Status
        $statistikGender = (clone $query)
            ->select('JenisKelamin', DB::raw('count(*) as total'))
            ->groupBy('JenisKelamin')
            ->get();

        $statistikStatus = (clone $query)
            ->leftJoin('tref_status_pegawai as tsp', 'tp.StatusPegawai', '=', 'tsp.IdStatusPegawai')
            ->select(DB::raw('COALESCE(tsp.StatusPegawai, "Tidak Diketahui") as nama_status'), DB::raw('count(*) as total'))
            ->groupBy('tsp.IdStatusPegawai', 'tsp.StatusPegawai')
            ->get();

        // 6. Teknis vs Non-Teknis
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

        // 7. Cards Atas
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

        // 8. Detail Golongan (PNS, PPPK, Militer, Polri)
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

        $allowedPNS = ['PNS', 'Pejabat Negara'];
        $golPNS = $allGolongan
            ->filter(fn($item) => str_contains($item->label, '/') && in_array($item->nama_jenis, $allowedPNS))
            ->groupBy('label')
            ->map(fn($group) => (object) [
                'label' => $group->first()->label,
                'nama_jenis' => 'PNS',
                'total' => $group->sum('total'),
            ])
            ->values();

        $allowedPPPK = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'];
        $golPPPK = $allGolongan->filter(function ($item) use ($allowedPPPK) {
            $jenis = strtolower($item->nama_jenis);
            return $jenis === 'pppk' && in_array($item->label, $allowedPPPK);
        })->values();

        $golMiliter = $allGolongan->filter(function ($item) {
            $jenis = strtolower($item->nama_jenis);
            return str_contains($jenis, 'tni') || str_contains($jenis, 'militer');
        })
        ->groupBy('label')
        ->map(fn($group) => (object) [
            'label' => $group->first()->label,
            'nama_jenis' => 'TNI/Militer',
            'total' => $group->sum('total'),
        ])
        ->values();

        $golPolri = $allGolongan->filter(fn($item) => str_contains(strtolower($item->nama_jenis), 'polri'))->values();

        // 9. Statistik Pendidikan
        $queryEdu = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->join('tref_tingkat_pendidikan as ttp', 'tp.IdTingkatPendidikan', '=', 'ttp.IdRefTingkatPendidikan')
            ->select('ttp.NamaTingkatPendidikan as label', DB::raw('count(tp.IdPegawai) as total'))
            ->whereIn('tp.StatusPegawai', [1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15, 17, 999]);

        if ($filterSatker && $satkerData) {
            $queryEdu->join('tmst_struktur_organisasi as tso_edu', 'tp.IdStrukturOrganisasi', '=', 'tso_edu.IdRefStrukturOrganisasi')
                     ->join('tmst_satker as ts_edu', 'tso_edu.IdSatker', '=', 'ts_edu.IdSatker');
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($queryEdu, $satkerData, 'ts_edu.IdSatker', 'ts_edu');
            } else {
                QueryHelper::applyWhereBySatker($queryEdu, $satkerData, 'ts_edu.IdSatker');
            }
        }
        $statistikPendidikan = $queryEdu
            ->groupBy('ttp.IdRefTingkatPendidikan', 'ttp.NamaTingkatPendidikan', 'ttp.UrutanTingkatPendidikan')
            ->orderBy('ttp.UrutanTingkatPendidikan', 'asc')
            ->get();

        // 10. Masa Kerja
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
                QueryHelper::applyWhereByTingkatPeradilan($queryMK, $satkerData, 'ts_mk.IdSatker', 'ts_mk');
            } else {
                QueryHelper::applyWhereBySatker($queryMK, $satkerData, 'ts_mk.IdSatker');
            }
        }

        $statistikMasaKerja = $queryMK->groupBy('label')
            ->havingRaw('label IS NOT NULL')
            ->orderByRaw("FIELD(label, '0 - 5 thn', '6 - 10 thn', '11 - 15 thn', '16 - 20 thn', '21 - 25 thn', '> 25 thn')")
            ->get();

        // 11. Audit Null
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

        return [
            'total_nasional' => $totalNasional,
            'card_atas' => $cardAtas,
            'statistik_generasi' => $statistikGenerasi,
            'statistik_umur' => $statistikUmur,
            'statistik_gender' => $statistikGender,
            'statistik_status' => $statistikStatus,
            'statistik_jenis_total' => $statistikJenisTotal,
            'statistik_teknis' => $statistikTeknis,
            'gol_pns' => $golPNS,
            'gol_pppk' => $golPPPK,
            'gol_militer' => $golMiliter,
            'gol_polri' => $golPolri,
            'statistik_pendidikan' => $statistikPendidikan,
            'statistik_masa_kerja' => $statistikMasaKerja,
            'audit_null' => $auditNull,
        ];
    }
}

<?php

namespace App\Services;

use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;

class LayananDurationService
{
    /**
     * Mengambil insight durasi administrasi pelayanan kepegawaian dari tabel Gold.
     */
    public function getDurationInsights($filterSatker = null, $satkerData = null, $tahunAwal = null, $tahunAkhir = null, $pilihanUnitRingkas = 2): array
    {
        $extDb = config('database.connections.mysql_eksternal.database') ?: 'sikep_data';

        $baseQuery = DB::table('gold_durasi_layanan as g')
            ->leftJoin("{$extDb}.tmst_satker as ts", 'g.kode_unit', '=', 'ts.IdSatker');

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                QueryHelper::applyWhereByTingkatPeradilan($baseQuery, $satkerData, 'g.kode_unit', 'ts');
            } else {
                QueryHelper::applyWhereBySatker($baseQuery, $satkerData, 'g.kode_unit');
            }
        }

        if ($tahunAwal && $tahunAkhir && (int) $tahunAwal > (int) $tahunAkhir) {
            [$tahunAwal, $tahunAkhir] = [$tahunAkhir, $tahunAwal];
        }

        if ($tahunAwal) {
            $baseQuery->where('g.tahun_sk', '>=', (int) $tahunAwal);
        }

        if ($tahunAkhir) {
            $baseQuery->where('g.tahun_sk', '<=', (int) $tahunAkhir);
        }

        $summaryRow = (clone $baseQuery)
            ->selectRaw('
                COALESCE(SUM(g.total_layanan), 0) as total_layanan,
                ROUND(SUM(g.sum_sk_pelantikan) / NULLIF(SUM(g.count_pelantikan), 0), 1) as avg_sk_pelantikan,
                ROUND(SUM(g.sum_sk_spmt) / NULLIF(SUM(g.count_spmt), 0), 1) as avg_sk_spmt,
                ROUND(SUM(g.sum_sk_spmj) / NULLIF(SUM(g.count_spmj), 0), 1) as avg_sk_spmj,
                ROUND(SUM(g.sum_sk_tmt) / NULLIF(SUM(g.count_tmt), 0), 1) as avg_sk_tmt,
                COALESCE(SUM(g.sla_lte_14), 0) as sla_lte_14,
                COALESCE(SUM(g.sla_15_30), 0) as sla_15_30,
                COALESCE(SUM(g.sla_31_60), 0) as sla_31_60,
                COALESCE(SUM(g.sla_gt_60), 0) as sla_gt_60
            ')
            ->first();

        $yearlyTrend = (clone $baseQuery)
            ->selectRaw('
                g.tahun_sk,
                SUM(g.total_layanan) as total_layanan,
                ROUND(SUM(g.sum_sk_pelantikan) / NULLIF(SUM(g.count_pelantikan), 0), 1) as avg_sk_pelantikan,
                ROUND(SUM(g.sum_sk_spmt) / NULLIF(SUM(g.count_spmt), 0), 1) as avg_sk_spmt,
                ROUND(SUM(g.sum_sk_spmj) / NULLIF(SUM(g.count_spmj), 0), 1) as avg_sk_spmj,
                ROUND(SUM(g.sum_sk_tmt) / NULLIF(SUM(g.count_tmt), 0), 1) as avg_sk_tmt
            ')
            ->groupBy('g.tahun_sk')
            ->orderBy('g.tahun_sk', 'asc')
            ->get();

        // Filter minimal 30 sampel SPMT agar rata-rata satker tidak bias oleh unit berjumlah 1-2 transaksi.
        $satkerBase = (clone $baseQuery)
            ->whereNotNull('g.kode_unit')
            ->whereNotNull('ts.NamaSatker')
            ->selectRaw('
                g.kode_unit,
                ts.NamaSatker as nama_satker,
                SUM(g.count_spmt) as total_spmt,
                ROUND(SUM(g.sum_sk_spmt) / NULLIF(SUM(g.count_spmt), 0), 1) as avg_sk_spmt,
                ROUND(SUM(g.sum_sk_pelantikan) / NULLIF(SUM(g.count_pelantikan), 0), 1) as avg_sk_pelantikan
            ')
            ->groupBy('g.kode_unit', 'ts.NamaSatker')
            ->havingRaw('SUM(g.count_spmt) >= 30');

        $slowestSatkers = (clone $satkerBase)->orderByDesc('avg_sk_spmt')->limit(10)->get();
        $fastestSatkers = (clone $satkerBase)->orderBy('avg_sk_spmt', 'asc')->limit(10)->get();

        $availableYears = DB::table('gold_durasi_layanan')
            ->select('tahun_sk')
            ->distinct()
            ->orderByDesc('tahun_sk')
            ->pluck('tahun_sk');

        return [
            'summary' => $summaryRow,
            'yearly_trend' => $yearlyTrend,
            'slowest_satkers' => $slowestSatkers,
            'fastest_satkers' => $fastestSatkers,
            'available_years' => $availableYears,
        ];
    }
}

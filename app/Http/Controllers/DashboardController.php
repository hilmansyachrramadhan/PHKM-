<?php

namespace App\Http\Controllers;

use App\Services\LayananDurationService;
use App\Services\ProfilingService;
use App\Services\SatkerService;
use App\Services\SkpService;
use App\Services\SpatialService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected ProfilingService $profilingService;
    protected SpatialService $spatialService;
    protected SkpService $skpService;
    protected SatkerService $satkerService;
    protected LayananDurationService $layananDurationService;

    public function __construct(
        ProfilingService $profilingService,
        SpatialService $spatialService,
        SkpService $skpService,
        SatkerService $satkerService,
        LayananDurationService $layananDurationService
    ) {
        $this->profilingService = $profilingService;
        $this->spatialService = $spatialService;
        $this->skpService = $skpService;
        $this->satkerService = $satkerService;
        $this->layananDurationService = $layananDurationService;
    }

    /**
     * Dashboard Utama (Profiling Demografi & Spasial).
     */
    public function index(Request $request)
    {
        $resolved = $this->satkerService->resolveSatkerFilter($request);
        $filterSatker = $resolved['filterSatker'];
        $satkerData = $resolved['satkerData'];
        $allowAllSatker = $this->satkerService->canAccessAllSatker();
        $levelSatker = session('levelSatker') ?? ($allowAllSatker ? 1 : null);
        $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);

        try {
            $listSatker = $this->satkerService->getListSatker();
            $sebaranPulau = $this->spatialService->getSebaranPulau($filterSatker, $satkerData, $pilihanUnitRingkas);
            $sebaranPusatKantor = $this->spatialService->getSebaranPusatKantor($filterSatker, $satkerData, $pilihanUnitRingkas);
            $mapData = $this->spatialService->getMapCoordinates($filterSatker, $satkerData, $pilihanUnitRingkas);

            $profiling = $this->profilingService->getProfilingData($filterSatker, $satkerData, $pilihanUnitRingkas);

            return view('halaman_depan', array_merge([
                'list_satker' => $listSatker,
                'selected_satker' => $filterSatker,
                'allow_all_satker' => $allowAllSatker,
                'map_data' => $mapData,
                'sebaran_pulau' => $sebaranPulau,
                'sebaran_pusat_kantor' => $sebaranPusatKantor,
                'levelSatker' => $levelSatker,
            ], $profiling));
        } catch (\Exception $e) {
            return 'Koneksi Bermasalah: ' . $e->getMessage();
        }
    }

    /**
     * Dashboard Kinerja SKP 4 Tahun.
     */
    public function performance(Request $request)
    {
        $resolved = $this->satkerService->resolveSatkerFilter($request);
        $filterSatker = $resolved['filterSatker'];
        $satkerData = $resolved['satkerData'];
        $allowAllSatker = $this->satkerService->canAccessAllSatker();
        $filterTahun = $request->input('tahun');
        $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);

        try {
            $listSatker = $this->satkerService->getListSatker();
            $metrics = $this->skpService->getPerformanceMetrics(
                $filterSatker,
                $satkerData,
                $filterTahun,
                $pilihanUnitRingkas
            );

            return view('performance_skp', [
                'skp_stats' => $metrics['skp_stats'],
                'skp_predikat' => $metrics['skp_predikat'],
                'skp_hasil' => $metrics['skp_hasil'],
                'skp_perilaku' => $metrics['skp_perilaku'],
                'list_satker' => $listSatker,
                'selected_satker' => $filterSatker,
                'allow_all_satker' => $allowAllSatker,
                'selected_tahun' => $filterTahun,
            ]);
        } catch (\Exception $e) {
            return 'Koneksi Database SKP Bermasalah: ' . $e->getMessage();
        }
    }

    /**
     * Dashboard Insight Durasi Administrasi Pelayanan Kepegawaian.
     */
    public function durasiLayanan(Request $request)
    {
        $filterSatker = $request->has('satker') ? $request->input('satker') : session('idSatker');
        $tahunAwal = $request->input('tahun_awal');
        $tahunAkhir = $request->input('tahun_akhir');
        if ($tahunAwal && $tahunAkhir && (int) $tahunAwal > (int) $tahunAkhir) {
            [$tahunAwal, $tahunAkhir] = [$tahunAkhir, $tahunAwal];
        }
        $pilihanUnitRingkas = (int) $request->input('pilihanUnitRingkas', 2);

        $satkerData = $this->satkerService->getSatkerById($filterSatker);

        try {
            $listSatker = $this->satkerService->getListSatker();
            $insights = $this->layananDurationService->getDurationInsights(
                $filterSatker,
                $satkerData,
                $tahunAwal,
                $tahunAkhir,
                $pilihanUnitRingkas
            );

            return view('durasi_layanan', array_merge($insights, [
                'list_satker' => $listSatker,
                'selected_satker' => $filterSatker,
                'selected_tahun_awal' => $tahunAwal,
                'selected_tahun_akhir' => $tahunAkhir,
            ]));
        } catch (\Exception $e) {
            return 'Koneksi Database Durasi Layanan Bermasalah: ' . $e->getMessage();
        }
    }
}

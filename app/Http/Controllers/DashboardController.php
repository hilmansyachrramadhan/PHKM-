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
        $filterSatker = $request->has('satker') ? $request->input('satker') : session('idSatker');
        $levelSatker = session('levelSatker') ?? null;
        $pilihanUnitRingkas = (int) $request->input('pilihanUnitRingkas', 2);

        $satkerData = $this->satkerService->getSatkerById($filterSatker);

        try {
            $listSatker = $this->satkerService->getListSatker();
            $sebaranPulau = $this->spatialService->getSebaranPulau();
            $sebaranPusatKantor = $this->spatialService->getSebaranPusatKantor();
            $mapData = $this->spatialService->getMapCoordinates($filterSatker, $satkerData, $pilihanUnitRingkas);

            $profiling = $this->profilingService->getProfilingData($filterSatker, $satkerData, $pilihanUnitRingkas);

            return view('halaman_depan', array_merge([
                'list_satker' => $listSatker,
                'selected_satker' => $filterSatker,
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
        $filterSatker = $request->has('satker') ? $request->input('satker') : session('idSatker');
        $filterTahun = $request->input('tahun');
        $pilihanUnitRingkas = (int) $request->input('pilihanUnitRingkas', 2);

        $satkerData = $this->satkerService->getSatkerById($filterSatker);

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
        $filterTahun = $request->input('tahun');
        $pilihanUnitRingkas = (int) $request->input('pilihanUnitRingkas', 2);

        $satkerData = $this->satkerService->getSatkerById($filterSatker);

        try {
            $listSatker = $this->satkerService->getListSatker();
            $insights = $this->layananDurationService->getDurationInsights(
                $filterSatker,
                $satkerData,
                $filterTahun,
                $pilihanUnitRingkas
            );

            return view('durasi_layanan', array_merge($insights, [
                'list_satker' => $listSatker,
                'selected_satker' => $filterSatker,
                'selected_tahun' => $filterTahun,
            ]));
        } catch (\Exception $e) {
            return 'Koneksi Database Durasi Layanan Bermasalah: ' . $e->getMessage();
        }
    }
}

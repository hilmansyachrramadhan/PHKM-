<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SatkerService;
use App\Services\SkpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerformanceApiController extends Controller
{
    protected SkpService $skpService;
    protected SatkerService $satkerService;

    public function __construct(SkpService $skpService, SatkerService $satkerService)
    {
        $this->skpService = $skpService;
        $this->satkerService = $satkerService;
    }

    /**
     * Endpoint API Kinerja SKP 4 Tahun.
     * GET /api/v1/performance
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $filterSatker = $resolved['filterSatker'];
            $satkerData = $resolved['satkerData'];
            $filterTahun = $request->input('tahun');
            $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);

            $metrics = $this->skpService->getPerformanceMetrics(
                $filterSatker,
                $satkerData,
                $filterTahun,
                $pilihanUnitRingkas
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Data kinerja SKP berhasil diambil',
                'filter' => [
                    'satker_id' => $filterSatker,
                    'satker_nama' => $filterSatker === 'all' ? 'Semua Satuan Kerja' : $satkerData?->NamaSatker,
                    'tahun' => $filterTahun ?? [2022, 2023, 2024, 2025],
                    'pilihan_unit_ringkas' => $pilihanUnitRingkas,
                ],
                'data' => $metrics,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data kinerja SKP: ' . $e->getMessage(),
            ], 500);
        }
    }
}

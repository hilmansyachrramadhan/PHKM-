<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProfilingService;
use App\Services\SatkerService;
use App\Services\SpatialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    protected ProfilingService $profilingService;
    protected SpatialService $spatialService;
    protected SatkerService $satkerService;

    public function __construct(
        ProfilingService $profilingService,
        SpatialService $spatialService,
        SatkerService $satkerService
    ) {
        $this->profilingService = $profilingService;
        $this->spatialService = $spatialService;
        $this->satkerService = $satkerService;
    }

    /**
     * Endpoint API Profiling Demografi Pegawai.
     * GET /api/v1/profiling
     */
    public function profiling(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $filterSatker = $resolved['filterSatker'];
            $satkerData = $resolved['satkerData'];
            $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);

            $data = $this->profilingService->getProfilingData($filterSatker, $satkerData, $pilihanUnitRingkas);

            return response()->json([
                'status' => 'success',
                'message' => 'Data profiling pegawai berhasil diambil',
                'filter' => [
                    'satker_id' => $filterSatker,
                    'satker_nama' => $filterSatker === 'all' ? 'Semua Satuan Kerja' : $satkerData?->NamaSatker,
                    'pilihan_unit_ringkas' => $pilihanUnitRingkas,
                ],
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data profiling: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint API Titik Koordinat Peta GIS Satker.
     * GET /api/v1/spatial/markers
     */
    public function spatialMarkers(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $filterSatker = $resolved['filterSatker'];
            $satkerData = $resolved['satkerData'];
            $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);

            $markers = $this->spatialService->getMapCoordinates($filterSatker, $satkerData, $pilihanUnitRingkas);

            return response()->json([
                'status' => 'success',
                'total_points' => count($markers),
                'data' => $markers,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data koordinat: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint API Sebaran Blok Pulau.
     * GET /api/v1/spatial/islands
     */
    public function spatialIslands(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);
            $islands = $this->spatialService->getSebaranPulau(
                $resolved['filterSatker'],
                $resolved['satkerData'],
                $pilihanUnitRingkas
            );

            return response()->json([
                'status' => 'success',
                'data' => $islands,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data sebaran pulau: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint API Sebaran Lokasi Kantor Pusat vs Daerah.
     * GET /api/v1/spatial/offices
     */
    public function spatialOffices(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);
            $offices = $this->spatialService->getSebaranPusatKantor(
                $resolved['filterSatker'],
                $resolved['satkerData'],
                $pilihanUnitRingkas
            );

            return response()->json([
                'status' => 'success',
                'data' => $offices,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data sebaran kantor: ' . $e->getMessage(),
            ], 500);
        }
    }
}

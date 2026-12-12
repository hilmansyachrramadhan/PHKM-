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
            $filterSatker = $request->has('satker') ? $request->input('satker') : session('idSatker');
            $pilihanUnitRingkas = (int) $request->input('pilihanUnitRingkas', 2);
            $satkerData = $this->satkerService->getSatkerById($filterSatker);

            $data = $this->profilingService->getProfilingData($filterSatker, $satkerData, $pilihanUnitRingkas);

            return response()->json([
                'status' => 'success',
                'message' => 'Data profiling pegawai berhasil diambil',
                'filter' => [
                    'satker_id' => $filterSatker,
                    'satker_nama' => $satkerData?->NamaSatker,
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
            $filterSatker = $request->has('satker') ? $request->input('satker') : session('idSatker');
            $pilihanUnitRingkas = (int) $request->input('pilihanUnitRingkas', 2);
            $satkerData = $this->satkerService->getSatkerById($filterSatker);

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
    public function spatialIslands(): JsonResponse
    {
        try {
            $islands = $this->spatialService->getSebaranPulau();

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
    public function spatialOffices(): JsonResponse
    {
        try {
            $offices = $this->spatialService->getSebaranPusatKantor();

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

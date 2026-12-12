<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PensiunService;
use App\Services\SatkerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PensiunApiController extends Controller
{
    protected PensiunService $pensiunService;
    protected SatkerService $satkerService;

    public function __construct(PensiunService $pensiunService, SatkerService $satkerService)
    {
        $this->pensiunService = $pensiunService;
        $this->satkerService = $satkerService;
    }

    /**
     * Endpoint API Top 5 Satker Pensiun Multi-Horizon (T, T+3, T+5).
     * GET /api/v1/pensiun/top
     */
    public function top(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $pilihanUnitRingkas = $this->satkerService->resolveUnitScope($request);
            $data = $this->pensiunService->getTopPensiunMultiHorizon(
                $resolved['filterSatker'],
                $resolved['satkerData'],
                $pilihanUnitRingkas
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Data proyeksi pensiun berhasil diambil',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data proyeksi pensiun: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint API Detail Pegawai Pensiun per Satker (Modal Pop-Up).
     * GET /api/v1/pensiun/detail
     */
    public function detail(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required',
            'tahun' => 'required|numeric',
        ]);

        try {
            $idSatker = (!$this->satkerService->canAccessAllSatker() && $this->satkerService->effectiveSatkerId())
                ? $this->satkerService->effectiveSatkerId()
                : $request->input('id');
            $tahun = (int) $request->input('tahun');

            $data = $this->pensiunService->getDetailSatker($idSatker, $tahun);

            return response()->json([
                'status' => 'success',
                'id_satker' => $idSatker,
                'tahun' => $tahun,
                'total_pegawai' => count($data),
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil detail pensiun satker: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint API Daftar Paginasi Pegawai Pensiun.
     * GET /api/v1/pensiun/list
     */
    public function list(Request $request): JsonResponse
    {
        try {
            $resolved = $this->satkerService->resolveSatkerFilter($request);
            $filterSatker = $resolved['filterSatker'];
            $satkerData = $resolved['satkerData'];

            $filters = [
                'satker' => $filterSatker,
                'satkerData' => $satkerData,
                'search' => $request->input('search'),
                'jabatan' => $request->input('jabatan'),
                'tahun_target' => $request->input('tahun_target', date('Y')),
                'pilihanUnitRingkas' => $this->satkerService->resolveUnitScope($request),
            ];

            $perPage = (int) $request->input('per_page', 20);
            $paginated = $this->pensiunService->getPrediksiPensiunPaginated($filters, $perPage);

            return response()->json([
                'status' => 'success',
                'message' => 'Daftar prediksi pensiun berhasil diambil',
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'data' => $paginated->items(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil daftar pensiun: ' . $e->getMessage(),
            ], 500);
        }
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Satker;
use App\Services\SatkerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SatkerApiController extends Controller
{
    protected SatkerService $satkerService;

    public function __construct(SatkerService $satkerService)
    {
        $this->satkerService = $satkerService;
    }

    /**
     * Endpoint API Daftar Satker untuk Filter Dropdown.
     * GET /api/v1/satker
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $listSatker = $request->input('scope') === 'all'
                ? Satker::select('IdSatker', 'NamaSatker', 'LevelSatker')->orderBy('NamaSatker', 'asc')->get()
                : $this->satkerService->getListSatker();

            return response()->json([
                'status' => 'success',
                'total' => count($listSatker),
                'data' => $listSatker,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil daftar satker: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint API Terpadu untuk seluruh opsi Filter Dashboard & SKP.
     * GET /api/v1/filters
     */
    public function filters(): JsonResponse
    {
        try {
            $canAll = $this->satkerService->canAccessAllSatker();
            $pilihanUnit = $canAll
                ? [
                    ['value' => 1, 'label' => 'Beserta satker di bawahnya'],
                    ['value' => 2, 'label' => 'Hanya satker ini saja'],
                ]
                : [
                    ['value' => 2, 'label' => 'Hanya satker ini saja'],
                ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'allow_all_satker' => $canAll,
                    'satkers' => $this->satkerService->getListSatker(),
                    'pilihan_unit' => $pilihanUnit,
                    'tahun_skp' => ['2022', '2023', '2024', '2025'],
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil opsi filter: ' . $e->getMessage(),
            ], 500);
        }
    }
}

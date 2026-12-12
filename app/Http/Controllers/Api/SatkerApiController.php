<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SatkerService;
use Illuminate\Http\JsonResponse;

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
    public function index(): JsonResponse
    {
        try {
            $listSatker = $this->satkerService->getListSatker();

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
}

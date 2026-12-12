<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PegawaiApiController extends Controller
{
    /**
     * GET /api/v1/pegawai
     */
    public function index(): JsonResponse
    {
        $pegawai = Pegawai::all();

        return response()->json([
            'status' => 'success',
            'total' => count($pegawai),
            'data' => $pegawai,
        ], 200);
    }

    /**
     * POST /api/v1/pegawai
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string',
            'nip' => 'required|string|unique:pegawais,nip',
            'jabatan' => 'required|string',
            'status' => 'nullable|string',
        ]);

        $pegawai = Pegawai::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Pegawai berhasil ditambahkan',
            'data' => $pegawai,
        ], 201);
    }

    /**
     * GET /api/v1/pegawai/{id}
     */
    public function show($id): JsonResponse
    {
        $pegawai = Pegawai::find($id);

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pegawai tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $pegawai,
        ], 200);
    }

    /**
     * PUT/PATCH /api/v1/pegawai/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $pegawai = Pegawai::find($id);

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pegawai tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'nama' => 'sometimes|required|string',
            'nip' => 'sometimes|required|string|unique:pegawais,nip,' . $id,
            'jabatan' => 'sometimes|required|string',
            'status' => 'nullable|string',
        ]);

        $pegawai->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Pegawai berhasil diperbarui',
            'data' => $pegawai,
        ], 200);
    }

    /**
     * DELETE /api/v1/pegawai/{id}
     */
    public function destroy($id): JsonResponse
    {
        $pegawai = Pegawai::find($id);

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pegawai tidak ditemukan',
            ], 404);
        }

        $pegawai->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Pegawai berhasil dihapus',
        ], 200);
    }
}

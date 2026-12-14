<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserApiController extends Controller
{
    public function __construct(protected UserManagementService $userService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $paginated = $this->userService->paginateUsers($search, $perPage);

        return response()->json([
            'status' => 'success',
            'data' => collect($paginated->items())->map(fn (AppUser $u) => $this->userService->serializeUser($u))->values(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->userService->createUser($request);

        return response()->json([
            'status' => 'success',
            'message' => "Akun user {$user->nama} ({$user->nip}) berhasil dibuat.",
            'data' => $this->userService->serializeUser($user->load('satker:IdSatker,NamaSatker,LevelSatker')),
        ], 201);
    }

    public function update(Request $request, AppUser $user): JsonResponse
    {
        $updated = $this->userService->updateUser($request, $user);

        return response()->json([
            'status' => 'success',
            'message' => "Data user {$updated->nama} ({$updated->nip}) berhasil diperbarui.",
            'data' => $this->userService->serializeUser($updated),
        ]);
    }

    public function toggleStatus(AppUser $user): JsonResponse
    {
        if ($this->userService->isSelf($user)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak dapat menonaktifkan akun Anda sendiri yang sedang login.',
            ], 422);
        }

        $updated = $this->userService->toggleStatus($user);
        $statusLabel = $updated->is_active ? 'Aktif' : 'Tidak Aktif';

        return response()->json([
            'status' => 'success',
            'message' => "Status akun {$updated->nama} berhasil diubah menjadi {$statusLabel}.",
            'is_active' => $updated->is_active,
        ]);
    }

    public function destroy(AppUser $user): JsonResponse
    {
        if ($this->userService->isSelf($user)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak dapat menghapus akun Anda sendiri yang sedang login.',
            ], 422);
        }

        $nama = $user->nama;
        $nip = $user->nip;
        $this->userService->deleteUser($user);

        return response()->json([
            'status' => 'success',
            'message' => "Akun user {$nama} ({$nip}) berhasil dihapus.",
        ]);
    }
}

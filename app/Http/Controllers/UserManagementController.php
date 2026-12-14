<?php

namespace App\Http\Controllers;

use App\Models\AppUser;
use App\Services\UserManagementService;
use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function __construct(protected UserManagementService $userService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $users = $this->userService->paginateUsers($search);

        return view('users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'satkers' => $this->userService->getAllSatkers(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->userService->createUser($request);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'User berhasil ditambahkan.',
                'data' => $this->userService->serializeUser($user->load('satker:IdSatker,NamaSatker,LevelSatker')),
            ], 201);
        }

        return redirect()
            ->route('users.index')
            ->with('success', "Akun user {$user->nama} ({$user->nip}) berhasil dibuat.");
    }

    public function edit(AppUser $user)
    {
        return view('users.edit', [
            'user' => $user,
            'satkers' => $this->userService->getAllSatkers(),
        ]);
    }

    public function update(Request $request, AppUser $user)
    {
        $updated = $this->userService->updateUser($request, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Data user berhasil diperbarui.',
                'data' => $this->userService->serializeUser($updated),
            ]);
        }

        return redirect()
            ->route('users.index')
            ->with('success', "Data user {$updated->nama} ({$updated->nip}) berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, AppUser $user)
    {
        if ($this->userService->isSelf($user)) {
            $message = 'Tidak dapat menonaktifkan akun Anda sendiri yang sedang login.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $message], 422)
                : back()->with('error', $message);
        }

        $updated = $this->userService->toggleStatus($user);
        $statusLabel = $updated->is_active ? 'Aktif' : 'Tidak Aktif';
        $message = "Status akun {$updated->nama} berhasil diubah menjadi {$statusLabel}.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'is_active' => $updated->is_active,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, AppUser $user)
    {
        if ($this->userService->isSelf($user)) {
            $message = 'Tidak dapat menghapus akun Anda sendiri yang sedang login.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $message], 422)
                : back()->with('error', $message);
        }

        $nama = $user->nama;
        $nip = $user->nip;
        $this->userService->deleteUser($user);

        $message = "Akun user {$nama} ({$nip}) berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => $message]);
        }

        return redirect()->route('users.index')->with('success', $message);
    }
}

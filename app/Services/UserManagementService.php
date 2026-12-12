<?php

namespace App\Services;

use App\Models\AppUser;
use App\Models\Satker;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserManagementService
{
    public function paginateUsers(string $search = '', int $perPage = 10): LengthAwarePaginator
    {
        $keyword = trim($search);

        return AppUser::with('satker:IdSatker,NamaSatker,LevelSatker')
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('nip', 'LIKE', "%{$keyword}%")
                        ->orWhere('nama', 'LIKE', "%{$keyword}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAllSatkers(): Collection
    {
        return Satker::select('IdSatker', 'NamaSatker', 'LevelSatker')
            ->orderBy('NamaSatker', 'asc')
            ->get();
    }

    public function createUser(Request $request): AppUser
    {
        $payload = $this->validateAndBuildPayload($request);

        return DB::connection('mysql_eksternal')->transaction(function () use ($payload) {
            return AppUser::create($payload);
        });
    }

    public function updateUser(Request $request, AppUser $user): AppUser
    {
        $payload = $this->validateAndBuildPayload($request, $user);

        DB::connection('mysql_eksternal')->transaction(function () use ($user, $payload) {
            $user->update($payload);
        });

        $fresh = $user->fresh('satker:IdSatker,NamaSatker,LevelSatker');

        if ($this->isSelf($fresh) && request()->hasSession()) {
            session()->put([
                'idSatker' => $fresh->id_satker,
                'levelSatker' => $fresh->level_satker,
                'accesAll' => (bool) $fresh->access_all,
            ]);
        }

        return $fresh;
    }

    public function toggleStatus(AppUser $user): AppUser
    {
        DB::connection('mysql_eksternal')->transaction(function () use ($user) {
            $user->is_active = !$user->is_active;
            $user->save();
        });

        return $user;
    }

    public function deleteUser(AppUser $user): void
    {
        DB::connection('mysql_eksternal')->transaction(function () use ($user) {
            $user->delete();
        });
    }

    public function isSelf(AppUser $user): bool
    {
        return (int) Auth::guard('web')->id() === (int) $user->id;
    }

    public function serializeUser(AppUser $user): array
    {
        return [
            'id' => $user->id,
            'nip' => $user->nip,
            'nama' => $user->nama,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
            'id_satker' => $user->id_satker,
            'satker_nama' => $user->satkerLabel(),
            'level_satker' => $user->level_satker,
            'access_all' => (bool) $user->access_all,
            'is_active' => (bool) $user->is_active,
            'is_self' => $this->isSelf($user),
            'edit_url' => route('users.edit', $user),
        ];
    }

    protected function validateAndBuildPayload(Request $request, ?AppUser $user = null): array
    {
        $nipUniqueRule = Rule::unique('mysql_eksternal.app_users', 'nip');
        if ($user) {
            $nipUniqueRule->ignore($user->id);
        }

        $validated = $request->validate([
            'nip' => ['required', 'string', 'regex:/^\d{8,18}$/', $nipUniqueRule],
            'nama' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(['superadmin', 'staff_admin'])],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
            'id_satker' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ((string) $value === 'all') {
                        return;
                    }

                    if (!Satker::where('IdSatker', $value)->exists()) {
                        $fail('Satuan Kerja tidak ditemukan di database SIKEP.');
                    }
                },
            ],
            'access_all' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex' => 'NIP harus berupa angka 8 sampai 18 digit.',
            'nip.unique' => 'NIP sudah terdaftar pada akun lain.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'id_satker.required' => 'Satuan Kerja wajib dipilih.',
        ]);

        $isAllSatker = (string) $validated['id_satker'] === 'all';
        $satker = $isAllSatker ? null : Satker::where('IdSatker', $validated['id_satker'])->firstOrFail();

        $payload = [
            'nip' => trim($validated['nip']),
            'nama' => trim($validated['nama']),
            'role' => $validated['role'],
            'id_satker' => $satker ? (int) $satker->IdSatker : null,
            'level_satker' => $satker
                ? (is_numeric($satker->LevelSatker) ? (int) $satker->LevelSatker : null)
                : 1,
            'access_all' => $isAllSatker ? true : $request->boolean('access_all'),
            'is_active' => $request->boolean('is_active'),
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        return $payload;
    }
}

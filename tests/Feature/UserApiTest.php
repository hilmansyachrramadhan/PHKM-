<?php

namespace Tests\Feature;

use App\Models\AppUser;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    private array $testNips = [
        '199801012025011077',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        AppUser::whereIn('nip', $this->testNips)->delete();
    }

    protected function tearDown(): void
    {
        AppUser::whereIn('nip', $this->testNips)->delete();
        parent::tearDown();
    }

    private function superadmin(): AppUser
    {
        return AppUser::updateOrCreate(
            ['nip' => '199001012020011001'],
            [
                'nama' => 'Superadmin SIKEP',
                'role' => 'superadmin',
                'password' => Hash::make('superadmin123'),
                'id_satker' => 1,
                'level_satker' => 1,
                'access_all' => true,
                'is_active' => true,
            ]
        );
    }

    private function staffAdmin(): AppUser
    {
        return AppUser::updateOrCreate(
            ['nip' => '199505052022012002'],
            [
                'nama' => 'Staff Admin SIKEP',
                'role' => 'staff_admin',
                'password' => Hash::make('staffadmin123'),
                'id_satker' => 7,
                'level_satker' => 2,
                'access_all' => false,
                'is_active' => true,
            ]
        );
    }

    public function test_guest_and_staff_admin_cannot_access_users_api(): void
    {
        $this->getJson('/api/v1/users')->assertStatus(401);
        $this->postJson('/api/v1/users', [])->assertStatus(401);

        $staff = $this->staffAdmin();
        $this->actingAs($staff, 'web')->getJson('/api/v1/users')->assertStatus(403);
        $this->actingAs($staff, 'web')->postJson('/api/v1/users', [])->assertStatus(403);
    }

    public function test_superadmin_can_crud_and_toggle_user_via_restful_api(): void
    {
        $admin = $this->superadmin();

        // Index
        $this->actingAs($admin, 'web')
            ->getJson('/api/v1/users?search=199001012020011001')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.nip', '199001012020011001');

        // Create
        $createRes = $this->actingAs($admin, 'web')->postJson('/api/v1/users', [
            'nip' => '199801012025011077',
            'nama' => 'User API Test',
            'role' => 'staff_admin',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'id_satker' => 7,
            'access_all' => 0,
            'is_active' => 1,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nip', '199801012025011077')
            ->assertJsonPath('data.level_satker', 2);

        $userId = $createRes->json('data.id');

        // Update
        $this->actingAs($admin, 'web')->putJson("/api/v1/users/{$userId}", [
            'nip' => '199801012025011077',
            'nama' => 'User API Updated',
            'role' => 'superadmin',
            'password' => '',
            'password_confirmation' => '',
            'id_satker' => 1,
            'access_all' => 1,
            'is_active' => 1,
        ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'User API Updated')
            ->assertJsonPath('data.level_satker', 1);

        // Toggle Status & Self-Guard
        $this->actingAs($admin, 'web')
            ->patchJson("/api/v1/users/{$userId}/toggle-status")
            ->assertStatus(200)
            ->assertJsonPath('is_active', false);

        $this->actingAs($admin, 'web')
            ->patchJson("/api/v1/users/{$admin->id}/toggle-status")
            ->assertStatus(422);

        // Delete & Self-Guard
        $this->actingAs($admin, 'web')
            ->deleteJson("/api/v1/users/{$admin->id}")
            ->assertStatus(422);

        $this->actingAs($admin, 'web')
            ->deleteJson("/api/v1/users/{$userId}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertNull(AppUser::find($userId));
    }
}

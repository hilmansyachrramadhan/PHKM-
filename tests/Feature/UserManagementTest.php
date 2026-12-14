<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    private array $testNips = [
        '199801012025011099',
        '199801012025011098',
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

    public function test_guest_is_redirected_from_user_management_routes(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('users.create'))->assertRedirect(route('login'));
        $this->post(route('users.store'), [])->assertRedirect(route('login'));
    }

    public function test_staff_admin_and_sso_users_cannot_access_user_management(): void
    {
        $staff = $this->staffAdmin();

        $this->actingAs($staff, 'web')->get(route('users.index'))->assertStatus(403);
        $this->actingAs($staff, 'web')->get(route('users.create'))->assertStatus(403);
        $this->actingAs($staff, 'web')->post(route('users.store'), [])->assertStatus(403);
        $this->actingAs($staff, 'web')->patch(route('users.toggle-status', $staff))->assertStatus(403);
        $this->actingAs($staff, 'web')->delete(route('users.destroy', $staff))->assertStatus(403);

        $dashboard = $this->actingAs($staff, 'web')
            ->withSession([
                'idSatker' => $staff->id_satker,
                'levelSatker' => $staff->level_satker,
                'accesAll' => $staff->access_all,
            ])
            ->get(route('dashboard'));

        $dashboard->assertStatus(200);
        $dashboard->assertDontSee(route('users.index'));

        $ssoUser = User::first();
        if ($ssoUser) {
            $this->actingAs($ssoUser, 'sso')->get(route('users.index'))->assertStatus(403);
        }
    }

    public function test_superadmin_can_view_user_list_and_search(): void
    {
        $admin = $this->superadmin();
        $this->staffAdmin();

        $indexResponse = $this->actingAs($admin, 'web')->get(route('users.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Manajemen User');
        $indexResponse->assertSee('+ Tambah User');
        $indexResponse->assertSee('199001012020011001');

        $searchResponse = $this->actingAs($admin, 'web')->get(route('users.index', ['search' => '199505052022012002']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Staff Admin SIKEP');
        $searchResponse->assertViewHas('users', function ($users) {
            return $users->pluck('nip')->contains('199505052022012002')
                && !$users->pluck('nip')->contains('199001012020011001');
        });
    }

    public function test_superadmin_can_open_create_user_page_with_real_satkers(): void
    {
        $admin = $this->superadmin();

        $response = $this->actingAs($admin, 'web')->get(route('users.create'));

        $response->assertStatus(200);
        $response->assertSee('Kembali ke Manajemen User');
        $response->assertSee(route('users.index'));
        $response->assertSee('Informasi Pengguna');
        $response->assertSee('Informasi Akun');
        $response->assertSee('Informasi Satuan Kerja');
        $response->assertSee('Pengadilan Tinggi Banda Aceh');
    }

    public function test_superadmin_can_create_user_with_auto_level_satker_and_hashed_password(): void
    {
        $admin = $this->superadmin();

        $response = $this->actingAs($admin, 'web')->post(route('users.store'), [
            'nip' => '199801012025011099',
            'nama' => 'Admin Satker Baru',
            'role' => 'staff_admin',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'id_satker' => 7,
            'level_satker' => 99, // Must be ignored in favor of tmst_satker.LevelSatker (2)
            'access_all' => '0',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $created = AppUser::where('nip', '199801012025011099')->first();
        $this->assertNotNull($created);
        $this->assertSame('Admin Satker Baru', $created->nama);
        $this->assertSame('staff_admin', $created->role);
        $this->assertSame(7, (int) $created->id_satker);
        $this->assertSame(2, (int) $created->level_satker);
        $this->assertFalse($created->access_all);
        $this->assertTrue($created->is_active);
        $this->assertNotSame('rahasia123', $created->password);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        // Verify newly created user can log in through /login
        $this->post('/logout');
        $loginResponse = $this->post('/login', [
            'nip' => '199801012025011099',
            'password' => 'rahasia123',
        ]);
        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($created);
    }

    public function test_create_user_validates_nip_password_confirmation_and_satker(): void
    {
        $admin = $this->superadmin();

        // Duplicate NIP + mismatched confirmation + invalid satker
        $response = $this->actingAs($admin, 'web')
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'nip' => '199001012020011001',
                'nama' => 'Duplikat',
                'role' => 'staff_admin',
                'password' => 'rahasia123',
                'password_confirmation' => 'beda123',
                'id_satker' => 99999999,
            ]);

        $response->assertRedirect(route('users.create'));
        $response->assertSessionHasErrors(['nip', 'password', 'id_satker']);

        // Non-numeric / short NIP
        $badNip = $this->actingAs($admin, 'web')
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'nip' => 'abc123',
                'nama' => 'Invalid NIP',
                'role' => 'staff_admin',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'id_satker' => 7,
            ]);

        $badNip->assertSessionHasErrors(['nip']);
    }

    public function test_superadmin_can_update_existing_user(): void
    {
        $admin = $this->superadmin();

        $user = AppUser::create([
            'nip' => '199801012025011098',
            'nama' => 'User Lama',
            'role' => 'staff_admin',
            'password' => Hash::make('awal1234'),
            'id_satker' => 7,
            'level_satker' => 2,
            'access_all' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'web')->put(route('users.update', $user), [
            'nip' => '199801012025011098',
            'nama' => 'User Diperbarui',
            'role' => 'superadmin',
            'password' => '',
            'password_confirmation' => '',
            'id_satker' => 1,
            'access_all' => '1',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('users.index'));

        $updated = $user->fresh();
        $this->assertSame('User Diperbarui', $updated->nama);
        $this->assertSame('superadmin', $updated->role);
        $this->assertSame(1, (int) $updated->id_satker);
        $this->assertSame(1, (int) $updated->level_satker);
        $this->assertTrue($updated->access_all);
        $this->assertFalse($updated->is_active);
        $this->assertTrue(Hash::check('awal1234', $updated->password));
    }

    public function test_superadmin_can_toggle_user_status_and_cannot_deactivate_self(): void
    {
        $admin = $this->superadmin();

        $target = AppUser::create([
            'nip' => '199801012025011098',
            'nama' => 'User Toggle',
            'role' => 'staff_admin',
            'password' => Hash::make('rahasia123'),
            'id_satker' => 7,
            'level_satker' => 2,
            'access_all' => false,
            'is_active' => true,
        ]);

        // Toggle Aktif -> Tidak Aktif
        $this->actingAs($admin, 'web')
            ->from(route('users.index'))
            ->patch(route('users.toggle-status', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertFalse($target->fresh()->is_active);

        // Toggle Tidak Aktif -> Aktif
        $this->actingAs($admin, 'web')
            ->from(route('users.index'))
            ->patch(route('users.toggle-status', $target))
            ->assertRedirect(route('users.index'));

        $this->assertTrue($target->fresh()->is_active);

        // Self-deactivation blocked
        $this->actingAs($admin, 'web')
            ->from(route('users.index'))
            ->patch(route('users.toggle-status', $admin))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_superadmin_can_delete_user_and_cannot_delete_self(): void
    {
        $admin = $this->superadmin();

        $target = AppUser::create([
            'nip' => '199801012025011099',
            'nama' => 'User Hapus',
            'role' => 'staff_admin',
            'password' => Hash::make('rahasia123'),
            'id_satker' => 7,
            'level_satker' => 2,
            'access_all' => false,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('users.destroy', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertNull(AppUser::find($target->id));

        // Self-delete blocked
        $this->actingAs($admin, 'web')
            ->from(route('users.index'))
            ->delete(route('users.destroy', $admin))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertNotNull(AppUser::find($admin->id));
    }

    public function test_superadmin_can_assign_all_satker_option_in_user_management(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin, 'web')
            ->get(route('users.create'))
            ->assertStatus(200)
            ->assertSee('Semua Satuan Kerja');

        $response = $this->actingAs($admin, 'web')->post(route('users.store'), [
            'nip' => '199801012025011099',
            'nama' => 'Superadmin Semua Satker',
            'role' => 'superadmin',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'id_satker' => 'all',
            'access_all' => '0',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('users.index'));

        $created = AppUser::where('nip', '199801012025011099')->first();
        $this->assertNotNull($created);
        $this->assertNull($created->id_satker);
        $this->assertSame(1, (int) $created->level_satker);
        $this->assertTrue($created->access_all);
        $this->assertSame('Semua Satuan Kerja', $created->satkerLabel());
    }
}

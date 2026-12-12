<?php

namespace Tests\Feature;

use App\Models\AppUser;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    protected function seedAppUsers(): void
    {
        AppUser::updateOrCreate(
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

        AppUser::updateOrCreate(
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

    public function test_guest_is_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/performance')->assertRedirect(route('login'));
        $this->get('/top-pensiun')->assertRedirect(route('login'));
    }

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('SUPREME COURT OF THE REPUBLIC OF INDONESIA');
    }

    public function test_superadmin_can_login_with_nip_and_password_and_sets_satker_session(): void
    {
        $this->seedAppUsers();

        $response = $this->post('/login', [
            'nip' => '199001012020011001',
            'password' => 'superadmin123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $response->assertSessionHas('idSatker', 1);
        $response->assertSessionHas('levelSatker', 1);
        $response->assertSessionHas('accesAll', true);
    }

    public function test_staff_admin_can_login_and_access_dashboard(): void
    {
        $this->seedAppUsers();

        $loginResponse = $this->post('/login', [
            'nip' => '199505052022012002',
            'password' => 'staffadmin123',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $loginResponse->assertSessionHas('idSatker', 7);
        $loginResponse->assertSessionHas('levelSatker', 2);
        $loginResponse->assertSessionHas('accesAll', false);

        $dashboardResponse = $this->get('/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Staff Admin SIKEP');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->seedAppUsers();

        $response = $this->from('/login')->post('/login', [
            'nip' => '199001012020011001',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('loginError');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $this->seedAppUsers();
        $user = AppUser::where('nip', '199001012020011001')->firstOrFail();

        $response = $this->actingAs($user)
            ->withSession([
                'idSatker' => $user->id_satker,
                'levelSatker' => $user->level_satker,
                'accesAll' => $user->access_all,
            ])
            ->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionMissing('idSatker');
        $response->assertSessionMissing('levelSatker');
        $response->assertSessionMissing('accesAll');
    }
}

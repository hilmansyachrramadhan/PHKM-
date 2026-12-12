<?php

namespace Tests\Feature;

use App\Models\AppUser;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        $user = AppUser::updateOrCreate(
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

        $response = $this->actingAs($user)
            ->withSession([
                'idSatker' => $user->id_satker,
                'levelSatker' => $user->level_satker,
                'accesAll' => $user->access_all,
            ])
            ->get('/dashboard');

        $response->assertStatus(200);
    }
}

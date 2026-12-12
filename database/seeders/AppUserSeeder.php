<?php

namespace Database\Seeders;

use App\Models\AppUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AppUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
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
}

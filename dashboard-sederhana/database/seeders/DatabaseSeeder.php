<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin Insight',
            'email' => 'admin@gmail.com', // Sesuaikan sama yang lo mau
            'password' => Hash::make('password123'), // Ini bakal di-enkripsi otomatis
        ]);
    }
}
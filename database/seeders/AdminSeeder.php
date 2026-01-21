<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Buat atau update akun Administrator Asli
        User::updateOrCreate(
            ['email' => 'administrator@gmail.com'], // key unik
            [
                'name'          => 'Administrator',
                'password'      => Hash::make('password'), 
                'role'          => \\App\\Models\\User::ROLE_ADMIN,
                'is_active'     => true,
                'is_root_admin' => true, // tandai sebagai Administrator Asli
            ]
        );
    }
}

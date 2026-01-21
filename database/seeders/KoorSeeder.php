<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class KoorSeeder extends Seeder
{
    public function run(): void
    {
        $koorData = [
            'name' => 'Koordinator',
            'email' => 'koordinator@gmail.com',
            'role' => 'koordinator',
            'password' => bcrypt('password'),
            'is_active' => true,
        ];

        User::updateOrCreate(['email' => $koorData['email']], $koorData);
    }
}

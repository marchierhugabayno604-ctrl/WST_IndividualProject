<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ManagerSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'manager@manager.com'],
            ['name' => 'API Manager', 'password' => 'password', 'role' => 'mill_manager', 'is_manager' => true],
        );
    }
}

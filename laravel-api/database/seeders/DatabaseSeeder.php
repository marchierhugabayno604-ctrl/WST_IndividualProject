<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password', 'role' => 'operator'],
        );

        User::firstOrCreate(
            ['email' => 'manager@manager.com'],
            ['name' => 'API Manager', 'password' => 'password', 'role' => 'mill_manager', 'is_manager' => true],
        );

        // Create 10 fake users
        $users = User::factory(10)->create();

        // Create 100 fake products and spread them across those 10 users
        Product::factory(100)->recycle($users)->create();
    }
}

<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'products@example.test'],
            ['name' => 'Product Demo User', 'password' => 'password', 'role' => 'operator'],
        );

        if (! Product::where('user_id', $user->id)->exists()) {
            Product::factory()->count(12)->for($user)->create();
        }
    }
}

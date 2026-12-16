<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            KegiatanSeeder::class,
            FormatifSeeder::class,
            ProdukSeeder::class,
            InventarisSeeder::class,
        ]);

        if (! User::query()->where('email', 'test@example.com')->exists()) {
            User::factory()->bph()->create([
                'name' => 'Test User',
                'username' => 'testuser',
                'email' => 'test@example.com',
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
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
        // User::factory(10)->create();

        $this->call([
            SuperAdminSeeder::class,
            CompanySeeder::class,   // creates country, city, admin user + 10 companies
            ProjectSeeder::class,   // 20 projects spread across companies
            CameraSeeder::class,    // 50 cameras spread across projects

        ]);
    }
}

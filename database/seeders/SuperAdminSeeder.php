<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@buildsight.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('123456'),
                'super_admin' => true,
            ]
        );
    }
}

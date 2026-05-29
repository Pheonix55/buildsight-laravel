<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\Country;
use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        // Ensure we have at least one country & city
        $country = Country::firstOrCreate(
            ['code' => 'SA'],
            ['name' => 'Saudi Arabia']
        );

        $city = City::firstOrCreate(
            ['name' => 'Riyadh', 'country_id' => $country->id]
        );

        // Ensure we have a base user to act as creator
        $creator = User::firstOrCreate(
            ['email' => 'admin@system.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'super_admin' => 1,
            ]
        );

        $companies = [
            ['name' => 'Al-Rashid Construction', 'email' => 'info@alrashid.sa'],
            ['name' => 'Saudi Build Group', 'email' => 'contact@saudibuild.sa'],
            ['name' => 'Vision Infrastructure', 'email' => 'hello@visioninfra.sa'],
            ['name' => 'Desert Rock Contractors', 'email' => 'ops@desertrock.sa'],
            ['name' => 'Madar Development', 'email' => 'info@madar.sa'],
            ['name' => 'Najd Engineering', 'email' => 'projects@najdeng.sa'],
            ['name' => 'Al-Faisal Projects', 'email' => 'admin@alfaisal.sa'],
            ['name' => 'Gulf Horizon Builders', 'email' => 'info@gulfhorizon.sa'],
            ['name' => 'Riyadh Urban Solutions', 'email' => 'contact@riyadhurban.sa'],
            ['name' => 'Crown Contractors KSA', 'email' => 'info@crownksa.sa'],
        ];

        foreach ($companies as $data) {
            Company::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => fake()->numerify('+966-5########'),
                'mobile' => fake()->numerify('+966-5########'),
                'website' => 'https://www.' . str()->slug($data['name']) . '.com',
                'address_1' => fake()->streetAddress(),
                'country_id' => $country->id,
                'city_id' => $city->id,
                'status' => fake()->randomElement(['active', 'active', 'active', 'inactive']),
                'created_by' => $creator->id,
            ]);
        }
    }
}
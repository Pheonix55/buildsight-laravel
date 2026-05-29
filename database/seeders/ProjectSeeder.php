<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $companies = Company::all();
        $creator = User::where('email', 'admin@system.com')->first();

        $projectNames = [
            'testing King Salman Park Phase 1',
            'testing Downtown Tower Complex',
            'testing Jeddah Waterfront Development',
            'testing Al Nakheel Residential District',
            'testing Smart City Infrastructure',
            'testing Northern Ring Road Extension',
            'testing Industrial City Zone C',
            'testing Luxury Mall Expansion',
            'testing Solar Farm Site Alpha',
            'testing Logistics Hub – East',
            'testing University Campus Block B',
            'testing Coastal Highway Bridge',
            'testing Data Center Facility',
            'testing Airport Terminal 4',
            'testing Metro Line Extension',
            'testing Sports Arena Development',
            'testing Heritage District Renovation',
            'testing Desalination Plant Upgrade',
            'testing Residential Tower 22',
            'testing Green Energy Park',
        ];

        foreach ($projectNames as $i => $name) {
            $company = $companies[$i % $companies->count()];
            $startDate = fake()->dateTimeBetween('-2 years', '-3 months');
            $endDate = fake()->dateTimeBetween('+1 month', '+2 years');

            Project::create([
                'company_id' => 11,
                // 'company_id' => $company->id,
                'name' => $name,
                'project_code' => strtoupper(fake()->bothify('PRJ-####')),
                'description' => fake()->paragraph(2),
                'lat' => fake()->latitude(21, 25),
                'lng' => fake()->longitude(39, 50),
                'country' => 'Saudi Arabia',
                'address_1' => fake()->streetAddress(),
                'address_2' => fake()->secondaryAddress(),
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'alerts_email' => fake()->companyEmail(),
                'status' => fake()->randomElement([
                    'active',
                    'active',
                    'active',   // weight towards active
                    'planning',
                    'planning',
                    'on_hold',
                    'completed',
                ]),
                'priority' => fake()->randomElement(['low', 'medium', 'medium', 'high', 'urgent']),
                'ftp_folder' => '/projects/' . str()->slug($name),
                'created_by' => $creator->id,
            ]);
        }
    }
}
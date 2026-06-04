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
            'King Salman Park Phase 1',
            'Downtown Tower Complex',
            'Jeddah Waterfront Development',
            'Al Nakheel Residential District',
            'Smart City Infrastructure',
            'Northern Ring Road Extension',
            'Industrial City Zone C',
            'Luxury Mall Expansion',
            'Solar Farm Site Alpha',
            'Logistics Hub East',
            'University Campus Block B',
            'Coastal Highway Bridge',
            'Data Center Facility',
            'Airport Terminal 4',
            'Metro Line Extension',
            'Sports Arena Development',
            'Heritage District Renovation',
            'Desalination Plant Upgrade',
            'Residential Tower 22',
            'Green Energy Park',
            'Al Diriyah Cultural Center',
            'Riyadh Boulevard Phase 2',
            'Makkah Road Widening',
            'Tabuk Smart Grid Project',
            'Neom Bay Infrastructure',
            'Red Sea Resort Development',
            'Dammam Port Expansion',
            'Medina Ring Road',
            'Yanbu Petrochemical Hub',
            'Jubail Industrial Zone D',
            'Eastern Province Solar Plant',
            'Hail Airport Renovation',
            'Abha Mountain Resort',
            'Jizan Economic City Phase 1',
            'Al Qassim Agri Hub',
            'Prince Sultan Medical Complex',
            'Al Khobar Corniche Extension',
            'Riyadh Metro Station Upgrade',
            'Madinah Tunnel Project',
            'Aseer Highway Overpass',
            'Al Ula Heritage Walkway',
            'Riyad Bank Tower Foundation',
            'Makkah Grand Mosque Expansion',
            'Tabuk Residential Complex A',
            'Buraidah Commercial Center',
            'Wadi Hanifa Restoration',
            'King Abdullah Financial District Phase 3',
            'Al Hamra Beachfront Villas',
            'North Riyadh Business Park',
            'South Jeddah Sewage Treatment',
            'Al Majmaah University Expansion',
            'Najran Border Infrastructure',
            'Hafr Al Batin Road Network',
            'Al Jouf Solar Energy Farm',
            'Sakaka Smart Compound',
            'Qatif Coastal Protection Wall',
            'Dhahran Tech Valley',
            'Al Ahsa Irrigation Canal',
            'Unayzah Water Treatment Plant',
            'Rafha Desert Highway',
            'Sharurah Airport Upgrade',
            'Khafji Offshore Platform Support',
            'Arar Northern Gate Complex',
            'Al Baha Eco Tourism Hub',
            'Taif Mountain Cable Car',
            'Makkah Hills Residential Phase 2',
            'Riyadh Sports Boulevard',
            'Jeddah Islamic Port Gate',
            'Prince Mohammed Bin Salman Library',
            'Al Faisaliah Tower Retrofit',
        ];

        foreach ($projectNames as $i => $name) {
            $company = $companies[$i % $companies->count()];
            $startDate = fake()->dateTimeBetween('-2 years', '-3 months');
            $endDate = fake()->dateTimeBetween('+1 month', '+2 years');

            Project::create([
                'company_id'   => $company->id,
                'name'         => $name,
                'project_code' => strtoupper(fake()->bothify('PRJ-####')),
                'description'  => fake()->paragraph(2),
                'lat'          => fake()->latitude(21, 25),
                'lng'          => fake()->longitude(39, 50),
                'address_1'    => fake()->streetAddress(),
                'address_2'    => fake()->secondaryAddress(),
                'start_date'   => $startDate->format('Y-m-d'),
                'end_date'     => $endDate->format('Y-m-d'),
                'alerts_email' => fake()->companyEmail(),
                'status'       => fake()->randomElement([
                    'active',
                    'active',
                    'active',
                    'planning',
                    'planning',
                    'on_hold',
                    'completed',
                ]),
                'priority'   => fake()->randomElement(['low', 'medium', 'medium', 'high', 'urgent']),
                'ftp_folder' => '/projects/' . str()->slug($name),
                'created_by' => $creator->id,
            ]);
        }
    }
}
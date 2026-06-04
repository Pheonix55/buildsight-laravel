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
            ['name' => 'Al-Rashid Construction',      'email' => 'info@alrashid.sa'],
            ['name' => 'Saudi Build Group',            'email' => 'contact@saudibuild.sa'],
            ['name' => 'Vision Infrastructure',        'email' => 'hello@visioninfra.sa'],
            ['name' => 'Desert Rock Contractors',      'email' => 'ops@desertrock.sa'],
            ['name' => 'Madar Development',            'email' => 'info@madar.sa'],
            ['name' => 'Najd Engineering',             'email' => 'projects@najdeng.sa'],
            ['name' => 'Al-Faisal Projects',           'email' => 'admin@alfaisal.sa'],
            ['name' => 'Gulf Horizon Builders',        'email' => 'info@gulfhorizon.sa'],
            ['name' => 'Riyadh Urban Solutions',       'email' => 'contact@riyadhurban.sa'],
            ['name' => 'Crown Contractors KSA',        'email' => 'info@crownksa.sa'],
            ['name' => 'Al-Jazeera Builders',          'email' => 'info@aljazeerabuilders.sa'],
            ['name' => 'Nakheel Construction KSA',     'email' => 'contact@nakheelksa.sa'],
            ['name' => 'Tameer Holding',               'email' => 'hello@tameerholding.sa'],
            ['name' => 'Bina Al-Arab Group',           'email' => 'ops@binaaarab.sa'],
            ['name' => 'Al-Othaim Contractors',        'email' => 'info@alothaim.sa'],
            ['name' => 'Hejaz Infrastructure',         'email' => 'projects@hejazinfra.sa'],
            ['name' => 'Sarawat Engineering',          'email' => 'admin@sarawateng.sa'],
            ['name' => 'Hijri Development Co',         'email' => 'info@hijridev.sa'],
            ['name' => 'Al-Zamil Construction',        'email' => 'contact@alzamilcon.sa'],
            ['name' => 'Ruwad Urban Builders',         'email' => 'hello@ruwadbuilders.sa'],
            ['name' => 'Al-Khaleej Projects',          'email' => 'ops@alkhaleejprojects.sa'],
            ['name' => 'Makkah Build Solutions',       'email' => 'info@makkahbuild.sa'],
            ['name' => 'Jeddah Prime Contractors',     'email' => 'contact@jeddahprime.sa'],
            ['name' => 'Neom Allied Builders',         'email' => 'hello@neomalliied.sa'],
            ['name' => 'Al-Hamra Civil Works',         'email' => 'projects@alhamracivil.sa'],
            ['name' => 'Tabuk Construction Group',     'email' => 'admin@tabukconstruct.sa'],
            ['name' => 'Dammam Engineering Co',        'email' => 'info@dammameng.sa'],
            ['name' => 'Eastern Province Builders',    'email' => 'contact@easternbuilders.sa'],
            ['name' => 'Al-Noor Infrastructure',       'email' => 'hello@alnoorinfra.sa'],
            ['name' => 'Qassim Development Corp',      'email' => 'ops@qassimdev.sa'],
            ['name' => 'Medina Construction Partners', 'email' => 'info@medinacp.sa'],
            ['name' => 'Saudi Skyline Builders',       'email' => 'contact@saudiskyline.sa'],
            ['name' => 'Wadi Al-Dawasir Contractors',  'email' => 'hello@wadidc.sa'],
            ['name' => 'Al-Salam Civil Engineering',   'email' => 'projects@alsalamcivil.sa'],
            ['name' => 'Burj Al-Arab Contractors',     'email' => 'admin@burjalcontract.sa'],
            ['name' => 'Jubail Industrial Builders',   'email' => 'info@jubailbuilders.sa'],
            ['name' => 'Al-Khobar Constructions',      'email' => 'contact@alkhobarcon.sa'],
            ['name' => 'Red Sea Build Co',             'email' => 'hello@redseabuild.sa'],
            ['name' => 'Yanbu Development Group',      'email' => 'ops@yanbudev.sa'],
            ['name' => 'Aseer Mountain Contractors',   'email' => 'info@aseermountain.sa'],
            ['name' => 'Saudi Heights Engineering',    'email' => 'contact@saudiheights.sa'],
            ['name' => 'Al-Mashriq Builders',          'email' => 'hello@almashriqbuild.sa'],
            ['name' => 'Diriyah Construction Co',      'email' => 'projects@diriyahcon.sa'],
            ['name' => 'Al-Watan Projects KSA',        'email' => 'admin@alwatanksa.sa'],
            ['name' => 'Al-Aqiq Civil Works',          'email' => 'info@alaqiqcivil.sa'],
            ['name' => 'Saudi Green Build',            'email' => 'contact@saudigreenbuild.sa'],
            ['name' => 'Murooj Infrastructure',        'email' => 'hello@muroojinfra.sa'],
            ['name' => 'Buraydah Contractors Guild',   'email' => 'ops@buraydahguild.sa'],
            ['name' => 'Al-Majd Engineering',          'email' => 'info@almajdeng.sa'],
            ['name' => 'Horizon KSA Developers',       'email' => 'contact@horizonksa.sa'],
        ];

        foreach ($companies as $data) {
            Company::firstOrCreate([
                'name'       => $data['name'],
                'email'      => $data['email'],
                'phone'      => fake()->numerify('+966-5########'),
                'mobile'     => fake()->numerify('+966-5########'),
                'website'    => 'https://www.' . str()->slug($data['name']) . '.com',
                'address_1'  => fake()->streetAddress(),
                'country_id' => $country->id,
                'city_id'    => $city->id,
                'status'     => fake()->randomElement(['active', 'active', 'active', 'inactive']),
                'created_by' => $creator->id,
            ]);
        }
    }
}
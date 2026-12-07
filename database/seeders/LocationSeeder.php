<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $districts = [
            ['name' => 'Dhaka', 'division' => 'Dhaka'],
            ['name' => 'Gazipur', 'division' => 'Dhaka'],
            ['name' => 'Narayanganj', 'division' => 'Dhaka'],
            ['name' => 'Tangail', 'division' => 'Dhaka'],
            ['name' => 'Faridpur', 'division' => 'Dhaka'],
            ['name' => 'Chattogram', 'division' => 'Chattogram'],
            ['name' => "Cox's Bazar", 'division' => 'Chattogram'],
            ['name' => 'Cumilla', 'division' => 'Chattogram'],
            ['name' => 'Feni', 'division' => 'Chattogram'],
            ['name' => 'Noakhali', 'division' => 'Chattogram'],
            ['name' => 'Brahmanbaria', 'division' => 'Chattogram'],
            ['name' => 'Bandarban', 'division' => 'Chattogram'],
            ['name' => 'Rangamati', 'division' => 'Chattogram'],
            ['name' => 'Khagrachari', 'division' => 'Chattogram'],
            ['name' => 'Sylhet', 'division' => 'Sylhet'],
            ['name' => 'Sreemangal', 'division' => 'Sylhet'],
            ['name' => 'Moulvibazar', 'division' => 'Sylhet'],
            ['name' => 'Habiganj', 'division' => 'Sylhet'],
            ['name' => 'Sunamganj', 'division' => 'Sylhet'],
            ['name' => 'Rajshahi', 'division' => 'Rajshahi'],
            ['name' => 'Bogura', 'division' => 'Rajshahi'],
            ['name' => 'Pabna', 'division' => 'Rajshahi'],
            ['name' => 'Sirajganj', 'division' => 'Rajshahi'],
            ['name' => 'Naogaon', 'division' => 'Rajshahi'],
            ['name' => 'Khulna', 'division' => 'Khulna'],
            ['name' => 'Jashore', 'division' => 'Khulna'],
            ['name' => 'Kushtia', 'division' => 'Khulna'],
            ['name' => 'Satkhira', 'division' => 'Khulna'],
            ['name' => 'Barishal', 'division' => 'Barishal'],
            ['name' => 'Patuakhali', 'division' => 'Barishal'],
            ['name' => 'Kuakata', 'division' => 'Barishal'],
            ['name' => 'Rangpur', 'division' => 'Rangpur'],
            ['name' => 'Dinajpur', 'division' => 'Rangpur'],
            ['name' => 'Saidpur', 'division' => 'Rangpur'],
            ['name' => 'Mymensingh', 'division' => 'Mymensingh'],
            ['name' => 'Jamalpur', 'division' => 'Mymensingh'],
        ];

        foreach ($districts as $district) {
            Location::updateOrCreate(
                ['slug' => Str::slug($district['name'])],
                [
                    'name' => $district['name'],
                    'division' => $district['division'],
                    'is_active' => true,
                ],
            );
        }
    }
}

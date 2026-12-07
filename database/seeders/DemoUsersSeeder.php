<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $dhaka = Location::firstOrCreate(
            ['slug' => 'dhaka'],
            ['name' => 'Dhaka', 'division' => 'Dhaka', 'is_active' => true],
        );

        $operator = Operator::updateOrCreate(
            ['slug' => 'hanif-enterprise'],
            [
                'name' => 'Hanif Enterprise',
                'trade_license' => 'TL-BD-1001',
                'phone' => '01700000001',
                'email' => 'info@hanif.soforseat.test',
                'commission_rate' => 5.00,
                'status' => 'approved',
            ],
        );

        $counter = Counter::updateOrCreate(
            ['operator_id' => $operator->id, 'name' => 'Gabtoli Main Counter'],
            [
                'location_id' => $dhaka->id,
                'address' => 'Gabtoli Bus Terminal, Dhaka',
                'phone' => '01700000002',
                'is_active' => true,
            ],
        );

        $users = [
            [
                'phone' => '01711111111',
                'email' => 'admin@soforseat.test',
                'name' => 'Platform Super Admin',
                'role' => UserRole::SUPER_ADMIN,
                'operator_id' => null,
                'counter_id' => null,
            ],
            [
                'phone' => '01722222222',
                'email' => 'operator@soforseat.test',
                'name' => 'Hanif Operator Admin',
                'role' => UserRole::OPERATOR_ADMIN,
                'operator_id' => $operator->id,
                'counter_id' => null,
            ],
            [
                'phone' => '01733333333',
                'email' => 'counter@soforseat.test',
                'name' => 'Gabtoli Counter Master',
                'role' => UserRole::COUNTER_MASTER,
                'operator_id' => $operator->id,
                'counter_id' => $counter->id,
            ],
            [
                'phone' => '01744444444',
                'email' => 'passenger@soforseat.test',
                'name' => 'Demo Passenger',
                'role' => UserRole::PASSENGER,
                'operator_id' => null,
                'counter_id' => null,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['phone' => $data['phone']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => 'password',
                    'role' => $data['role'],
                    'operator_id' => $data['operator_id'],
                    'counter_id' => $data['counter_id'],
                    'is_active' => true,
                ],
            );
        }
    }
}

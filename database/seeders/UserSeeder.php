<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Shop Admin',
                'email' => 'admin@coffee.test',
                'password' => 'password',
                'role' => UserRole::Admin,
                'pin_code' => '1111',
                'is_active' => true,
            ],
            [
                'name' => 'Store Manager',
                'email' => 'manager@coffee.test',
                'password' => 'password',
                'role' => UserRole::Manager,
                'pin_code' => '2222',
                'is_active' => true,
            ],
            [
                'name' => 'Front Cashier',
                'email' => 'cashier@coffee.test',
                'password' => 'password',
                'role' => UserRole::Cashier,
                'pin_code' => '3333',
                'is_active' => true,
            ],
            [
                'name' => 'Head Barista',
                'email' => 'barista@coffee.test',
                'password' => 'password',
                'role' => UserRole::Barista,
                'pin_code' => '4444',
                'is_active' => true,
            ],
        ];

        foreach ($users as $data) {
            User::query()->updateOrCreate(
                ['email' => $data['email']],
                $data,
            );
        }
    }
}

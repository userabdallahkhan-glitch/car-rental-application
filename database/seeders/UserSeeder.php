<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Prima Super Admin',
                'email' => 'admin@primacars.bh',
                'phone' => '+973 3300 0001',
                'role' => UserRole::SuperAdmin->value,
            ],
            [
                'name' => 'Fleet Manager',
                'email' => 'manager@primacars.bh',
                'phone' => '+973 3300 0002',
                'role' => UserRole::Admin->value,
            ],
            [
                'name' => 'Support Agent',
                'email' => 'support@primacars.bh',
                'phone' => '+973 3300 0003',
                'role' => UserRole::SupportStaff->value,
            ],
            [
                'name' => 'Demo Customer',
                'email' => 'customer@primacars.bh',
                'phone' => '+973 3300 0004',
                'role' => UserRole::Customer->value,
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [...$data, 'password' => Hash::make('password'), 'email_verified_at' => now()]
            );

            $user->syncRoles([$role]);
        }
    }
}

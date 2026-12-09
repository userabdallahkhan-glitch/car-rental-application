<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('allows staff roles to access the admin panel', function (string $role) {
    $user = User::create([
        'name' => 'Staff User',
        'email' => "{$role}@primacars.bh",
        'password' => 'password',
    ]);
    $user->assignRole($role);

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();
})->with([
    UserRole::SuperAdmin->value,
    UserRole::Admin->value,
    UserRole::SupportStaff->value,
]);

it('blocks customer role from accessing the admin panel', function () {
    $customer = User::create([
        'name' => 'Customer User',
        'email' => 'cust@primacars.bh',
        'password' => 'password',
    ]);
    $customer->assignRole(UserRole::Customer->value);

    $this->actingAs($customer)
        ->get('/admin')
        ->assertForbidden();
});

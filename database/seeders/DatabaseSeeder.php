<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            SettingSeeder::class,
            PageSeeder::class,
            SliderSeeder::class,
            UserSeeder::class,
            CatalogueSeeder::class,
        ]);
    }
}

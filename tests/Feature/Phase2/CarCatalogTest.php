<?php

use App\Livewire\CarCatalog;
use App\Models\Brand;
use App\Models\CarType;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('displays all 5 seeded vehicles on the fleet page', function () {
    $this->get('/cars')
        ->assertOk()
        ->assertSee('Toyota Camry 2025')
        ->assertSee('Mercedes-Benz S-Class 2025')
        ->assertSee('BHD 18.000');
});

it('filters vehicles by category, brand, and max daily BHD rate', function () {
    $suvId = CarType::query()->where('slug', 'suv')->value('id');
    $toyotaId = Brand::query()->where('slug', 'toyota')->value('id');

    Livewire::test(CarCatalog::class)
        ->set('carTypeId', $suvId)
        ->assertSee('Nissan Patrol 2025')
        ->assertSee('Toyota Land Cruiser 2025')
        ->assertDontSee('Toyota Camry 2025')
        ->set('brandId', $toyotaId)
        ->assertSee('Toyota Land Cruiser 2025')
        ->assertDontSee('Nissan Patrol 2025')
        ->set('carTypeId', null)
        ->set('brandId', null)
        ->set('maxDailyBhd', '20')
        ->assertSee('Toyota Camry 2025')
        ->assertDontSee('Mercedes-Benz S-Class 2025');
});

it('renders car detail page with BHD pricing and related vehicles', function () {
    $this->get('/cars/nissan-patrol-2025')
        ->assertOk()
        ->assertSee('Nissan Patrol 2025')
        ->assertSee('BHD 38.000')
        ->assertSee('Toyota Land Cruiser 2025');
});

<?php

use App\Enums\ServiceType;
use App\Models\Addon;
use App\Models\Car;
use App\Models\InsurancePlan;
use App\Models\Location;
use App\Services\PricingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->pricing = app(PricingService::class);
});

it('calculates hourly pricing for rentals under 24 hours with 10% Bahrain VAT', function () {
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    // Self-drive hourly = 4000 fils (BHD 4.000)
    $pickup = Carbon::parse('2026-12-20 10:00', 'Asia/Bahrain');
    $return = Carbon::parse('2026-12-20 14:00', 'Asia/Bahrain'); // 4 hours

    $result = $this->pricing->calculate($car, ServiceType::SelfDrive, $pickup, $return);

    expect($result['billable_days'])->toBe(1)
        ->and($result['base_amount'])->toBe(16000)
        ->and($result['vat_amount'])->toBe(1600)
        ->and($result['total'])->toBe(17600);
});

it('calculates weekly plus daily remainder, insurance, addons, and location fees', function () {
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    // Self-drive: weekly = 110000 fils, daily = 18000 fils
    $pickup = Carbon::parse('2026-12-20 10:00', 'Asia/Bahrain');
    $return = Carbon::parse('2026-12-29 10:00', 'Asia/Bahrain'); // 9 days = 1 week + 2 days

    $airport = Location::query()->where('fee', 3000)->firstOrFail();
    $seef = Location::query()->where('fee', 2000)->firstOrFail();
    $insurance = InsurancePlan::query()->firstOrFail(); // 4000/day
    $addon = Addon::query()->firstOrFail(); // 2000/day

    $result = $this->pricing->calculate(
        car: $car,
        serviceType: ServiceType::SelfDrive,
        pickupAt: $pickup,
        returnAt: $return,
        pickupLocation: $airport,
        dropLocation: $seef,
        insurance: $insurance,
        addons: [$addon],
    );

    // Base: 110000 + (2 * 18000) = 146000
    // Insurance: 9 * 4000 = 36000
    // Addon: 9 * 2000 = 18000
    // Delivery: 3000 + 2000 = 5000
    // Subtotal = 205000, VAT 10% = 20500, Total = 225500
    expect($result['billable_days'])->toBe(9)
        ->and($result['base_amount'])->toBe(146000)
        ->and($result['insurance_amount'])->toBe(36000)
        ->and($result['addons_amount'])->toBe(18000)
        ->and($result['delivery_fee'])->toBe(5000)
        ->and($result['subtotal'])->toBe(205000)
        ->and($result['vat_amount'])->toBe(20500)
        ->and($result['total'])->toBe(225500);
});

it('uses chauffeur tier pricing when chauffeur service is selected', function () {
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    // Chauffeur daily = 45000 fils
    $pickup = Carbon::parse('2026-12-20 10:00', 'Asia/Bahrain');
    $return = Carbon::parse('2026-12-22 10:00', 'Asia/Bahrain'); // 2 days

    $result = $this->pricing->calculate($car, ServiceType::Chauffeur, $pickup, $return);

    expect($result['base_amount'])->toBe(90000)
        ->and($result['vat_amount'])->toBe(9000)
        ->and($result['total'])->toBe(99000)
        ->and($result['deposit'])->toBe(0);
});

<?php

use App\Enums\BookingStatus;
use App\Enums\ServiceType;
use App\Livewire\BookingCheckout;
use App\Livewire\BookingEngine;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Location;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('redirects from the booking engine to available cars with query parameters', function () {
    $location = Location::query()->firstOrFail();

    Livewire::test(BookingEngine::class)
        ->set('serviceType', ServiceType::Chauffeur->value)
        ->set('pickupAt', '2026-12-25T10:00')
        ->set('returnAt', '2026-12-27T10:00')
        ->set('pickupLocationId', $location->id)
        ->call('search')
        ->assertRedirect();
});

it('creates a guest booking via checkout and prevents double booking', function () {
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    Livewire::test(BookingCheckout::class, ['car' => $car])
        ->set('serviceType', ServiceType::SelfDrive->value)
        ->set('pickupAt', '2026-12-25T10:00')
        ->set('returnAt', '2026-12-27T10:00')
        ->set('pickupLocationId', $location->id)
        ->set('dropLocationId', $location->id)
        ->set('guestName', 'Ahmed Isa')
        ->set('guestEmail', 'ahmed@example.com')
        ->set('guestPhone', '+973 3311 2233')
        ->call('submit')
        ->assertRedirect();

    $booking = Booking::query()->where('guest_email', 'ahmed@example.com')->firstOrFail();

    expect($booking->status)->toBe(BookingStatus::PendingPayment)
        ->and($booking->total)->toBe(39600) // 2 * 18000 = 36000 + 10% VAT (3600)
        ->and($booking->logs)->toHaveCount(1);

    // Attempting a second overlapping booking for the same car throws RuntimeException
    expect(fn () => app(BookingService::class)->create([
        'guest_name' => 'Second Driver',
        'guest_email' => 'second@example.com',
        'guest_phone' => '+973 3311 9999',
        'service_type' => ServiceType::SelfDrive->value,
        'car_id' => $car->id,
        'pickup_at' => '2026-12-26 10:00',
        'return_at' => '2026-12-28 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]))->toThrow(RuntimeException::class);
});

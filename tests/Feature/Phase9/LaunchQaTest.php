<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Location;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('serves an XML sitemap with fleet, CMS pages, and active vehicles', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee('/cars')
        ->assertSee('/pages/about-us')
        ->assertSee('/cars/toyota-camry-2025');
});

it('expires pending bookings via the scheduled artisan command', function () {
    $car = Car::query()->firstOrFail();
    $location = Location::query()->firstOrFail();

    $booking = Booking::query()->create([
        'reference' => 'PCR-CMD-001',
        'guest_name' => 'Cmd Tester',
        'guest_email' => 'cmd@example.com',
        'guest_phone' => '+973 3300 1234',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => now()->addDays(2),
        'return_at' => now()->addDays(4),
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
        'status' => BookingStatus::PendingPayment->value,
        'expires_at' => now()->subMinutes(10),
    ]);

    $this->artisan('bookings:expire-pending')
        ->expectsOutput('Expired 1 pending booking(s).')
        ->assertExitCode(0);

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
});

<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\ServiceType;
use App\Models\AvailabilityBlock;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Location;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->service = app(AvailabilityService::class);
});

it('detects overlapping bookings, active holds, expired holds, and maintenance blocks', function () {
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->firstOrFail();

    $pickup = Carbon::parse('2026-12-15 10:00', 'Asia/Bahrain');
    $return = Carbon::parse('2026-12-17 10:00', 'Asia/Bahrain');

    expect($this->service->isCarAvailable($car, $pickup, $return))->toBeTrue();

    // Active booked reservation blocks overlap
    $booked = Booking::query()->create([
        'reference' => 'PCR-TEST-001',
        'guest_name' => 'Ali',
        'guest_email' => 'ali@example.com',
        'guest_phone' => '+97333001122',
        'service_type' => ServiceType::SelfDrive->value,
        'car_id' => $car->id,
        'pickup_at' => $pickup->copy()->addHours(2),
        'return_at' => $return->copy()->subHours(2),
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
        'status' => BookingStatus::Booked->value,
    ]);

    expect($this->service->isCarAvailable($car, $pickup, $return))->toBeFalse()
        ->and($this->service->isCarAvailable($car, $pickup, $return, $booked->id))->toBeTrue();

    // Expired pending_payment hold does NOT block availability
    $booked->update(['status' => BookingStatus::PendingPayment->value, 'expires_at' => now()->subMinute()]);
    expect($this->service->isCarAvailable($car, $pickup, $return))->toBeTrue();

    // Active pending_payment hold DOES block availability
    $booked->update(['expires_at' => now()->addMinutes(10)]);
    expect($this->service->isCarAvailable($car, $pickup, $return))->toBeFalse();

    // Cancelled booking does not block, but maintenance block does
    $booked->update(['status' => BookingStatus::Cancelled->value]);
    AvailabilityBlock::query()->create([
        'car_id' => $car->id,
        'starts_at' => $pickup->copy()->subHour(),
        'ends_at' => $pickup->copy()->addHour(),
        'reason' => 'Scheduled service',
    ]);
    expect($this->service->isCarAvailable($car, $pickup, $return))->toBeFalse();

    // Car in maintenance status is unavailable
    $car->update(['status' => CarStatus::Maintenance->value]);
    expect($this->service->isCarAvailable($car, $pickup->copy()->addDays(5), $return->copy()->addDays(5)))->toBeFalse();
});

it('expires stale pending_payment bookings', function () {
    $car = Car::query()->firstOrFail();
    $location = Location::query()->firstOrFail();

    $booking = Booking::query()->create([
        'reference' => 'PCR-EXP-001',
        'guest_name' => 'Sara',
        'guest_email' => 'sara@example.com',
        'guest_phone' => '+97333001123',
        'service_type' => ServiceType::SelfDrive->value,
        'car_id' => $car->id,
        'pickup_at' => now()->addDays(2),
        'return_at' => now()->addDays(4),
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
        'status' => BookingStatus::PendingPayment->value,
        'expires_at' => now()->subMinutes(5),
    ]);

    expect($this->service->expirePendingBookings())->toBe(1)
        ->and($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
});

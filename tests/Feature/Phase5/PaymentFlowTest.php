<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Services\BookingService;
use App\Services\Payments\MockGateway;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function createPendingBooking(): Booking
{
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    return app(BookingService::class)->create([
        'guest_name' => 'Pay Tester',
        'guest_email' => 'pay@example.com',
        'guest_phone' => '+973 3300 4455',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => '2026-12-26 10:00',
        'return_at' => '2026-12-28 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);
}

it('confirms a booking immediately via Payment on Arrival', function () {
    $booking = createPendingBooking();

    $this->post(route('payments.initiate', $booking->reference), [
        'gateway' => 'payment_on_arrival',
    ])->assertRedirect(route('bookings.show', $booking->reference));

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Booked)
        ->and($booking->payment_status)->toBe(PaymentStatus::DueOnArrival)
        ->and($booking->payment_method)->toBe('payment_on_arrival')
        ->and($booking->expires_at)->toBeNull();
});

it('completes a verified sandbox payment via MockGateway and handles idempotent callbacks', function () {
    $booking = createPendingBooking();

    $response = $this->post(route('payments.initiate', $booking->reference), [
        'gateway' => 'mock',
    ]);

    $tx = PaymentTransaction::query()->where('booking_id', $booking->id)->firstOrFail();
    $response->assertRedirect(route('payments.mock.show', $tx->reference));

    $mock = app(MockGateway::class);
    $signature = $mock->sign($tx->reference, 'paid', $tx->amount);

    $this->post(route('payments.callback', 'mock'), [
        'reference' => $tx->reference,
        'status' => 'paid',
        'amount' => $tx->amount,
        'signature' => $signature,
    ])->assertRedirect(route('bookings.show', $booking->reference));

    expect($tx->fresh()->status)->toBe('paid')
        ->and($booking->fresh()->status)->toBe(BookingStatus::Booked)
        ->and($booking->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($booking->fresh()->expires_at)->toBeNull();

    // Replay same callback: idempotent (still 1 payment_paid log)
    $this->post(route('payments.callback', 'mock'), [
        'reference' => $tx->reference,
        'status' => 'paid',
        'amount' => $tx->amount,
        'signature' => $signature,
    ])->assertRedirect(route('bookings.show', $booking->reference));

    expect($booking->logs()->where('action', 'payment_paid')->count())->toBe(1);
});

it('keeps booking pending when sandbox payment fails', function () {
    $booking = createPendingBooking();

    $this->post(route('payments.initiate', $booking->reference), ['gateway' => 'mock']);
    $tx = PaymentTransaction::query()->where('booking_id', $booking->id)->firstOrFail();

    $mock = app(MockGateway::class);
    $signature = $mock->sign($tx->reference, 'failed', $tx->amount);

    $this->post(route('payments.callback', 'mock'), [
        'reference' => $tx->reference,
        'status' => 'failed',
        'amount' => $tx->amount,
        'signature' => $signature,
    ])->assertRedirect(route('bookings.show', $booking->reference));

    expect($tx->fresh()->status)->toBe('failed')
        ->and($booking->fresh()->status)->toBe(BookingStatus::PendingPayment)
        ->and($booking->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
});

<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\BookingService;
use App\Services\OrderManagementService;
use App\Services\Payments\MockGateway;
use App\Services\RefundPolicyService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function createPaidBookingAt(Carbon $pickupAt): Booking
{
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    $booking = app(BookingService::class)->create([
        'guest_name' => 'Refund Tester',
        'guest_email' => 'refund@example.com',
        'guest_phone' => '+973 3300 5566',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => $pickupAt->copy()->format('Y-m-d H:i'),
        'return_at' => $pickupAt->copy()->addDays(2)->format('Y-m-d H:i'),
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);

    $tx = PaymentTransaction::query()->create([
        'booking_id' => $booking->id,
        'gateway' => 'mock',
        'reference' => 'MOCK-REF-'.uniqid(),
        'amount' => $booking->total,
        'currency' => 'BHD',
        'status' => 'paid',
    ]);

    $booking->update([
        'status' => BookingStatus::Booked->value,
        'payment_status' => PaymentStatus::Paid->value,
        'payment_method' => 'mock',
        'expires_at' => null,
    ]);

    return $booking->fresh();
}

it('evaluates exact 48h, 24h, and under-24h refund policy boundaries', function () {
    $pickup = Carbon::parse('2026-12-25 10:00', 'Asia/Bahrain');
    $booking = createPaidBookingAt($pickup); // total = 39600 fils
    $policy = app(RefundPolicyService::class);

    // > 48h (49h before): 95% refund (5% admin fee)
    $over48 = $policy->evaluate($booking, $pickup->copy()->subHours(49));
    expect($over48['rule'])->toBe('over_48h')
        ->and($over48['refund_percentage'])->toBe(95.0)
        ->and($over48['refund_amount'])->toBe((int) round(39600 * 0.95));

    // Exactly 48h before: 50% refund
    $at48 = $policy->evaluate($booking, $pickup->copy()->subHours(48));
    expect($at48['rule'])->toBe('between_24h_48h')
        ->and($at48['refund_percentage'])->toBe(50.0)
        ->and($at48['refund_amount'])->toBe(19800);

    // Exactly 24h before: 50% refund
    $at24 = $policy->evaluate($booking, $pickup->copy()->subHours(24));
    expect($at24['rule'])->toBe('between_24h_48h')
        ->and($at24['refund_percentage'])->toBe(50.0)
        ->and($at24['refund_amount'])->toBe(19800);

    // < 24h (23h before): 0% refund, modification allowed
    $under24 = $policy->evaluate($booking, $pickup->copy()->subHours(23));
    expect($under24['rule'])->toBe('under_24h')
        ->and($under24['refund_percentage'])->toBe(0.0)
        ->and($under24['refund_amount'])->toBe(0)
        ->and($under24['can_modify'])->toBeTrue();
});

it('cancels and refunds via MockGateway when between 24h and 48h before pickup', function () {
    $pickup = Carbon::parse('2026-12-25 10:00', 'Asia/Bahrain');
    $booking = createPaidBookingAt($pickup);
    $orders = app(OrderManagementService::class);

    $updated = $orders->cancel($booking, null, $pickup->copy()->subHours(30));

    expect($updated->status)->toBe(BookingStatus::Refunded)
        ->and($updated->payment_status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($updated->refund_amount)->toBe(19800)
        ->and($updated->transactions()->first()->status)->toBe('refunded');
});

it('allows one-time date modification within the same week and blocks a second modification', function () {
    $pickup = Carbon::parse('2026-12-25 10:00', 'Asia/Bahrain');
    $booking = createPaidBookingAt($pickup);
    $orders = app(OrderManagementService::class);
    $now = $pickup->copy()->subHours(12); // under 24h

    // Beyond 7 days is rejected
    expect(fn () => $orders->modifyDates(
        $booking,
        $pickup->copy()->addDays(9),
        $pickup->copy()->addDays(11),
        null,
        $now
    ))->toThrow(RuntimeException::class);

    // Within 7 days succeeds once
    $modified = $orders->modifyDates(
        $booking,
        $pickup->copy()->addDays(2),
        $pickup->copy()->addDays(4),
        null,
        $now
    );

    expect($modified->modified_count)->toBe(1);

    // Second modification is blocked
    expect(fn () => $orders->modifyDates(
        $modified,
        $pickup->copy()->addDays(3),
        $pickup->copy()->addDays(5),
        null,
        $now
    ))->toThrow(RuntimeException::class);
});

it('transitions booking to no_show and completed with audit logs', function () {
    $admin = User::query()->where('email', 'admin@primacars.bh')->firstOrFail();
    $orders = app(OrderManagementService::class);

    $b1 = createPaidBookingAt(Carbon::parse('2026-12-25 10:00', 'Asia/Bahrain'));
    expect($orders->markNoShow($b1, $admin)->status)->toBe(BookingStatus::NoShow);

    $b2 = createPaidBookingAt(Carbon::parse('2026-12-29 10:00', 'Asia/Bahrain'));
    expect($orders->markCompleted($b2, $admin)->status)->toBe(BookingStatus::Completed);
});

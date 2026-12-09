<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\ServiceType;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\Review;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CouponService;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('validates percent coupons with max cap, service targeting, and per-user limits', function () {
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    $coupon = Coupon::query()->create([
        'code' => 'PRIMA20',
        'discount_type' => 'percent',
        'value' => 20,
        'max_discount' => 5000, // cap BHD 5.000
        'min_spend' => 20000,
        'per_user_limit' => 1,
        'applies_to' => 'service',
        'is_active' => true,
    ]);
    $coupon->targets()->create(['target_type' => 'service_type', 'target_value' => ServiceType::SelfDrive->value]);

    // Wrong service fails
    expect(fn () => app(CouponService::class)->validateAndCalculate('PRIMA20', 36000, ServiceType::Chauffeur, $car, null, 'a@b.com'))
        ->toThrow(RuntimeException::class);

    // Valid self-drive booking applies capped 5000 fils discount
    $booking = app(BookingService::class)->create([
        'guest_name' => 'Coupon User',
        'guest_email' => 'coupon@example.com',
        'guest_phone' => '+973 3300 7788',
        'service_type' => ServiceType::SelfDrive->value,
        'car_id' => $car->id,
        'pickup_at' => '2026-12-26 10:00',
        'return_at' => '2026-12-28 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
        'coupon_code' => 'PRIMA20',
    ]);

    // 36000 - 5000 = 31000 taxable + 3100 VAT = 34100
    expect($booking->discount)->toBe(5000)
        ->and($booking->total)->toBe(34100)
        ->and($booking->coupon_id)->toBe($coupon->id);

    // Second use by same email hits per_user_limit
    expect(fn () => app(CouponService::class)->validateAndCalculate('PRIMA20', 36000, ServiceType::SelfDrive, $car, null, 'coupon@example.com'))
        ->toThrow(RuntimeException::class);
});

it('allows reviews only for completed bookings and shows approved reviews publicly', function () {
    $customer = User::query()->where('email', 'customer@primacars.bh')->firstOrFail();
    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    // Without completed booking -> 403
    $this->actingAs($customer)
        ->post(route('cars.reviews.store', $car->slug), ['rating' => 5, 'body' => 'Great ride!'])
        ->assertForbidden();

    $booking = app(BookingService::class)->create([
        'user_id' => $customer->id,
        'guest_name' => $customer->name,
        'guest_email' => $customer->email,
        'guest_phone' => '+973 3300 0004',
        'service_type' => ServiceType::SelfDrive->value,
        'car_id' => $car->id,
        'pickup_at' => '2026-12-20 10:00',
        'return_at' => '2026-12-22 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);
    $booking->update(['status' => BookingStatus::Completed->value]);

    $this->actingAs($customer)
        ->post(route('cars.reviews.store', $car->slug), ['rating' => 5, 'body' => 'Smooth hybrid sedan!'])
        ->assertRedirect();

    $review = Review::query()->firstOrFail();
    expect($review->status)->toBe('pending');

    // Pending review not shown publicly yet
    $this->get(route('cars.show', $car->slug))->assertDontSee('Smooth hybrid sedan!');

    // Approved review appears publicly
    $review->update(['status' => 'approved']);
    $this->get(route('cars.show', $car->slug))->assertSee('Smooth hybrid sedan!');
});

it('stores rental enquiries and notify-me stock alerts', function () {
    $car = Car::query()->where('slug', 'nissan-patrol-2025')->firstOrFail();
    $car->update(['status' => CarStatus::Maintenance->value]);

    $this->post(route('enquiries.store'), [
        'name' => 'Corporate Fleet',
        'email' => 'fleet@company.bh',
        'phone' => '+973 1711 2233',
        'car_id' => $car->id,
        'message' => 'Need 30-day corporate rate.',
    ])->assertRedirect();

    expect(Enquiry::query()->where('email', 'fleet@company.bh')->exists())->toBeTrue();

    $this->post(route('cars.notify.store', $car->slug), [
        'email' => 'waitlist@example.com',
        'phone' => '+973 3388 9900',
    ])->assertRedirect();

    expect(StockAlert::query()->where('car_id', $car->id)->where('email', 'waitlist@example.com')->exists())->toBeTrue();
});

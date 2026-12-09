<?php

use App\Mail\BookingStatusMail;
use App\Models\Car;
use App\Models\Location;
use App\Models\NotificationLog;
use App\Services\BookingService;
use App\Services\OrderManagementService;
use App\Services\ReportService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('queues confirmation email and sends SMS via LogSmsDriver on Payment on Arrival', function () {
    Mail::fake();

    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    $booking = app(BookingService::class)->create([
        'guest_name' => 'Notify Tester',
        'guest_email' => 'notify@example.com',
        'guest_phone' => '+973 3300 8899',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => '2026-12-26 10:00',
        'return_at' => '2026-12-28 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);

    $this->post(route('payments.initiate', $booking->reference), ['gateway' => 'payment_on_arrival'])
        ->assertRedirect();

    Mail::assertQueued(BookingStatusMail::class, fn ($m) => $m->hasTo('notify@example.com'));

    expect(NotificationLog::query()->where('channel', 'email')->where('template', 'booking_confirmed')->exists())->toBeTrue()
        ->and(NotificationLog::query()->where('channel', 'sms')->where('template', 'booking_confirmed_sms')->where('status', 'sent')->exists())->toBeTrue();
});

it('queues email on booking cancellation and modification', function () {
    Mail::fake();

    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    $booking = app(BookingService::class)->create([
        'guest_name' => 'Order Notify',
        'guest_email' => 'order@example.com',
        'guest_phone' => '+973 3300 7700',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => '2026-12-26 10:00',
        'return_at' => '2026-12-28 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);

    $orders = app(OrderManagementService::class);
    $modified = $orders->modifyDates(
        $booking,
        Carbon::parse('2026-12-27 10:00', 'Asia/Bahrain'),
        Carbon::parse('2026-12-29 10:00', 'Asia/Bahrain'),
        null,
        Carbon::parse('2026-12-26 00:00', 'Asia/Bahrain')
    );

    $orders->cancel($modified, null, Carbon::parse('2026-12-26 01:00', 'Asia/Bahrain'));

    Mail::assertQueued(BookingStatusMail::class, 2);
    expect(NotificationLog::query()->where('template', 'booking_modified')->exists())->toBeTrue()
        ->and(NotificationLog::query()->where('template', 'booking_cancelled')->exists())->toBeTrue();
});

it('generates best cars, best types, latest orders, and valid xlsx exports', function () {
    Mail::fake();

    $car = Car::query()->where('slug', 'toyota-camry-2025')->firstOrFail();
    $location = Location::query()->where('fee', 0)->firstOrFail();

    $booking = app(BookingService::class)->create([
        'guest_name' => 'Report Customer',
        'guest_email' => 'report@example.com',
        'guest_phone' => '+973 3300 1111',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => '2026-12-26 10:00',
        'return_at' => '2026-12-28 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);

    $this->post(route('payments.initiate', $booking->reference), ['gateway' => 'payment_on_arrival']);

    $reports = app(ReportService::class);
    $from = now()->subDay();
    $to = now()->addDay();

    expect($reports->bestRentingCars($from, $to))->toHaveCount(1)
        ->and($reports->bestRentingTypes($from, $to))->toHaveCount(1)
        ->and($reports->latestOrders($from, $to))->toHaveCount(1);

    $xlsxPath = $reports->exportXlsx('best_cars', $from, $to);
    expect(file_exists($xlsxPath))->toBeTrue()
        ->and(filesize($xlsxPath))->toBeGreaterThan(0);

    @unlink($xlsxPath);
});

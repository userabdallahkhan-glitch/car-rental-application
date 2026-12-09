<?php

use App\Services\AvailabilityService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire-pending', function (AvailabilityService $availability) {
    $count = $availability->expirePendingBookings();
    $this->info("Expired {$count} pending booking(s).");
})->purpose('Expire pending_payment bookings whose hold window has elapsed.');

Schedule::command('bookings:expire-pending')->everyFiveMinutes();

<?php

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CustomerDocument;
use App\Models\Location;
use App\Models\User;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('registers a customer, links prior guest bookings, and restricts admin access', function () {
    $car = Car::query()->firstOrFail();
    $location = Location::query()->firstOrFail();

    $guestBooking = app(BookingService::class)->create([
        'guest_name' => 'Zainab Ali',
        'guest_email' => 'zainab@example.com',
        'guest_phone' => '+973 3399 1122',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => '2026-12-22 10:00',
        'return_at' => '2026-12-24 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);

    $this->post('/register', [
        'name' => 'Zainab Ali',
        'email' => 'zainab@example.com',
        'phone' => '+973 3399 1122',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ])->assertRedirect(route('account.bookings'));

    $user = User::query()->where('email', 'zainab@example.com')->firstOrFail();
    expect($user->hasRole(UserRole::Customer->value))->toBeTrue()
        ->and($guestBooking->fresh()->user_id)->toBe($user->id);

    $this->actingAs($user)
        ->get('/account/bookings')
        ->assertOk()
        ->assertSee($guestBooking->reference);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('authenticates a customer via Google Socialite callback', function () {
    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getId')->andReturn('google-12345');
    $socialiteUser->shouldReceive('getName')->andReturn('Noor Hassan');
    $socialiteUser->shouldReceive('getEmail')->andReturn('noor@example.com');

    $driver = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
    $driver->shouldReceive('user')->andReturn($socialiteUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

    $this->get('/auth/google/callback')->assertRedirect(route('account.bookings'));

    $user = User::query()->where('email', 'noor@example.com')->firstOrFail();
    expect($user->provider)->toBe('google')
        ->and($user->provider_id)->toBe('google-12345')
        ->and($user->hasRole(UserRole::Customer->value))->toBeTrue();
});

it('stores customer documents on private local disk and enforces ownership authorization', function () {
    Storage::fake('local');

    $owner = User::query()->where('email', 'customer@primacars.bh')->firstOrFail();
    $otherCustomer = User::query()->create([
        'name' => 'Other Customer',
        'email' => 'other@example.com',
        'password' => 'password',
    ]);
    $otherCustomer->assignRole(UserRole::Customer->value);

    $this->actingAs($owner)->post('/account/documents', [
        'type' => 'licence',
        'expiry_date' => '2028-12-31',
        'file' => UploadedFile::fake()->image('licence.jpg'),
    ])->assertRedirect();

    $doc = CustomerDocument::query()->where('user_id', $owner->id)->firstOrFail();
    Storage::disk('local')->assertExists($doc->file_path);

    // Owner can view
    $this->actingAs($owner)->get(route('account.documents.download', $doc))->assertOk();

    // Another customer is forbidden
    $this->actingAs($otherCustomer)->get(route('account.documents.download', $doc))->assertForbidden();

    // Staff can view
    $admin = User::query()->where('email', 'admin@primacars.bh')->firstOrFail();
    $this->actingAs($admin)->get(route('account.documents.download', $doc))->assertOk();
});

it('allows guest booking lookup with matching reference and email only', function () {
    $car = Car::query()->firstOrFail();
    $location = Location::query()->firstOrFail();

    $booking = app(BookingService::class)->create([
        'guest_name' => 'Guest Driver',
        'guest_email' => 'guest@example.com',
        'guest_phone' => '+973 3300 9988',
        'service_type' => 'self_drive',
        'car_id' => $car->id,
        'pickup_at' => '2026-12-28 10:00',
        'return_at' => '2026-12-30 10:00',
        'pickup_location_id' => $location->id,
        'drop_location_id' => $location->id,
    ]);

    $this->post('/bookings/lookup', [
        'reference' => $booking->reference,
        'email' => 'wrong@example.com',
    ])->assertSessionHasErrors('reference');

    $this->post('/bookings/lookup', [
        'reference' => $booking->reference,
        'email' => 'guest@example.com',
    ])->assertRedirect(route('bookings.show', $booking->reference));
});

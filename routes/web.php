<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CarInteractionController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SitemapController;
use App\Livewire\BookingCheckout;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/cars', [CarController::class, 'index'])->name('cars.index');
Route::get('/cars/{slug}', [CarController::class, 'show'])->name('cars.show');
Route::post('/cars/{car:slug}/reviews', [CarInteractionController::class, 'storeReview'])
    ->middleware('auth')
    ->name('cars.reviews.store');
Route::post('/cars/{car:slug}/notify', [CarInteractionController::class, 'storeStockAlert'])
    ->middleware('throttle:10,1')
    ->name('cars.notify.store');
Route::post('/enquiries', [CarInteractionController::class, 'storeEnquiry'])
    ->middleware('throttle:10,1')
    ->name('enquiries.store');
Route::get('/checkout/{car:slug}', BookingCheckout::class)->name('checkout.show');

Route::get('/bookings/lookup', [BookingController::class, 'lookupForm'])->name('bookings.lookup');
Route::post('/bookings/lookup', [BookingController::class, 'lookup'])
    ->middleware('throttle:15,1')
    ->name('bookings.lookup.submit');
Route::get('/bookings/{booking:reference}', [BookingController::class, 'show'])->name('bookings.show');
Route::post('/bookings/{booking:reference}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
Route::post('/bookings/{booking:reference}/modify', [BookingController::class, 'modify'])->name('bookings.modify');
Route::post('/bookings/{booking:reference}/pay', [PaymentController::class, 'initiate'])->name('payments.initiate');

Route::get('/payments/mock/{transaction:reference}', [PaymentController::class, 'showMock'])->name('payments.mock.show');
Route::match(['get', 'post'], '/payments/callback/{gateway}', [PaymentController::class, 'callback'])->name('payments.callback');

Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');
Route::get('/pages/{slug}', [PageController::class, 'show'])->name('pages.show');

// Customer Auth & Google Socialite
Route::middleware('guest')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/auth/google', [SocialAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

Route::post('/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated Customer Area
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/bookings', [CustomerAccountController::class, 'bookings'])->name('bookings');
    Route::get('/profile', [CustomerAccountController::class, 'profile'])->name('profile');
    Route::put('/profile', [CustomerAccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/documents', [CustomerAccountController::class, 'uploadDocument'])->name('documents.store');
    Route::get('/documents/{document}', [CustomerAccountController::class, 'downloadDocument'])->name('documents.download');
    Route::delete('/documents/{document}', [CustomerAccountController::class, 'deleteDocument'])->name('documents.destroy');
});

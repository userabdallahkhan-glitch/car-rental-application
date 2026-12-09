<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\Review;
use App\Models\StockAlert;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarInteractionController extends Controller
{
    public function storeReview(Request $request, Car $car): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $completedBooking = Booking::query()
            ->where('user_id', $request->user()->id)
            ->where('car_id', $car->id)
            ->where('status', BookingStatus::Completed->value)
            ->first();

        abort_unless($completedBooking !== null, 403, 'You can only review a vehicle after completing a booking.');

        Review::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'car_id' => $car->id, 'booking_id' => $completedBooking->id],
            ['rating' => $validated['rating'], 'body' => $validated['body'], 'status' => 'pending']
        );

        return back()->with('status', 'Thank you! Your review has been submitted for moderation.');
    }

    public function storeEnquiry(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'car_id' => ['nullable', 'exists:cars,id'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $enquiry = Enquiry::query()->create([...$validated, 'status' => 'new']);
        $notifications->sendEnquiryReceived($enquiry);

        return back()->with('status', 'Your rental enquiry has been received. Our team will contact you shortly.');
    }

    public function storeStockAlert(Request $request, Car $car): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        StockAlert::query()->firstOrCreate(
            ['car_id' => $car->id, 'email' => $validated['email'], 'notified_at' => null],
            ['phone' => $validated['phone'] ?? null]
        );

        return back()->with('status', 'We will notify you as soon as this vehicle becomes available.');
    }
}

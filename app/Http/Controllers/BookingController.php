<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\OrderManagementService;
use App\Services\RefundPolicyService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function show(Booking $booking, RefundPolicyService $refundPolicy): View
    {
        $booking->load(['car.brand', 'pickupLocation', 'dropLocation', 'insurance', 'addons.addon', 'logs.user']);
        $policy = $refundPolicy->evaluate($booking);

        return view('bookings.show', compact('booking', 'policy'));
    }

    public function lookupForm(): View
    {
        return view('bookings.lookup');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email'],
        ]);

        $booking = Booking::query()
            ->where('reference', trim($validated['reference']))
            ->where('guest_email', trim($validated['email']))
            ->first();

        if (! $booking) {
            return back()->withErrors([
                'reference' => 'No booking found matching that reference and email.',
            ])->withInput();
        }

        return redirect()->route('bookings.show', $booking->reference);
    }

    public function cancel(Request $request, Booking $booking, OrderManagementService $orders): RedirectResponse
    {
        try {
            $orders->cancel($booking, $request->user());

            return redirect()->route('bookings.show', $booking->reference)
                ->with('status', 'Booking cancelled according to our refund policy.');
        } catch (RuntimeException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }
    }

    public function modify(Request $request, Booking $booking, OrderManagementService $orders): RedirectResponse
    {
        $validated = $request->validate([
            'pickup_at' => ['required', 'date'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
        ]);

        try {
            $orders->modifyDates(
                booking: $booking,
                newPickupAt: Carbon::parse($validated['pickup_at'], 'Asia/Bahrain'),
                newReturnAt: Carbon::parse($validated['return_at'], 'Asia/Bahrain'),
                actor: $request->user(),
            );

            return redirect()->route('bookings.show', $booking->reference)
                ->with('status', 'Booking dates updated (1-time modification used).');
        } catch (RuntimeException $e) {
            return back()->withErrors(['modify' => $e->getMessage()]);
        }
    }
}

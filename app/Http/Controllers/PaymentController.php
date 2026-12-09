<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\PaymentTransaction;
use App\Services\NotificationService;
use App\Services\Payments\MockGateway;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    public function initiate(Request $request, Booking $booking, PaymentGatewayManager $manager): RedirectResponse
    {
        if ($booking->status !== BookingStatus::PendingPayment) {
            return redirect()->route('bookings.show', $booking->reference)
                ->with('status', 'This booking is not awaiting payment.');
        }

        $validated = $request->validate([
            'gateway' => ['required', 'string'],
        ]);

        $gateway = $manager->resolve($validated['gateway']);
        $result = $gateway->initiate($booking);

        if (! empty($result['redirect_url'])) {
            return redirect()->away($result['redirect_url']);
        }

        return redirect()->route('bookings.show', $booking->reference)
            ->with('status', 'Booking confirmed!');
    }

    public function showMock(PaymentTransaction $transaction, MockGateway $mock): View
    {
        $transaction->load('booking.car');

        return view('payments.mock', [
            'transaction' => $transaction,
            'paidSignature' => $mock->sign($transaction->reference, 'paid', $transaction->amount),
            'failedSignature' => $mock->sign($transaction->reference, 'failed', $transaction->amount),
        ]);
    }

    public function callback(
        Request $request,
        string $gateway,
        PaymentGatewayManager $manager,
        NotificationService $notifications
    ): RedirectResponse
    {
        $driver = $manager->resolve($gateway);
        $payload = $driver->handleCallback($request);

        $result = DB::transaction(function () use ($gateway, $payload) {
            /** @var PaymentTransaction $transaction */
            $transaction = PaymentTransaction::query()
                ->where('reference', $payload['reference'])
                ->where('gateway', $gateway)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Booking $booking */
            $booking = Booking::query()
                ->whereKey($transaction->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotent check: already paid
            if ($transaction->status === 'paid') {
                return ['booking' => $booking, 'just_paid' => false];
            }

            if ($payload['success'] && $payload['amount'] !== $transaction->amount) {
                throw new RuntimeException('Payment amount mismatch.');
            }

            if ($payload['success']) {
                $transaction->update([
                    'status' => 'paid',
                    'raw_response' => $payload['raw'],
                ]);

                $booking->update([
                    'status' => BookingStatus::Booked->value,
                    'payment_status' => PaymentStatus::Paid->value,
                    'payment_method' => $gateway,
                    'expires_at' => null,
                ]);

                BookingLog::query()->create([
                    'booking_id' => $booking->id,
                    'action' => 'payment_paid',
                    'note' => "Payment verified via {$gateway} ({$transaction->reference}).",
                ]);

                return ['booking' => $booking->fresh(), 'just_paid' => true];
            } else {
                $transaction->update([
                    'status' => 'failed',
                    'raw_response' => $payload['raw'],
                ]);

                BookingLog::query()->create([
                    'booking_id' => $booking->id,
                    'action' => 'payment_failed',
                    'note' => "Payment failed via {$gateway} ({$transaction->reference}).",
                ]);
            }

            return ['booking' => $booking, 'just_paid' => false];
        });

        if ($result['just_paid']) {
            $notifications->sendBookingConfirmed($result['booking']);
        }

        return redirect()->route('bookings.show', $result['booking']->reference)
            ->with('status', $payload['success'] ? 'Payment completed and booking confirmed!' : 'Payment failed. Please try again.');
    }
}

<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\PaymentTransaction;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentOnArrivalGateway implements PaymentGateway
{
    public function code(): string
    {
        return 'payment_on_arrival';
    }

    public function label(): string
    {
        return 'Payment on Arrival (Pay at Pickup)';
    }

    public function initiate(Booking $booking): array
    {
        return DB::transaction(function () use ($booking) {
            $transaction = PaymentTransaction::query()->create([
                'booking_id' => $booking->id,
                'gateway' => $this->code(),
                'reference' => 'POA-'.Str::upper(Str::random(10)),
                'amount' => $booking->total,
                'currency' => 'BHD',
                'status' => 'initiated',
                'raw_response' => ['mode' => 'due_on_arrival'],
            ]);

            $booking->update([
                'status' => BookingStatus::Booked->value,
                'payment_status' => PaymentStatus::DueOnArrival->value,
                'payment_method' => $this->code(),
                'expires_at' => null,
            ]);

            BookingLog::query()->create([
                'booking_id' => $booking->id,
                'action' => 'confirmed_poa',
                'note' => 'Booking confirmed with Payment on Arrival.',
                'by_user' => auth()->id(),
            ]);

            app(NotificationService::class)->sendBookingConfirmed($booking->fresh());

            return [
                'completed' => true,
                'transaction' => $transaction,
            ];
        });
    }

    public function handleCallback(Request $request): array
    {
        return ['success' => true, 'reference' => (string) $request->input('reference'), 'amount' => 0, 'raw' => []];
    }

    public function verify(PaymentTransaction $transaction): bool
    {
        return true;
    }

    public function refund(PaymentTransaction $transaction, int $amountFils, ?string $reason = null): bool
    {
        return false; // No online payment collected to refund automatically
    }
}

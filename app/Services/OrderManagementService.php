<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Car;
use App\Models\User;
use App\Services\Payments\PaymentGatewayManager;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderManagementService
{
    public function __construct(
        private readonly RefundPolicyService $refundPolicy,
        private readonly AvailabilityService $availability,
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly NotificationService $notifications,
    ) {}

    public function cancel(Booking $booking, ?User $actor = null, ?CarbonInterface $now = null): Booking
    {
        $updated = DB::transaction(function () use ($booking, $actor, $now) {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $policy = $this->refundPolicy->evaluate($locked, $now);
            if (! $policy['can_cancel']) {
                throw new RuntimeException('This booking cannot be cancelled.');
            }

            $refundAmount = $policy['refund_amount'];
            $newStatus = BookingStatus::Cancelled;
            $newPaymentStatus = $locked->payment_status;

            if ($refundAmount > 0 && $locked->payment_status === PaymentStatus::Paid) {
                $paidTx = $locked->transactions()->where('status', 'paid')->first();
                $refundedViaGateway = false;

                if ($paidTx) {
                    try {
                        $gateway = $this->gatewayManager->resolve($paidTx->gateway);
                        $refundedViaGateway = $gateway->refund($paidTx, $refundAmount, $policy['reason']);
                    } catch (\Throwable) {
                        $refundedViaGateway = false;
                    }
                }

                $newStatus = BookingStatus::Refunded;
                $newPaymentStatus = $refundAmount >= $locked->total
                    ? PaymentStatus::Refunded
                    : PaymentStatus::PartiallyRefunded;

                $note = $refundedViaGateway
                    ? "{$policy['reason']} Gateway refund processed."
                    : "{$policy['reason']} Marked for manual refund.";
            } else {
                $note = $policy['reason'];
            }

            $locked->update([
                'status' => $newStatus->value,
                'payment_status' => $newPaymentStatus->value,
                'refund_amount' => $refundAmount,
                'expires_at' => null,
            ]);

            BookingLog::query()->create([
                'booking_id' => $locked->id,
                'action' => $newStatus === BookingStatus::Refunded ? 'refunded' : 'cancelled',
                'note' => $note,
                'by_user' => $actor?->id,
            ]);

            return $locked->fresh();
        });

        $this->notifications->sendBookingCancelled($updated);

        return $updated;
    }

    public function modifyDates(
        Booking $booking,
        CarbonInterface $newPickupAt,
        CarbonInterface $newReturnAt,
        ?User $actor = null,
        ?CarbonInterface $now = null
    ): Booking {
        $updated = DB::transaction(function () use ($booking, $newPickupAt, $newReturnAt, $actor, $now) {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->modified_count >= 1) {
                throw new RuntimeException('Booking date can only be modified once.');
            }

            if (! in_array($locked->status, [BookingStatus::PendingPayment, BookingStatus::Booked], true)) {
                throw new RuntimeException('Only active bookings can be modified.');
            }

            if ($newReturnAt->lessThanOrEqualTo($newPickupAt)) {
                throw new RuntimeException('Return date/time must be after pickup date/time.');
            }

            $nowBahrain = ($now ?? now())->copy()->timezone('Asia/Bahrain');
            $newPickupBahrain = $newPickupAt->copy()->timezone('Asia/Bahrain');
            $origPickupBahrain = $locked->pickup_at->copy()->timezone('Asia/Bahrain');

            if ($newPickupBahrain->lessThanOrEqualTo($nowBahrain)) {
                throw new RuntimeException('New pickup date/time must be in the future.');
            }

            // Must be within the same week (within 7 days of original pickup)
            if ($origPickupBahrain->diffInDays($newPickupBahrain, false) > 7) {
                throw new RuntimeException('Date modification must be within 7 days of the original pickup date.');
            }

            /** @var Car $car */
            $car = Car::query()->whereKey($locked->car_id)->lockForUpdate()->firstOrFail();

            if (! $this->availability->isCarAvailable($car, $newPickupAt, $newReturnAt, $locked->id)) {
                throw new RuntimeException('Vehicle is not available for the requested new dates.');
            }

            $oldWindow = $locked->pickup_at->format('d M Y H:i').' → '.$locked->return_at->format('d M Y H:i');
            $newWindow = $newPickupAt->format('d M Y H:i').' → '.$newReturnAt->format('d M Y H:i');

            $locked->update([
                'pickup_at' => $newPickupAt,
                'return_at' => $newReturnAt,
                'modified_count' => $locked->modified_count + 1,
            ]);

            BookingLog::query()->create([
                'booking_id' => $locked->id,
                'action' => 'modified',
                'note' => "Dates changed from [{$oldWindow}] to [{$newWindow}].",
                'by_user' => $actor?->id,
            ]);

            return $locked->fresh();
        });

        $this->notifications->sendBookingModified($updated);

        return $updated;
    }

    public function markNoShow(Booking $booking, ?User $actor = null): Booking
    {
        $booking->update(['status' => BookingStatus::NoShow->value, 'expires_at' => null]);

        BookingLog::query()->create([
            'booking_id' => $booking->id,
            'action' => 'no_show',
            'note' => 'Booking marked as No Show by staff.',
            'by_user' => $actor?->id,
        ]);

        return $booking->fresh();
    }

    public function markCompleted(Booking $booking, ?User $actor = null): Booking
    {
        $booking->update(['status' => BookingStatus::Completed->value, 'expires_at' => null]);

        BookingLog::query()->create([
            'booking_id' => $booking->id,
            'action' => 'completed',
            'note' => 'Booking marked as Completed.',
            'by_user' => $actor?->id,
        ]);

        return $booking->fresh();
    }
}

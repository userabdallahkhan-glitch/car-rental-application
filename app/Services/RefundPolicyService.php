<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Setting;
use Carbon\CarbonInterface;

class RefundPolicyService
{
    /**
     * Evaluate cancellation refund and modification eligibility in Asia/Bahrain timezone.
     *
     * @return array{
     *     rule: string,
     *     refund_percentage: float,
     *     refund_amount: int,
     *     can_cancel: bool,
     *     can_modify: bool,
     *     reason: string
     * }
     */
    public function evaluate(Booking $booking, ?CarbonInterface $now = null): array
    {
        $nowBahrain = ($now ?? now())->copy()->timezone('Asia/Bahrain');
        $pickupBahrain = $booking->pickup_at->copy()->timezone('Asia/Bahrain');

        $minutesBefore = $nowBahrain->diffInMinutes($pickupBahrain, false);
        $hoursBefore = $minutesBefore / 60;

        $canCancel = in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::Booked], true)
            && $minutesBefore > 0;

        $paidAmount = $booking->payment_status === PaymentStatus::Paid ? $booking->total : 0;

        if ($hoursBefore > 48) {
            $adminFeePercent = (float) Setting::getValue('refund_admin_fee_percent', 5);
            $refundPercent = max(0.0, 100.0 - $adminFeePercent);
            $refundAmount = (int) round($paidAmount * ($refundPercent / 100));

            return [
                'rule' => 'over_48h',
                'refund_percentage' => $refundPercent,
                'refund_amount' => $refundAmount,
                'can_cancel' => $canCancel,
                'can_modify' => $booking->modified_count < 1 && $canCancel,
                'reason' => "More than 48h before pickup: {$refundPercent}% refund ({$adminFeePercent}% admin fee).",
            ];
        }

        if ($hoursBefore >= 24) {
            $refundAmount = (int) round($paidAmount * 0.50);

            return [
                'rule' => 'between_24h_48h',
                'refund_percentage' => 50.0,
                'refund_amount' => $refundAmount,
                'can_cancel' => $canCancel,
                'can_modify' => $booking->modified_count < 1 && $canCancel,
                'reason' => 'Between 24h and 48h before pickup: 50% refund.',
            ];
        }

        return [
            'rule' => 'under_24h',
            'refund_percentage' => 0.0,
            'refund_amount' => 0,
            'can_cancel' => $canCancel,
            'can_modify' => $booking->modified_count < 1 && $minutesBefore > 0
                && in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::Booked], true),
            'reason' => 'Less than 24h before pickup: no refund; 1-time date modification allowed within the same week.',
        ];
    }
}

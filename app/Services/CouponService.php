<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\Car;
use App\Models\Coupon;
use Illuminate\Support\Str;
use RuntimeException;

class CouponService
{
    /**
     * @return array{coupon: Coupon, discount: int}
     */
    public function validateAndCalculate(
        string $code,
        int $subtotalFils,
        ServiceType $serviceType,
        Car $car,
        ?int $userId = null,
        ?string $guestEmail = null
    ): array {
        $normalized = Str::upper(trim($code));
        $coupon = Coupon::query()->with('targets')->where('code', $normalized)->first();

        if (! $coupon || ! $coupon->is_active) {
            throw new RuntimeException('Invalid or inactive coupon code.');
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            throw new RuntimeException('This coupon has expired.');
        }

        if ($subtotalFils < $coupon->min_spend) {
            throw new RuntimeException('Booking subtotal does not meet the minimum spend for this coupon.');
        }

        if ($coupon->total_limit !== null && $coupon->usages()->count() >= $coupon->total_limit) {
            throw new RuntimeException('This coupon has reached its maximum total usage.');
        }

        if ($coupon->per_user_limit !== null && ($userId || $guestEmail)) {
            $usedByCustomer = $coupon->usages()
                ->where(function ($q) use ($userId, $guestEmail) {
                    if ($userId) {
                        $q->where('user_id', $userId);
                    } elseif ($guestEmail) {
                        $q->where('guest_email', $guestEmail);
                    }
                })
                ->count();

            if ($usedByCustomer >= $coupon->per_user_limit) {
                throw new RuntimeException('You have reached the usage limit for this coupon.');
            }
        }

        if ($coupon->applies_to !== 'all') {
            $targets = $coupon->targets;
            $matches = match ($coupon->applies_to) {
                'service' => $targets->where('target_type', 'service_type')->pluck('target_value')->contains($serviceType->value),
                'car' => $targets->where('target_type', 'car')->pluck('target_value')->contains((string) $car->id),
                'customer' => $userId && $targets->where('target_type', 'user')->pluck('target_value')->contains((string) $userId),
                default => false,
            };

            if (! $matches) {
                throw new RuntimeException('This coupon is not applicable to the selected vehicle or service.');
            }
        }

        if ($coupon->discount_type === 'percent') {
            $discount = (int) round($subtotalFils * ($coupon->value / 100));
            if ($coupon->max_discount !== null) {
                $discount = min($discount, $coupon->max_discount);
            }
        } else {
            $discount = min($coupon->value, $subtotalFils);
        }

        return [
            'coupon' => $coupon,
            'discount' => max(0, $discount),
        ];
    }
}

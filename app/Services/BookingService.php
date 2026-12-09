<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Car;
use App\Models\CouponUsage;
use App\Models\InsurancePlan;
use App\Models\Location;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PricingService $pricing,
        private readonly CouponService $coupons,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            /** @var Car $car */
            $car = Car::query()->whereKey($data['car_id'])->lockForUpdate()->firstOrFail();

            $serviceType = $data['service_type'] instanceof ServiceType
                ? $data['service_type']
                : ServiceType::from($data['service_type']);

            $pickupAt = Carbon::parse($data['pickup_at'], 'Asia/Bahrain');
            $returnAt = Carbon::parse($data['return_at'], 'Asia/Bahrain');

            if (! $this->availability->isCarAvailable($car, $pickupAt, $returnAt)) {
                throw new RuntimeException('Selected vehicle is not available for the requested dates.');
            }

            $pickupLocation = Location::query()->findOrFail($data['pickup_location_id']);
            $dropLocation = Location::query()->findOrFail($data['drop_location_id']);
            $insurance = ! empty($data['insurance_id']) ? InsurancePlan::query()->find($data['insurance_id']) : null;
            $addons = ! empty($data['addon_ids'])
                ? Addon::query()->whereIn('id', $data['addon_ids'])->where('is_active', true)->get()
                : collect();

            $preDiscount = $this->pricing->calculate(
                car: $car,
                serviceType: $serviceType,
                pickupAt: $pickupAt,
                returnAt: $returnAt,
                pickupLocation: $pickupLocation,
                dropLocation: $dropLocation,
                insurance: $insurance,
                addons: $addons,
            );

            $couponId = null;
            $discountFils = (int) ($data['discount'] ?? 0);

            if (! empty($data['coupon_code'])) {
                $applied = $this->coupons->validateAndCalculate(
                    code: (string) $data['coupon_code'],
                    subtotalFils: $preDiscount['subtotal'],
                    serviceType: $serviceType,
                    car: $car,
                    userId: $data['user_id'] ?? null,
                    guestEmail: $data['guest_email'] ?? null,
                );
                $couponId = $applied['coupon']->id;
                $discountFils = $applied['discount'];
            }

            $breakdown = $this->pricing->calculate(
                car: $car,
                serviceType: $serviceType,
                pickupAt: $pickupAt,
                returnAt: $returnAt,
                pickupLocation: $pickupLocation,
                dropLocation: $dropLocation,
                insurance: $insurance,
                addons: $addons,
                discountFils: $discountFils,
            );

            $holdMinutes = (int) Setting::getValue('pending_hold_minutes', 15);

            $booking = Booking::query()->create([
                'reference' => Booking::generateReference(),
                'user_id' => $data['user_id'] ?? null,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $data['guest_phone'],
                'service_type' => $serviceType->value,
                'car_id' => $car->id,
                'pickup_at' => $pickupAt,
                'return_at' => $returnAt,
                'pickup_location_id' => $pickupLocation->id,
                'drop_location_id' => $dropLocation->id,
                'chauffeur_address' => $data['chauffeur_address'] ?? null,
                'insurance_id' => $insurance?->id,
                'base_amount' => $breakdown['base_amount'],
                'insurance_amount' => $breakdown['insurance_amount'],
                'addons_amount' => $breakdown['addons_amount'],
                'delivery_fee' => $breakdown['delivery_fee'],
                'subtotal' => $breakdown['subtotal'],
                'discount' => $breakdown['discount'],
                'vat_amount' => $breakdown['vat_amount'],
                'total' => $breakdown['total'],
                'coupon_id' => $couponId,
                'status' => BookingStatus::PendingPayment->value,
                'payment_status' => PaymentStatus::Unpaid->value,
                'expires_at' => now()->addMinutes($holdMinutes),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($couponId) {
                CouponUsage::query()->create([
                    'coupon_id' => $couponId,
                    'user_id' => $data['user_id'] ?? null,
                    'guest_email' => $data['guest_email'],
                    'booking_id' => $booking->id,
                ]);
            }

            foreach ($breakdown['addon_items'] as $item) {
                $booking->addons()->create($item);
            }

            BookingLog::query()->create([
                'booking_id' => $booking->id,
                'action' => 'created',
                'note' => 'Booking created with pending payment hold.',
                'by_user' => $data['user_id'] ?? null,
            ]);

            return $booking;
        });
    }
}

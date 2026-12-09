<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\ServiceType;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Car;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AvailabilityService
{
    public function isCarAvailable(
        Car $car,
        CarbonInterface $pickupAt,
        CarbonInterface $returnAt,
        ?int $ignoreBookingId = null
    ): bool {
        if ($returnAt->lessThanOrEqualTo($pickupAt)) {
            return false;
        }

        if ($car->status !== CarStatus::Available) {
            return false;
        }

        $hasBlock = $car->availabilityBlocks()
            ->where('starts_at', '<', $returnAt)
            ->where('ends_at', '>', $pickupAt)
            ->exists();

        if ($hasBlock) {
            return false;
        }

        $hasOverlap = $car->bookings()
            ->blockingAvailability()
            ->when($ignoreBookingId, fn (Builder $q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('pickup_at', '<', $returnAt)
            ->where('return_at', '>', $pickupAt)
            ->exists();

        return ! $hasOverlap;
    }

    public function availableCarsQuery(
        CarbonInterface $pickupAt,
        CarbonInterface $returnAt,
        ServiceType $serviceType,
        ?int $carTypeId = null
    ): Builder {
        return Car::query()
            ->available()
            ->with(['carType', 'brand', 'prices', 'images'])
            ->whereHas('prices', fn (Builder $q) => $q->where('service_type', $serviceType->value))
            ->when($carTypeId, fn (Builder $q) => $q->where('car_type_id', $carTypeId))
            ->whereDoesntHave('availabilityBlocks', function (Builder $q) use ($pickupAt, $returnAt) {
                $q->where('starts_at', '<', $returnAt)
                    ->where('ends_at', '>', $pickupAt);
            })
            ->whereDoesntHave('bookings', function (Builder $q) use ($pickupAt, $returnAt) {
                $q->blockingAvailability()
                    ->where('pickup_at', '<', $returnAt)
                    ->where('return_at', '>', $pickupAt);
            });
    }

    public function expirePendingBookings(): int
    {
        return DB::transaction(function () {
            $expired = Booking::query()
                ->where('status', BookingStatus::PendingPayment->value)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($expired as $booking) {
                $booking->update(['status' => BookingStatus::Cancelled->value]);

                BookingLog::query()->create([
                    'booking_id' => $booking->id,
                    'action' => 'expired',
                    'note' => 'Pending payment hold expired automatically.',
                ]);
            }

            return $expired->count();
        });
    }
}

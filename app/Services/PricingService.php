<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\Addon;
use App\Models\Car;
use App\Models\InsurancePlan;
use App\Models\Location;
use App\Models\Setting;
use App\Support\Money;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PricingService
{
    /**
     * @param  iterable<Addon>  $addons
     * @return array<string, mixed>
     */
    public function calculate(
        Car $car,
        ServiceType $serviceType,
        CarbonInterface $pickupAt,
        CarbonInterface $returnAt,
        ?Location $pickupLocation = null,
        ?Location $dropLocation = null,
        ?InsurancePlan $insurance = null,
        iterable $addons = [],
        int $discountFils = 0
    ): array {
        if ($returnAt->lessThanOrEqualTo($pickupAt)) {
            throw new InvalidArgumentException('Return date/time must be after pickup date/time.');
        }

        $car->loadMissing('prices');
        $price = $car->priceFor($serviceType);

        if (! $price) {
            throw new InvalidArgumentException("No {$serviceType->value} pricing configured for this vehicle.");
        }

        $totalMinutes = (int) $pickupAt->diffInMinutes($returnAt);

        if ($totalMinutes < 24 * 60) {
            $hours = max(1, (int) ceil($totalMinutes / 60));
            $billableDays = 1;
            $baseAmount = $hours * $price->hourly;
        } else {
            $billableDays = max(1, (int) ceil($totalMinutes / (24 * 60)));
            $weeks = intdiv($billableDays, 7);
            $remDays = $billableDays % 7;
            $baseAmount = ($weeks * $price->weekly) + ($remDays * $price->daily);
        }

        $insuranceAmount = $insurance ? ($insurance->price_per_day * $billableDays) : 0;

        $addonsAmount = 0;
        $addonItems = [];
        foreach ($addons as $addon) {
            $lineTotal = $addon->price_per_day * $billableDays;
            $addonsAmount += $lineTotal;
            $addonItems[] = [
                'addon_id' => $addon->id,
                'price_per_day' => $addon->price_per_day,
                'total' => $lineTotal,
            ];
        }

        $deliveryFee = ($pickupLocation?->fee ?? 0)
            + ($dropLocation && $dropLocation->id !== $pickupLocation?->id ? $dropLocation->fee : 0);

        $subtotal = $baseAmount + $insuranceAmount + $addonsAmount + $deliveryFee;
        $discount = max(0, min($discountFils, $subtotal));
        $taxable = $subtotal - $discount;

        $vatRate = (float) Setting::getValue('vat_rate_percent', 10);
        $vatAmount = Money::vatAmount($taxable, $vatRate);
        $total = $taxable + $vatAmount;

        return [
            'billable_days' => $billableDays,
            'base_amount' => $baseAmount,
            'insurance_amount' => $insuranceAmount,
            'addons_amount' => $addonsAmount,
            'addon_items' => $addonItems,
            'delivery_fee' => $deliveryFee,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total' => $total,
            'deposit' => $price->deposit,
        ];
    }
}

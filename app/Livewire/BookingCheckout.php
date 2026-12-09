<?php

namespace App\Livewire;

use App\Enums\ServiceType;
use App\Models\Addon;
use App\Models\Car;
use App\Models\InsurancePlan;
use App\Models\Location;
use App\Services\BookingService;
use App\Services\CouponService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

class BookingCheckout extends Component
{
    public Car $car;

    #[Url]
    public string $serviceType = ServiceType::SelfDrive->value;

    #[Url]
    public string $pickupAt = '';

    #[Url]
    public string $returnAt = '';

    #[Url]
    public ?int $pickupLocationId = null;

    #[Url]
    public ?int $dropLocationId = null;

    public ?int $insuranceId = null;

    /** @var array<int, int|string> */
    public array $addonIds = [];

    public string $chauffeurAddress = '';

    public string $guestName = '';

    public string $guestEmail = '';

    public string $guestPhone = '';

    public string $notes = '';

    public string $couponCode = '';

    public ?string $couponError = null;

    public ?string $errorMessage = null;

    public function mount(Car $car): void
    {
        $this->car = $car->load(['carType', 'brand', 'prices', 'images']);

        if ($this->pickupAt === '') {
            $this->pickupAt = now('Asia/Bahrain')->addDay()->setTime(10, 0)->format('Y-m-d\TH:i');
        }
        if ($this->returnAt === '') {
            $this->returnAt = now('Asia/Bahrain')->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i');
        }

        $defaultLocation = Location::query()->where('is_active', true)->first();
        $this->pickupLocationId ??= $defaultLocation?->id;
        $this->dropLocationId ??= $this->pickupLocationId ?? $defaultLocation?->id;

        if ($user = auth()->user()) {
            $this->guestName = $user->name;
            $this->guestEmail = $user->email;
            $this->guestPhone = $user->phone ?? '';
        }
    }

    public function submit(BookingService $bookingService): void
    {
        $this->errorMessage = null;

        $this->validate([
            'serviceType' => ['required', 'in:self_drive,chauffeur'],
            'pickupAt' => ['required', 'date'],
            'returnAt' => ['required', 'date', 'after:pickupAt'],
            'pickupLocationId' => ['required', 'exists:locations,id'],
            'dropLocationId' => ['required', 'exists:locations,id'],
            'insuranceId' => ['nullable', 'exists:insurance_plans,id'],
            'guestName' => ['required', 'string', 'max:255'],
            'guestEmail' => ['required', 'email', 'max:255'],
            'guestPhone' => ['required', 'string', 'max:30'],
            'chauffeurAddress' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $booking = $bookingService->create([
                'user_id' => auth()->id(),
                'guest_name' => $this->guestName,
                'guest_email' => $this->guestEmail,
                'guest_phone' => $this->guestPhone,
                'service_type' => $this->serviceType,
                'car_id' => $this->car->id,
                'pickup_at' => $this->pickupAt,
                'return_at' => $this->returnAt,
                'pickup_location_id' => $this->pickupLocationId,
                'drop_location_id' => $this->dropLocationId,
                'chauffeur_address' => $this->serviceType === ServiceType::Chauffeur->value ? $this->chauffeurAddress : null,
                'insurance_id' => $this->insuranceId,
                'addon_ids' => array_map('intval', $this->addonIds),
                'coupon_code' => trim($this->couponCode) ?: null,
                'notes' => $this->notes ?: null,
            ]);

            $this->redirectRoute('bookings.show', ['booking' => $booking->reference]);
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(PricingService $pricing, CouponService $coupons): View
    {
        $locations = Location::query()->where('is_active', true)->get();
        $insurances = InsurancePlan::query()->where('is_active', true)->get();
        $addons = Addon::query()->where('is_active', true)->get();

        $this->couponError = null;
        $breakdown = null;
        try {
            $pickup = Carbon::parse($this->pickupAt, 'Asia/Bahrain');
            $return = Carbon::parse($this->returnAt, 'Asia/Bahrain');
            if ($return->greaterThan($pickup)) {
                $preDiscount = $pricing->calculate(
                    car: $this->car,
                    serviceType: ServiceType::from($this->serviceType),
                    pickupAt: $pickup,
                    returnAt: $return,
                    pickupLocation: $locations->firstWhere('id', $this->pickupLocationId),
                    dropLocation: $locations->firstWhere('id', $this->dropLocationId),
                    insurance: $insurances->firstWhere('id', $this->insuranceId),
                    addons: $addons->whereIn('id', array_map('intval', $this->addonIds)),
                );

                $discountFils = 0;
                if (trim($this->couponCode) !== '') {
                    try {
                        $applied = $coupons->validateAndCalculate(
                            code: $this->couponCode,
                            subtotalFils: $preDiscount['subtotal'],
                            serviceType: ServiceType::from($this->serviceType),
                            car: $this->car,
                            userId: auth()->id(),
                            guestEmail: $this->guestEmail ?: null,
                        );
                        $discountFils = $applied['discount'];
                    } catch (RuntimeException $e) {
                        $this->couponError = $e->getMessage();
                    }
                }

                $breakdown = $discountFils > 0
                    ? $pricing->calculate(
                        car: $this->car,
                        serviceType: ServiceType::from($this->serviceType),
                        pickupAt: $pickup,
                        returnAt: $return,
                        pickupLocation: $locations->firstWhere('id', $this->pickupLocationId),
                        dropLocation: $locations->firstWhere('id', $this->dropLocationId),
                        insurance: $insurances->firstWhere('id', $this->insuranceId),
                        addons: $addons->whereIn('id', array_map('intval', $this->addonIds)),
                        discountFils: $discountFils,
                    )
                    : $preDiscount;
            }
        } catch (\Throwable) {
            $breakdown = null;
        }

        return view('livewire.booking-checkout', [
            'locations' => $locations,
            'insurances' => $insurances,
            'addons' => $addons,
            'breakdown' => $breakdown,
        ])->layout('layouts.app');
    }
}

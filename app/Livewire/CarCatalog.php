<?php

namespace App\Livewire;

use App\Enums\CarStatus;
use App\Enums\ServiceType;
use App\Models\Brand;
use App\Models\Car;
use App\Models\CarType;
use App\Services\AvailabilityService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class CarCatalog extends Component
{
    #[Url]
    public ?int $carTypeId = null;

    #[Url]
    public ?int $brandId = null;

    #[Url]
    public string $serviceType = ServiceType::SelfDrive->value;

    #[Url]
    public ?string $maxDailyBhd = null;

    #[Url]
    public string $sort = 'featured';

    #[Url]
    public ?string $pickupAt = null;

    #[Url]
    public ?string $returnAt = null;

    #[Url]
    public ?int $pickupLocationId = null;

    #[Url]
    public ?int $dropLocationId = null;

    public function resetFilters(): void
    {
        $this->reset(['carTypeId', 'brandId', 'maxDailyBhd', 'sort', 'pickupAt', 'returnAt', 'pickupLocationId', 'dropLocationId']);
        $this->serviceType = ServiceType::SelfDrive->value;
    }

    public function render(AvailabilityService $availability): View
    {
        $service = ServiceType::tryFrom($this->serviceType) ?? ServiceType::SelfDrive;

        if ($this->pickupAt && $this->returnAt) {
            $pickup = Carbon::parse($this->pickupAt, 'Asia/Bahrain');
            $return = Carbon::parse($this->returnAt, 'Asia/Bahrain');
            $query = $return->greaterThan($pickup)
                ? $availability->availableCarsQuery($pickup, $return, $service, $this->carTypeId)
                : Car::query()->whereRaw('1 = 0');
        } else {
            $query = Car::query()
                ->with(['carType', 'brand', 'prices', 'images'])
                ->where('status', '!=', CarStatus::Inactive->value);

            if ($this->carTypeId) {
                $query->where('car_type_id', $this->carTypeId);
            }
        }

        if ($this->brandId) {
            $query->where('brand_id', $this->brandId);
        }

        if ($this->maxDailyBhd !== null && $this->maxDailyBhd !== '' && is_numeric($this->maxDailyBhd)) {
            $maxFils = Money::toFils($this->maxDailyBhd);
            $query->whereHas('prices', function ($q) use ($service, $maxFils) {
                $q->where('service_type', $service->value)
                    ->where('daily', '<=', $maxFils);
            });
        }

        $cars = $query->get();

        $cars = match ($this->sort) {
            'price_asc' => $cars->sortBy(fn (Car $car) => $car->priceFor($service)?->daily ?? PHP_INT_MAX)->values(),
            'price_desc' => $cars->sortByDesc(fn (Car $car) => $car->priceFor($service)?->daily ?? 0)->values(),
            'newest' => $cars->sortByDesc('model_year')->values(),
            default => $cars->sortByDesc('is_featured')->values(),
        };

        return view('livewire.car-catalog', [
            'cars' => $cars,
            'carTypes' => CarType::query()->where('is_active', true)->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'activeService' => $service,
        ]);
    }
}

<?php

namespace App\Livewire;

use App\Enums\ServiceType;
use App\Models\CarType;
use App\Models\Location;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class BookingEngine extends Component
{
    public string $serviceType = ServiceType::SelfDrive->value;

    public string $pickupAt = '';

    public string $returnAt = '';

    public ?int $pickupLocationId = null;

    public ?int $dropLocationId = null;

    public ?int $carTypeId = null;

    public function mount(): void
    {
        $this->pickupAt = now('Asia/Bahrain')->addDay()->setTime(10, 0)->format('Y-m-d\TH:i');
        $this->returnAt = now('Asia/Bahrain')->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i');

        $firstLocation = Location::query()->where('is_active', true)->first();
        $this->pickupLocationId = $firstLocation?->id;
        $this->dropLocationId = $firstLocation?->id;
    }

    public function search(): void
    {
        $this->validate([
            'serviceType' => ['required', 'in:self_drive,chauffeur'],
            'pickupAt' => ['required', 'date'],
            'returnAt' => ['required', 'date', 'after:pickupAt'],
            'pickupLocationId' => ['nullable', 'exists:locations,id'],
            'dropLocationId' => ['nullable', 'exists:locations,id'],
            'carTypeId' => ['nullable', 'exists:car_types,id'],
        ]);

        $this->redirectRoute('cars.index', array_filter([
            'serviceType' => $this->serviceType,
            'pickupAt' => $this->pickupAt,
            'returnAt' => $this->returnAt,
            'pickupLocationId' => $this->pickupLocationId,
            'dropLocationId' => $this->dropLocationId,
            'carTypeId' => $this->carTypeId,
        ]));
    }

    public function render(): View
    {
        return view('livewire.booking-engine', [
            'locations' => Location::query()->where('is_active', true)->get(),
            'carTypes' => CarType::query()->where('is_active', true)->get(),
        ]);
    }
}

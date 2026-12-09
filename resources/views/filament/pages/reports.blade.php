<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-wrap gap-2">
            <x-filament::button size="sm" color="gray" wire:click="applyPreset('day')">Today</x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="applyPreset('week')">Last 7 Days</x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="applyPreset('month')">Last 30 Days</x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="applyPreset('year')">Last Year</x-filament::button>
        </div>

        {{ $this->form }}

        <div class="flex flex-wrap gap-3">
            <x-filament::button wire:click="download('best_cars')">Export Best Renting Cars (.xlsx)</x-filament::button>
            <x-filament::button wire:click="download('best_types')">Export Best Renting Types (.xlsx)</x-filament::button>
            <x-filament::button wire:click="download('latest_orders')">Export Latest Orders (.xlsx)</x-filament::button>
        </div>
    </div>
</x-filament-panels::page>

<form wire:submit="search" class="bg-white rounded-xl shadow-lg border border-slate-200 p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-lg font-bold text-slate-900">{{ __('messages.booking_engine.title') }}</h2>
        <div class="inline-flex rounded-lg bg-slate-100 p-1 text-xs font-semibold">
            <button type="button" wire:click="$set('serviceType', 'self_drive')"
                    class="px-3 py-1.5 rounded-md transition {{ $serviceType === 'self_drive' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-600' }}">
                {{ __('messages.booking_engine.self_drive') }}
            </button>
            <button type="button" wire:click="$set('serviceType', 'chauffeur')"
                    class="px-3 py-1.5 rounded-md transition {{ $serviceType === 'chauffeur' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-600' }}">
                {{ __('messages.booking_engine.chauffeur') }}
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Pickup Date & Time</label>
            <input type="datetime-local" wire:model="pickupAt" class="w-full rounded-lg border-slate-300 text-sm">
            @error('pickupAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Return Date & Time</label>
            <input type="datetime-local" wire:model="returnAt" class="w-full rounded-lg border-slate-300 text-sm">
            @error('returnAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Pickup Location</label>
            <select wire:model="pickupLocationId" class="w-full rounded-lg border-slate-300 text-sm">
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->getTranslation('name', app()->getLocale()) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Car Type</label>
            <select wire:model="carTypeId" class="w-full rounded-lg border-slate-300 text-sm">
                <option value="">All Categories</option>
                @foreach ($carTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->getTranslation('name', app()->getLocale()) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <button type="submit"
                    class="w-full px-5 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm transition">
                Search Available Cars
            </button>
        </div>
    </div>
</form>

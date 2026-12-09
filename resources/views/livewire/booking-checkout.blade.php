<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <span class="text-xs font-semibold uppercase tracking-wider text-amber-600">Checkout</span>
        <h1 class="text-3xl font-bold text-slate-900 mt-1">
            {{ $car->getTranslation('name', app()->getLocale()) }}
        </h1>
        <p class="text-sm text-slate-500">{{ $car->brand->name }} · {{ $car->model_year }} · {{ $car->seats }} Seats</p>
    </div>

    @if ($errorMessage)
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            {{-- Rental Options --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-lg font-semibold text-slate-900">1. Rental Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Service Type</label>
                        <select wire:model.live="serviceType" class="w-full rounded-lg border-slate-300 text-sm">
                            <option value="self_drive">{{ __('messages.booking_engine.self_drive') }}</option>
                            <option value="chauffeur">{{ __('messages.booking_engine.chauffeur') }}</option>
                        </select>
                    </div>
                    <div></div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Pickup Date & Time</label>
                        <input type="datetime-local" wire:model.live="pickupAt" class="w-full rounded-lg border-slate-300 text-sm">
                        @error('pickupAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Return Date & Time</label>
                        <input type="datetime-local" wire:model.live="returnAt" class="w-full rounded-lg border-slate-300 text-sm">
                        @error('returnAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Pickup Location</label>
                        <select wire:model.live="pickupLocationId" class="w-full rounded-lg border-slate-300 text-sm">
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}">
                                    {{ $loc->getTranslation('name', app()->getLocale()) }}
                                    @if ($loc->fee > 0) (+{{ \App\Support\Money::format($loc->fee) }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Drop-off Location</label>
                        <select wire:model.live="dropLocationId" class="w-full rounded-lg border-slate-300 text-sm">
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}">
                                    {{ $loc->getTranslation('name', app()->getLocale()) }}
                                    @if ($loc->fee > 0) (+{{ \App\Support\Money::format($loc->fee) }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($serviceType === 'chauffeur')
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Chauffeur Pickup Address / Hotel (Optional)</label>
                        <input type="text" wire:model="chauffeurAddress" placeholder="Hotel, flight number, or Bahrain address"
                               class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                @endif
            </div>

            {{-- Insurance & Addons --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-lg font-semibold text-slate-900">2. Insurance & Add-ons</h2>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Insurance Plan</label>
                    <select wire:model.live="insuranceId" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Standard Coverage (Included)</option>
                        @foreach ($insurances as $plan)
                            <option value="{{ $plan->id }}">
                                {{ $plan->getTranslation('name', app()->getLocale()) }} (+{{ \App\Support\Money::format($plan->price_per_day) }}/day)
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($addons->isNotEmpty())
                    <div class="space-y-2">
                        <span class="block text-xs font-semibold text-slate-600">Optional Extras</span>
                        @foreach ($addons as $addon)
                            <label class="flex items-center justify-between p-3 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-50">
                                <span class="flex items-center gap-2 text-sm text-slate-800">
                                    <input type="checkbox" value="{{ $addon->id }}" wire:model.live="addonIds" class="rounded border-slate-300 text-amber-500">
                                    {{ $addon->getTranslation('name', app()->getLocale()) }}
                                </span>
                                <span class="text-xs font-semibold text-slate-600">{{ \App\Support\Money::format($addon->price_per_day) }} / day</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Customer / Guest Details --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-lg font-semibold text-slate-900">3. Driver / Contact Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                        <input type="text" wire:model="guestName" class="w-full rounded-lg border-slate-300 text-sm">
                        @error('guestName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                        <input type="email" wire:model="guestEmail" class="w-full rounded-lg border-slate-300 text-sm">
                        @error('guestEmail') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Phone (Bahrain / WhatsApp)</label>
                        <input type="text" wire:model="guestPhone" dir="ltr" placeholder="+973 3300 0000" class="w-full rounded-lg border-slate-300 text-sm">
                        @error('guestPhone') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Price Summary --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit space-y-4 sticky top-6">
            <h2 class="text-lg font-semibold text-slate-900">Price Summary</h2>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Promo / Coupon Code</label>
                <input type="text" wire:model.live.debounce.400ms="couponCode" placeholder="e.g. PRIMA10"
                       class="w-full rounded-lg border-slate-300 text-sm uppercase">
                @if ($couponError)
                    <span class="text-xs text-red-600">{{ $couponError }}</span>
                @endif
            </div>

            @if ($breakdown)
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Base Rental ({{ $breakdown['billable_days'] }} day{{ $breakdown['billable_days'] > 1 ? 's' : '' }})</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($breakdown['base_amount']) }}</dd>
                    </div>
                    @if ($breakdown['insurance_amount'] > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Insurance</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format($breakdown['insurance_amount']) }}</dd>
                        </div>
                    @endif
                    @if ($breakdown['addons_amount'] > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Add-ons</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format($breakdown['addons_amount']) }}</dd>
                        </div>
                    @endif
                    @if ($breakdown['delivery_fee'] > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Location Fee</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format($breakdown['delivery_fee']) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-slate-100">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($breakdown['subtotal']) }}</dd>
                    </div>
                    @if ($breakdown['discount'] > 0)
                        <div class="flex justify-between text-emerald-700 font-medium">
                            <dt>Coupon Discount</dt>
                            <dd>-{{ \App\Support\Money::format($breakdown['discount']) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Bahrain VAT ({{ $breakdown['vat_rate'] }}%)</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($breakdown['vat_amount']) }}</dd>
                    </div>
                    <div class="flex justify-between pt-3 border-t border-slate-200 text-base font-bold text-slate-900">
                        <dt>Total</dt>
                        <dd>{{ \App\Support\Money::format($breakdown['total']) }}</dd>
                    </div>
                </dl>

                @if ($breakdown['deposit'] > 0)
                    <p class="text-xs text-slate-500 bg-slate-50 p-3 rounded-lg">
                        Refundable security deposit of <strong>{{ \App\Support\Money::format($breakdown['deposit']) }}</strong> is collected/held at pickup.
                    </p>
                @endif

                <button type="submit"
                        class="w-full py-3 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm transition">
                    Confirm & Continue to Payment
                </button>
            @else
                <p class="text-sm text-red-600">Select a valid return date/time after pickup.</p>
            @endif
        </div>
    </form>
</section>

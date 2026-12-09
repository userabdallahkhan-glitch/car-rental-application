<div class="space-y-8">
    {{-- Filters Bar --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Service Type</label>
            <select wire:model.live="serviceType" class="w-full rounded-lg border-slate-300 text-sm">
                <option value="self_drive">{{ __('messages.booking_engine.self_drive') }}</option>
                <option value="chauffeur">{{ __('messages.booking_engine.chauffeur') }}</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Category</label>
            <select wire:model.live="carTypeId" class="w-full rounded-lg border-slate-300 text-sm">
                <option value="">All Categories</option>
                @foreach ($carTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->getTranslation('name', app()->getLocale()) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Brand</label>
            <select wire:model.live="brandId" class="w-full rounded-lg border-slate-300 text-sm">
                <option value="">All Brands</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Max Daily (BHD)</label>
            <input type="number" step="1" min="0" wire:model.live.debounce.300ms="maxDailyBhd"
                   placeholder="e.g. 50" class="w-full rounded-lg border-slate-300 text-sm">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sort By</label>
            <select wire:model.live="sort" class="w-full rounded-lg border-slate-300 text-sm">
                <option value="featured">Featured / Best Selling</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
                <option value="newest">Newest Year</option>
            </select>
        </div>

        <div>
            <button type="button" wire:click="resetFilters"
                    class="w-full px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium transition">
                Reset
            </button>
        </div>
    </div>

    {{-- Fleet Grid --}}
    @if ($cars->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-500">
            No vehicles match your selected filters.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($cars as $car)
                @php $price = $car->priceFor($activeService); @endphp
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col">
                    <div class="h-48 bg-slate-100 flex items-center justify-center text-slate-400 text-sm">
                        @if ($car->images->isNotEmpty())
                            <img src="{{ asset('storage/' . $car->images->first()->path) }}"
                                 alt="{{ $car->getTranslation('name', app()->getLocale()) }}"
                                 class="w-full h-full object-cover">
                        @else
                            <span>{{ $car->brand->name }} · {{ $car->model_year }}</span>
                        @endif
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                                <span>{{ $car->carType->getTranslation('name', app()->getLocale()) }}</span>
                                <span>{{ $car->model_year }} · {{ $car->transmission }}</span>
                            </div>
                            <h3 class="mt-1 text-lg font-bold text-slate-900">
                                <a href="{{ route('cars.show', $car->slug) }}" class="hover:text-amber-600 transition">
                                    {{ $car->getTranslation('name', app()->getLocale()) }}
                                </a>
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $car->seats }} Seats · {{ $car->fuel }}</p>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                @if ($price)
                                    <span class="text-lg font-bold text-slate-900">{{ \App\Support\Money::format($price->daily) }}</span>
                                    <span class="text-xs text-slate-500">/ day</span>
                                @else
                                    <span class="text-sm text-slate-400">On Enquiry</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('cars.show', $car->slug) }}"
                                   class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">
                                    Details
                                </a>
                                <a href="{{ route('checkout.show', array_filter([
                                    'car' => $car->slug,
                                    'serviceType' => $activeService->value,
                                    'pickupAt' => $pickupAt,
                                    'returnAt' => $returnAt,
                                    'pickupLocationId' => $pickupLocationId,
                                    'dropLocationId' => $dropLocationId,
                                ])) }}"
                                   class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-semibold transition">
                                    Book Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

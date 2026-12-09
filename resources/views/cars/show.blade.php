@extends('layouts.app')

@section('meta_title', $car->getTranslation('meta_title', app()->getLocale()) ?: $car->getTranslation('name', app()->getLocale()))
@section('meta_description', $car->getTranslation('meta_description', app()->getLocale()) ?: __('messages.tagline'))

@section('content')
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
            {{-- Gallery --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="h-80 sm:h-96 bg-slate-100 flex items-center justify-center text-slate-400">
                    @if ($car->images->isNotEmpty())
                        <img src="{{ asset('storage/' . $car->images->first()->path) }}"
                             alt="{{ $car->getTranslation('name', app()->getLocale()) }}"
                             class="w-full h-full object-cover">
                    @else
                        <span>{{ $car->brand->name }} · {{ $car->model_year }}</span>
                    @endif
                </div>
            </div>

            {{-- Specs & Pricing --}}
            <div class="space-y-6">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-600">
                        {{ $car->carType->getTranslation('name', app()->getLocale()) }} · {{ $car->brand->name }}
                    </span>
                    <h1 class="mt-1 text-3xl font-bold text-slate-900">
                        {{ $car->getTranslation('name', app()->getLocale()) }}
                    </h1>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ $car->model_year }} · {{ $car->seats }} Seats · {{ $car->transmission }} · {{ $car->fuel }}
                    </p>
                </div>

                @if ($car->getTranslation('description', app()->getLocale()))
                    <div class="prose prose-sm prose-slate max-w-none">
                        {!! $car->getTranslation('description', app()->getLocale()) !!}
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($car->prices as $price)
                        <div class="bg-white rounded-xl border border-slate-200 p-4">
                            <p class="text-xs font-semibold uppercase text-slate-500">{{ $price->service_type->label() }}</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ \App\Support\Money::format($price->daily) }} <span class="text-xs font-normal text-slate-500">/ day</span>
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Hourly: {{ \App\Support\Money::format($price->hourly) }} · Weekly: {{ \App\Support\Money::format($price->weekly) }}
                            </p>
                            @if ($price->deposit > 0)
                                <p class="mt-1 text-xs text-slate-400">
                                    Deposit at pickup: {{ \App\Support\Money::format($price->deposit) }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-3 items-center">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $car->status === \App\Enums\CarStatus::Available ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $car->status->label() }}
                    </span>
                    @if ($car->status === \App\Enums\CarStatus::Available)
                        <a href="{{ route('checkout.show', $car->slug) }}"
                           class="px-5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-semibold transition">
                            Book This Vehicle
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="mt-8 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 gap-8">
            {{-- Reviews --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Customer Reviews</h2>
                    @if ($car->reviews->isNotEmpty())
                        <span class="text-sm font-semibold text-amber-600">
                            {{ number_format($car->reviews->avg('rating'), 1) }} / 5 ({{ $car->reviews->count() }})
                        </span>
                    @endif
                </div>

                @forelse ($car->reviews as $review)
                    <div class="border-t border-slate-100 pt-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-900">{{ $review->user->name }}</span>
                            <span class="text-amber-500 text-xs font-bold">{{ $review->rating }} / 5</span>
                        </div>
                        <p class="mt-1 text-slate-600">{{ $review->body }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No approved reviews yet.</p>
                @endforelse

                @auth
                    <form method="POST" action="{{ route('cars.reviews.store', $car->slug) }}" class="border-t border-slate-200 pt-4 space-y-3">
                        @csrf
                        <p class="text-xs font-semibold text-slate-700">Leave a Review (completed bookings only)</p>
                        <select name="rating" class="rounded-lg border-slate-300 text-sm">
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Fair</option>
                            <option value="1">1 - Poor</option>
                        </select>
                        <textarea name="body" rows="2" placeholder="Share your experience..." required class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold">Submit Review</button>
                    </form>
                @endauth
            </div>

            {{-- Enquiry / Notify Me --}}
            <div class="space-y-6">
                @if ($car->status !== \App\Enums\CarStatus::Available)
                    <form method="POST" action="{{ route('cars.notify.store', $car->slug) }}" class="bg-amber-50 rounded-xl border border-amber-200 p-6 space-y-3">
                        @csrf
                        <h2 class="text-lg font-bold text-slate-900">Notify Me When Available</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="email" name="email" placeholder="Your Email" required class="rounded-lg border-slate-300 text-sm">
                            <input type="text" name="phone" placeholder="Phone (optional)" dir="ltr" class="rounded-lg border-slate-300 text-sm">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-amber-500 text-slate-950 text-xs font-semibold">Notify Me</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('enquiries.store') }}" class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
                    @csrf
                    <input type="hidden" name="car_id" value="{{ $car->id }}">
                    <h2 class="text-lg font-bold text-slate-900">Rental Enquiry</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="name" placeholder="Name" required class="rounded-lg border-slate-300 text-sm">
                        <input type="email" name="email" placeholder="Email" required class="rounded-lg border-slate-300 text-sm">
                        <input type="text" name="phone" placeholder="Phone" dir="ltr" required class="rounded-lg border-slate-300 text-sm">
                    </div>
                    <textarea name="message" rows="2" placeholder="Ask about long-term rates, chauffeur availability, etc." required class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold">Send Enquiry</button>
                </form>
            </div>
        </div>

        {{-- Related Cars --}}
        @if ($relatedCars->isNotEmpty())
            <div class="mt-16">
                <h2 class="text-xl font-bold text-slate-900 mb-6">Related Vehicles</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($relatedCars as $related)
                        <a href="{{ route('cars.show', $related->slug) }}"
                           class="bg-white rounded-xl border border-slate-200 p-5 hover:border-amber-400 transition block">
                            <p class="text-xs text-slate-500">{{ $related->brand->name }} · {{ $related->model_year }}</p>
                            <h3 class="mt-1 font-bold text-slate-900">{{ $related->getTranslation('name', app()->getLocale()) }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection

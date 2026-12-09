@extends('layouts.app')

@section('content')
    {{-- Hero Slider --}}
    <section class="relative bg-slate-900 text-white">
        @php $firstSlider = $sliders->first(); @endphp
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="max-w-2xl">
                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight">
                    {{ $firstSlider?->getTranslation('title', app()->getLocale()) ?: __('messages.hero.default_title') }}
                </h1>
                <p class="mt-4 text-lg text-slate-300">
                    {{ $firstSlider?->getTranslation('subtitle', app()->getLocale()) ?: __('messages.hero.default_subtitle') }}
                </p>
                @if ($firstSlider?->link)
                    <a href="{{ $firstSlider->link }}"
                       class="mt-8 inline-flex items-center px-6 py-3 rounded-lg bg-amber-500 text-slate-950 font-semibold hover:bg-amber-400 transition">
                        {{ __('messages.hero.cta') }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Reusable Booking Engine --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">
        <livewire:booking-engine />
    </section>
@endsection

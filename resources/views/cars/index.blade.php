@extends('layouts.app')

@section('meta_title', __('messages.nav.cars') . ' - ' . __('messages.brand'))

@section('content')
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ __('messages.nav.cars') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('messages.tagline') }}</p>
        </div>

        <livewire:car-catalog />
    </section>
@endsection

@extends('layouts.app')

@section('meta_title', 'My Bookings - ' . __('messages.brand'))

@section('content')
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">My Bookings</h1>
                <p class="text-sm text-slate-500">Track your reservations, status, and BHD totals.</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('account.profile') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Profile & Documents
                </a>
                <a href="{{ route('cars.index') }}" class="px-4 py-2 rounded-lg bg-amber-500 text-slate-950 text-sm font-semibold hover:bg-amber-400">
                    Book a Car
                </a>
            </div>
        </div>

        @if ($bookings->isEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-500">
                You have no bookings yet.
            </div>
        @else
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm divide-y divide-slate-100">
                @foreach ($bookings as $booking)
                    <div class="p-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $booking->reference }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    {{ $booking->status->label() }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 mt-1">
                                {{ $booking->car->getTranslation('name', app()->getLocale()) }} · {{ $booking->service_type->label() }}
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $booking->pickup_at->format('d M Y H:i') }} → {{ $booking->return_at->format('d M Y H:i') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="font-bold text-slate-900">{{ \App\Support\Money::format($booking->total) }}</span>
                            <a href="{{ route('bookings.show', $booking->reference) }}"
                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800">
                                View
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            {{ $bookings->links() }}
        @endif
    </section>
@endsection

@extends('layouts.app')

@section('meta_title', 'Booking ' . $booking->reference)

@section('content')
    @php
        $enabledGateways = app(\App\Services\Payments\PaymentGatewayManager::class)->enabled();
    @endphp
    <section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 p-8 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase text-amber-600">Booking Reference</p>
                    <h1 class="text-2xl font-bold text-slate-900">{{ $booking->reference }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                        {{ $booking->status->label() }}
                    </span>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                        {{ $booking->payment_status->label() }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-slate-500">Vehicle</p>
                    <p class="font-semibold text-slate-900">{{ $booking->car->getTranslation('name', app()->getLocale()) }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Service</p>
                    <p class="font-semibold text-slate-900">{{ $booking->service_type->label() }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Pickup</p>
                    <p class="font-semibold text-slate-900">{{ $booking->pickup_at->format('d M Y, H:i') }} — {{ $booking->pickupLocation->getTranslation('name', app()->getLocale()) }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Return</p>
                    <p class="font-semibold text-slate-900">{{ $booking->return_at->format('d M Y, H:i') }} — {{ $booking->dropLocation->getTranslation('name', app()->getLocale()) }}</p>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal</span>
                    <span>{{ \App\Support\Money::format($booking->subtotal) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Bahrain VAT (10%)</span>
                    <span>{{ \App\Support\Money::format($booking->vat_amount) }}</span>
                </div>
                <div class="flex justify-between text-base font-bold text-slate-900 pt-2 border-t border-slate-100">
                    <span>Total</span>
                    <span>{{ \App\Support\Money::format($booking->total) }}</span>
                </div>
                @if ($booking->refund_amount > 0)
                    <div class="flex justify-between text-sm font-semibold text-emerald-700">
                        <span>Refunded Amount</span>
                        <span>{{ \App\Support\Money::format($booking->refund_amount) }}</span>
                    </div>
                @endif
            </div>

            @if ($booking->status === \App\Enums\BookingStatus::PendingPayment)
                <div class="border-t border-slate-200 pt-6 space-y-4">
                    @if ($booking->expires_at)
                        <p class="text-xs text-slate-600 bg-amber-50 border border-amber-200 rounded-lg p-3">
                            Vehicle held until <strong>{{ $booking->expires_at->timezone('Asia/Bahrain')->format('H:i') }}</strong> (Bahrain time). Choose a payment method below to confirm your booking.
                        </p>
                    @endif

                    <form method="POST" action="{{ route('payments.initiate', $booking->reference) }}" class="space-y-4">
                        @csrf
                        <div class="space-y-2">
                            @foreach ($enabledGateways as $index => $gw)
                                <label class="flex items-center gap-3 p-3 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-50">
                                    <input type="radio" name="gateway" value="{{ $gw->code() }}" @checked($index === 0) class="text-amber-500">
                                    <span class="text-sm font-medium text-slate-900">{{ $gw->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="w-full py-3 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm transition">
                            Complete Booking Payment
                        </button>
                    </form>
                </div>
            @endif

            @if ($policy['can_modify'] || $policy['can_cancel'])
                <div class="border-t border-slate-200 pt-6 space-y-6">
                    @if ($policy['can_modify'])
                        <form method="POST" action="{{ route('bookings.modify', $booking->reference) }}" class="bg-slate-50 rounded-lg p-4 space-y-3">
                            @csrf
                            <h2 class="text-sm font-semibold text-slate-900">Modify Booking Dates (1-time allowed within same week)</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <input type="datetime-local" name="pickup_at" value="{{ $booking->pickup_at->format('Y-m-d\TH:i') }}" class="rounded-lg border-slate-300 text-sm">
                                <input type="datetime-local" name="return_at" value="{{ $booking->return_at->format('Y-m-d\TH:i') }}" class="rounded-lg border-slate-300 text-sm">
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                                Update Dates
                            </button>
                        </form>
                    @endif

                    @if ($policy['can_cancel'])
                        <form method="POST" action="{{ route('bookings.cancel', $booking->reference) }}" class="flex flex-wrap items-center justify-between gap-4 bg-red-50 border border-red-200 rounded-lg p-4">
                            @csrf
                            <div class="text-xs text-red-800">
                                <p class="font-semibold">Cancel Booking</p>
                                <p>{{ $policy['reason'] }} Eligible refund: <strong>{{ \App\Support\Money::format($policy['refund_amount']) }}</strong></p>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-500 text-white text-xs font-semibold">
                                Cancel Booking
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        @if ($booking->logs->isNotEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Order Timeline</h2>
                <ul class="divide-y divide-slate-100 text-xs">
                    @foreach ($booking->logs as $log)
                        <li class="py-2 flex items-center justify-between gap-4">
                            <div>
                                <span class="font-semibold text-slate-800">{{ $log->action }}</span>
                                <span class="text-slate-500 ml-2">{{ $log->note }}</span>
                            </div>
                            <span class="text-slate-400 shrink-0">{{ $log->created_at->format('d M Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
@endsection

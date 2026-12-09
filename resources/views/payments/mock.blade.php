@extends('layouts.app')

@section('meta_title', 'Sandbox Payment Simulator')

@section('content')
    <section class="max-w-lg mx-auto px-4 py-14">
        <div class="bg-white rounded-xl border border-slate-200 p-8 shadow-sm space-y-6">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-600">Sandbox Gateway</span>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Mock Payment Terminal</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Booking: <strong>{{ $transaction->booking->reference }}</strong> · Transaction: <strong>{{ $transaction->reference }}</strong>
                </p>
            </div>

            <div class="bg-slate-50 rounded-lg p-4 flex items-center justify-between">
                <span class="text-sm text-slate-600">Amount Due</span>
                <span class="text-xl font-bold text-slate-900">{{ \App\Support\Money::format($transaction->amount) }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <form method="POST" action="{{ route('payments.callback', 'mock') }}">
                    @csrf
                    <input type="hidden" name="reference" value="{{ $transaction->reference }}">
                    <input type="hidden" name="status" value="paid">
                    <input type="hidden" name="amount" value="{{ $transaction->amount }}">
                    <input type="hidden" name="signature" value="{{ $paidSignature }}">
                    <button type="submit" class="w-full py-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm transition">
                        Simulate Success
                    </button>
                </form>

                <form method="POST" action="{{ route('payments.callback', 'mock') }}">
                    @csrf
                    <input type="hidden" name="reference" value="{{ $transaction->reference }}">
                    <input type="hidden" name="status" value="failed">
                    <input type="hidden" name="amount" value="{{ $transaction->amount }}">
                    <input type="hidden" name="signature" value="{{ $failedSignature }}">
                    <button type="submit" class="w-full py-3 rounded-lg bg-red-600 hover:bg-red-500 text-white font-semibold text-sm transition">
                        Simulate Failure
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection

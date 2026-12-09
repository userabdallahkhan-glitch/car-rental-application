@extends('layouts.app')

@section('meta_title', 'Find My Booking - ' . __('messages.brand'))

@section('content')
    <section class="max-w-md mx-auto px-4 py-14">
        <div class="bg-white rounded-xl border border-slate-200 p-8 shadow-sm space-y-5">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Find My Booking</h1>
                <p class="text-sm text-slate-500 mt-1">Checked out as a guest? Enter your booking reference and email.</p>
            </div>

            <form method="POST" action="{{ route('bookings.lookup.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Booking Reference</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" placeholder="PCR-20261209-XXXXX" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('reference') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Booking Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm transition">
                    Find Booking
                </button>
            </form>
        </div>
    </section>
@endsection

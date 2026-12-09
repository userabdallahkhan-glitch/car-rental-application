@extends('layouts.app')

@section('meta_title', 'Sign In - ' . __('messages.brand'))

@section('content')
    <section class="max-w-md mx-auto px-4 py-14">
        <div class="bg-white rounded-xl border border-slate-200 p-8 shadow-sm space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Sign In</h1>
                <p class="text-sm text-slate-500 mt-1">Access your bookings, vouchers, and driving documents.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-amber-500">
                    Remember me
                </label>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm transition">
                    Sign In
                </button>
            </form>

            <div class="relative flex items-center py-1">
                <div class="flex-grow border-t border-slate-200"></div>
                <span class="mx-3 text-xs text-slate-400">or</span>
                <div class="flex-grow border-t border-slate-200"></div>
            </div>

            <a href="{{ route('auth.google') }}"
               class="w-full py-2.5 px-4 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-sm flex items-center justify-center gap-2 transition">
                Continue with Google
            </a>

            <p class="text-xs text-center text-slate-500">
                Don't have an account?
                <a href="{{ route('register') }}" class="text-amber-600 font-semibold hover:underline">Create one</a>
            </p>
        </div>
    </section>
@endsection

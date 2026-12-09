@extends('layouts.app')

@section('meta_title', 'Create Account - ' . __('messages.brand'))

@section('content')
    <section class="max-w-md mx-auto px-4 py-14">
        <div class="bg-white rounded-xl border border-slate-200 p-8 shadow-sm space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Create Account</h1>
                <p class="text-sm text-slate-500 mt-1">Manage bookings and upload your driving licence faster.</p>
            </div>

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" dir="ltr" placeholder="+973 3300 0000" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('phone') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full rounded-lg border-slate-300 text-sm">
                    @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Confirm Password</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm transition">
                    Create Account
                </button>
            </form>

            <a href="{{ route('auth.google') }}"
               class="w-full py-2.5 px-4 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-sm flex items-center justify-center gap-2 transition">
                Sign up with Google
            </a>

            <p class="text-xs text-center text-slate-500">
                Already have an account?
                <a href="{{ route('login') }}" class="text-amber-600 font-semibold hover:underline">Sign In</a>
            </p>
        </div>
    </section>
@endsection

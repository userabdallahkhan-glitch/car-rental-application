@php
    $locale = app()->getLocale();
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
    $siteName = \App\Models\Setting::getValue('site_name', __('messages.brand'));
    $socialLinks = array_filter([
        'Facebook' => \App\Models\Setting::getValue('social_facebook'),
        'Instagram' => \App\Models\Setting::getValue('social_instagram'),
        'LinkedIn' => \App\Models\Setting::getValue('social_linkedin'),
        'X' => \App\Models\Setting::getValue('social_twitter'),
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('meta_title', $siteName)</title>
    <meta name="description" content="@yield('meta_description', __('messages.tagline'))">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">
    <header class="bg-slate-900 text-white border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="text-lg font-bold tracking-tight text-amber-400">
                {{ $siteName }}
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
                <a href="{{ route('home') }}" class="hover:text-amber-400 transition">{{ __('messages.nav.home') }}</a>
                <a href="{{ route('cars.index') }}" class="hover:text-amber-400 transition">{{ __('messages.nav.cars') }}</a>
                <a href="{{ route('bookings.lookup') }}" class="hover:text-amber-400 transition">Find Booking</a>
                <a href="{{ route('pages.show', 'about-us') }}" class="hover:text-amber-400 transition">{{ __('messages.nav.about') }}</a>
                @auth
                    <a href="{{ route('account.bookings') }}" class="text-amber-400 hover:text-amber-300 transition">My Bookings</a>
                    <a href="{{ route('account.profile') }}" class="hover:text-amber-400 transition">Profile</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="hover:text-amber-400 transition">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-amber-400 hover:text-amber-300 transition">Sign In</a>
                @endauth
            </nav>

            <div class="flex items-center gap-2 text-xs font-semibold">
                <a href="{{ route('locale.switch', 'en') }}"
                   class="px-2.5 py-1 rounded {{ $locale === 'en' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                    EN
                </a>
                <a href="{{ route('locale.switch', 'ar') }}"
                   class="px-2.5 py-1 rounded {{ $locale === 'ar' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                    AR
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    <footer class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                <p class="font-semibold text-white">{{ $siteName }}</p>
                <p class="mt-2 text-slate-400">{{ __('messages.tagline') }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ __('messages.footer.currency_note') }}</p>
            </div>
            <div class="flex flex-col gap-2">
                <a href="{{ route('pages.show', 'about-us') }}" class="hover:text-amber-400">{{ __('messages.nav.about') }}</a>
                <a href="{{ route('pages.show', 'contact-us') }}" class="hover:text-amber-400">{{ __('messages.nav.contact') }}</a>
                <a href="{{ route('pages.show', 'privacy-policy') }}" class="hover:text-amber-400">{{ __('messages.footer.privacy') }}</a>
                <a href="{{ route('pages.show', 'refund-policy') }}" class="hover:text-amber-400">{{ __('messages.footer.refund') }}</a>
            </div>
            <div>
                <p class="font-semibold text-white" dir="ltr">{{ \App\Models\Setting::getValue('support_phone') }}</p>
                <p class="text-slate-400">{{ \App\Models\Setting::getValue('support_email') }}</p>
                @if (count($socialLinks))
                    <div class="mt-3 flex flex-wrap gap-3">
                        @foreach ($socialLinks as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-amber-400 hover:underline">
                                {{ $network }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="border-t border-slate-800 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} {{ $siteName }}. {{ __('messages.footer.rights') }}
        </div>
    </footer>
</body>
</html>

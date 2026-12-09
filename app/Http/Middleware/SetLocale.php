<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (! $locale && $request->user()?->preferred_locale) {
            $locale = $request->user()->preferred_locale;
        }

        if (! in_array($locale, Locale::values(), true)) {
            $locale = config('app.locale', Locale::En->value);
        }

        App::setLocale($locale);

        return $next($request);
    }
}

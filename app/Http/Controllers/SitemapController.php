<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Page;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            url('/'),
            route('cars.index'),
        ];

        Page::query()->where('is_active', true)->pluck('slug')->each(function (string $slug) use (&$urls) {
            $urls[] = route('pages.show', $slug);
        });

        Car::query()->where('status', '!=', CarStatus::Inactive->value)->pluck('slug')->each(function (string $slug) use (&$urls) {
            $urls[] = route('cars.show', $slug);
        });

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}

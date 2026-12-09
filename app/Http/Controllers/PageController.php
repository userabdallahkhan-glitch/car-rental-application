<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Slider;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $sliders = Slider::query()->activeOrdered()->get();

        return view('home', compact('sliders'));
    }

    public function show(string $slug): View
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('pages.show', compact('page'));
    }
}

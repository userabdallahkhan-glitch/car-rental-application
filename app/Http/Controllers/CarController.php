<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(): View
    {
        return view('cars.index');
    }

    public function show(string $slug): View
    {
        $car = Car::query()
            ->with(['carType', 'brand', 'prices', 'images', 'reviews' => fn ($q) => $q->approved()->with('user')->latest()])
            ->where('slug', $slug)
            ->where('status', '!=', CarStatus::Inactive->value)
            ->firstOrFail();

        $relatedCars = Car::query()
            ->with(['carType', 'brand', 'prices', 'images'])
            ->where('id', '!=', $car->id)
            ->where('car_type_id', $car->car_type_id)
            ->where('status', CarStatus::Available->value)
            ->limit(3)
            ->get();

        return view('cars.show', compact('car', 'relatedCars'));
    }
}

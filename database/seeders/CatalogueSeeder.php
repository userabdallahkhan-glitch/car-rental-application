<?php

namespace Database\Seeders;

use App\Enums\CarStatus;
use App\Enums\ServiceType;
use App\Models\Addon;
use App\Models\Brand;
use App\Models\Car;
use App\Models\CarType;
use App\Models\InsurancePlan;
use App\Models\Location;
use Illuminate\Database\Seeder;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $sedan = CarType::query()->updateOrCreate(['slug' => 'sedan'], ['name' => ['en' => 'Sedan', 'ar' => 'سيدان'], 'is_active' => true]);
        $suv = CarType::query()->updateOrCreate(['slug' => 'suv'], ['name' => ['en' => 'SUV', 'ar' => 'دفع رباعي'], 'is_active' => true]);
        $luxury = CarType::query()->updateOrCreate(['slug' => 'luxury'], ['name' => ['en' => 'Luxury', 'ar' => 'فاخرة'], 'is_active' => true]);

        $toyota = Brand::query()->updateOrCreate(['slug' => 'toyota'], ['name' => 'Toyota', 'is_active' => true]);
        $nissan = Brand::query()->updateOrCreate(['slug' => 'nissan'], ['name' => 'Nissan', 'is_active' => true]);
        $mercedes = Brand::query()->updateOrCreate(['slug' => 'mercedes-benz'], ['name' => 'Mercedes-Benz', 'is_active' => true]);
        $lexus = Brand::query()->updateOrCreate(['slug' => 'lexus'], ['name' => 'Lexus', 'is_active' => true]);

        $cars = [
            [
                'slug' => 'toyota-camry-2025',
                'plate_no' => 'BH-10101',
                'car_type_id' => $sedan->id,
                'brand_id' => $toyota->id,
                'name' => ['en' => 'Toyota Camry 2025', 'ar' => 'تويوتا كامري 2025'],
                'model_year' => 2025,
                'seats' => 5,
                'transmission' => 'Automatic',
                'fuel' => 'Hybrid',
                'is_featured' => true,
                'prices' => [
                    ['service_type' => ServiceType::SelfDrive->value, 'hourly' => 4000, 'daily' => 18000, 'weekly' => 110000, 'deposit' => 50000],
                    ['service_type' => ServiceType::Chauffeur->value, 'hourly' => 12000, 'daily' => 45000, 'weekly' => 280000, 'deposit' => 0],
                ],
            ],
            [
                'slug' => 'nissan-patrol-2025',
                'plate_no' => 'BH-20202',
                'car_type_id' => $suv->id,
                'brand_id' => $nissan->id,
                'name' => ['en' => 'Nissan Patrol 2025', 'ar' => 'نيسان باترول 2025'],
                'model_year' => 2025,
                'seats' => 7,
                'transmission' => 'Automatic',
                'fuel' => 'Petrol',
                'is_featured' => true,
                'prices' => [
                    ['service_type' => ServiceType::SelfDrive->value, 'hourly' => 8000, 'daily' => 38000, 'weekly' => 230000, 'deposit' => 100000],
                    ['service_type' => ServiceType::Chauffeur->value, 'hourly' => 18000, 'daily' => 70000, 'weekly' => 420000, 'deposit' => 0],
                ],
            ],
            [
                'slug' => 'mercedes-s-class-2025',
                'plate_no' => 'BH-30303',
                'car_type_id' => $luxury->id,
                'brand_id' => $mercedes->id,
                'name' => ['en' => 'Mercedes-Benz S-Class 2025', 'ar' => 'مرسيدس بنز إس كلاس 2025'],
                'model_year' => 2025,
                'seats' => 5,
                'transmission' => 'Automatic',
                'fuel' => 'Petrol',
                'is_featured' => true,
                'prices' => [
                    ['service_type' => ServiceType::SelfDrive->value, 'hourly' => 15000, 'daily' => 75000, 'weekly' => 460000, 'deposit' => 200000],
                    ['service_type' => ServiceType::Chauffeur->value, 'hourly' => 25000, 'daily' => 110000, 'weekly' => 650000, 'deposit' => 0],
                ],
            ],
            [
                'slug' => 'lexus-es-300h-2024',
                'plate_no' => 'BH-40404',
                'car_type_id' => $luxury->id,
                'brand_id' => $lexus->id,
                'name' => ['en' => 'Lexus ES 300h 2024', 'ar' => 'لكزس ES 300h 2024'],
                'model_year' => 2024,
                'seats' => 5,
                'transmission' => 'Automatic',
                'fuel' => 'Hybrid',
                'is_featured' => false,
                'prices' => [
                    ['service_type' => ServiceType::SelfDrive->value, 'hourly' => 7000, 'daily' => 32000, 'weekly' => 195000, 'deposit' => 80000],
                    ['service_type' => ServiceType::Chauffeur->value, 'hourly' => 15000, 'daily' => 60000, 'weekly' => 360000, 'deposit' => 0],
                ],
            ],
            [
                'slug' => 'toyota-land-cruiser-2025',
                'plate_no' => 'BH-50505',
                'car_type_id' => $suv->id,
                'brand_id' => $toyota->id,
                'name' => ['en' => 'Toyota Land Cruiser 2025', 'ar' => 'تويوتا لاندكروزر 2025'],
                'model_year' => 2025,
                'seats' => 7,
                'transmission' => 'Automatic',
                'fuel' => 'Petrol',
                'is_featured' => false,
                'prices' => [
                    ['service_type' => ServiceType::SelfDrive->value, 'hourly' => 9000, 'daily' => 42000, 'weekly' => 255000, 'deposit' => 120000],
                    ['service_type' => ServiceType::Chauffeur->value, 'hourly' => 19000, 'daily' => 75000, 'weekly' => 450000, 'deposit' => 0],
                ],
            ],
        ];

        foreach ($cars as $item) {
            $prices = $item['prices'];
            unset($item['prices']);

            $car = Car::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [...$item, 'status' => CarStatus::Available->value]
            );

            foreach ($prices as $price) {
                $car->prices()->updateOrCreate(['service_type' => $price['service_type']], $price);
            }
        }

        $locations = [
            ['name' => ['en' => 'Bahrain International Airport (BAH)', 'ar' => 'مطار البحرين الدولي'], 'type' => 'both', 'fee' => 3000],
            ['name' => ['en' => 'Manama City Center Branch', 'ar' => 'فرع وسط مدينة المنامة'], 'type' => 'both', 'fee' => 0],
            ['name' => ['en' => 'Seef District', 'ar' => 'ضاحية السيف'], 'type' => 'both', 'fee' => 2000],
        ];
        foreach ($locations as $loc) {
            Location::query()->firstOrCreate(['fee' => $loc['fee'], 'type' => $loc['type'], 'name->en' => $loc['name']['en']], [...$loc, 'is_active' => true]);
        }

        InsurancePlan::query()->firstOrCreate(
            ['price_per_day' => 4000],
            ['name' => ['en' => 'Full Comprehensive (Zero Excess)', 'ar' => 'تأمين شامل بدون تحمل'], 'description' => ['en' => 'Zero excess coverage across Bahrain.', 'ar' => 'تغطية شاملة بدون نسبة تحمل في البحرين.'], 'is_active' => true]
        );

        Addon::query()->firstOrCreate(
            ['price_per_day' => 2000],
            ['name' => ['en' => 'Child Safety Seat', 'ar' => 'مقعد أمان للأطفال'], 'description' => ['en' => 'ISOFIX child seat.', 'ar' => 'مقعد أطفال ISOFIX.'], 'is_active' => true]
        );
    }
}

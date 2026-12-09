<?php

namespace Database\Seeders;

use App\Models\Slider;
use Illuminate\Database\Seeder;

class SliderSeeder extends Seeder
{
    public function run(): void
    {
        if (Slider::query()->exists()) {
            return;
        }

        Slider::query()->create([
            'title' => [
                'en' => 'Drive Bahrain in Comfort & Style',
                'ar' => 'قُد في البحرين براحة وأناقة',
            ],
            'subtitle' => [
                'en' => 'Self-drive rentals & private chauffeur service with transparent BHD pricing.',
                'ar' => 'تأجير سيارات مع سائق وبدون سائق بأسعار شفافة بالدينار البحريني.',
            ],
            'image' => 'sliders/default-hero.jpg',
            'link' => '/cars',
            'sort' => 1,
            'is_active' => true,
        ]);
    }
}

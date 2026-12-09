<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['group' => 'general', 'key' => 'site_name', 'value' => 'Prima Car Rental'],
            ['group' => 'general', 'key' => 'support_email', 'value' => 'info@primacars.bh'],
            ['group' => 'general', 'key' => 'support_phone', 'value' => '+973 1700 0000'],
            ['group' => 'finance', 'key' => 'currency', 'value' => 'BHD'],
            ['group' => 'finance', 'key' => 'vat_rate_percent', 'value' => '10'],
            ['group' => 'finance', 'key' => 'refund_admin_fee_percent', 'value' => '5'],
            ['group' => 'booking', 'key' => 'pending_hold_minutes', 'value' => '15'],
            ['group' => 'social', 'key' => 'social_facebook', 'value' => 'https://facebook.com/primacarsbh'],
            ['group' => 'social', 'key' => 'social_instagram', 'value' => 'https://instagram.com/primacarsbh'],
            ['group' => 'social', 'key' => 'social_linkedin', 'value' => 'https://linkedin.com/company/primacarsbh'],
            ['group' => 'social', 'key' => 'social_twitter', 'value' => 'https://x.com/primacarsbh'],
        ];

        foreach ($defaults as $item) {
            Setting::setValue($item['key'], $item['value'], $item['group']);
        }
    }
}

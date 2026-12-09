<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'about-us',
                'title' => ['en' => 'About Us', 'ar' => 'من نحن'],
                'body' => [
                    'en' => '<p>Prima Car Rental provides reliable self-drive vehicles and professional chauffeur services across the Kingdom of Bahrain.</p>',
                    'ar' => '<p>تقدم بريما لتأجير السيارات مركبات موثوقة للقيادة الذاتية وخدمات سائق خاص احترافية في جميع أنحاء مملكة البحرين.</p>',
                ],
                'meta_title' => ['en' => 'About Prima Car Rental Bahrain', 'ar' => 'عن بريما لتأجير السيارات البحرين'],
                'meta_description' => ['en' => 'Learn about Prima Car Rental and Chauffeur Services in Bahrain.', 'ar' => 'تعرف على بريما لتأجير السيارات وخدمات السائق الخاص في البحرين.'],
            ],
            [
                'slug' => 'contact-us',
                'title' => ['en' => 'Contact Us', 'ar' => 'اتصل بنا'],
                'body' => [
                    'en' => '<p>Reach our Bahrain customer support team by phone or email for reservations, corporate fleets, and chauffeur enquiries.</p>',
                    'ar' => '<p>تواصل مع فريق خدمة العملاء في البحرين عبر الهاتف أو البريد الإلكتروني للحجوزات وأساطيل الشركات وخدمة السائق الخاص.</p>',
                ],
                'meta_title' => ['en' => 'Contact Prima Car Rental', 'ar' => 'اتصل ببريما لتأجير السيارات'],
                'meta_description' => ['en' => 'Contact Prima Car Rental in Bahrain.', 'ar' => 'تواصل مع بريما لتأجير السيارات في البحرين.'],
            ],
            [
                'slug' => 'privacy-policy',
                'title' => ['en' => 'Privacy Policy', 'ar' => 'سياسة الخصوصية'],
                'body' => [
                    'en' => '<p>We collect only the personal and licence details required to fulfil your car rental or chauffeur booking securely.</p>',
                    'ar' => '<p>نجمع فقط البيانات الشخصية وبيانات رخصة القيادة اللازمة لإتمام حجزك بأمان.</p>',
                ],
                'meta_title' => ['en' => 'Privacy Policy - Prima Car Rental', 'ar' => 'سياسة الخصوصية - بريما'],
                'meta_description' => ['en' => 'Prima Car Rental privacy policy.', 'ar' => 'سياسة الخصوصية لبريما لتأجير السيارات.'],
            ],
            [
                'slug' => 'refund-policy',
                'title' => ['en' => 'Refund & Modification Policy', 'ar' => 'سياسة الاسترداد والتعديل'],
                'body' => [
                    'en' => '<ul><li><strong>More than 48 hours before pickup:</strong> Full refund minus applicable admin/gateway fee.</li><li><strong>Between 48 and 24 hours:</strong> 50% refund.</li><li><strong>Less than 24 hours:</strong> No refund; booking date may be modified once within the same week.</li></ul>',
                    'ar' => '<ul><li><strong>أكثر من 48 ساعة قبل الاستلام:</strong> استرداد كامل مخصوماً منه رسوم الإدارة/بوابة الدفع.</li><li><strong>بين 48 و24 ساعة:</strong> استرداد 50%.</li><li><strong>أقل من 24 ساعة:</strong> لا يوجد استرداد؛ يمكن تعديل تاريخ الحجز مرة واحدة خلال نفس الأسبوع.</li></ul>',
                ],
                'meta_title' => ['en' => 'Refund Policy - Prima Car Rental', 'ar' => 'سياسة الاسترداد - بريما'],
                'meta_description' => ['en' => 'Cancellation, refund, and modification rules.', 'ar' => 'قواعد الإلغاء والاسترداد وتعديل الحجز.'],
            ],
        ];

        foreach ($pages as $page) {
            Page::query()->updateOrCreate(['slug' => $page['slug']], [...$page, 'is_active' => true]);
        }
    }
}

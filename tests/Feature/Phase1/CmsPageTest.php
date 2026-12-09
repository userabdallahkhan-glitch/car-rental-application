<?php

use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('renders seeded CMS pages in both English and Arabic', function (string $slug, string $enTitle, string $arTitle) {
    $this->get("/pages/{$slug}")
        ->assertOk()
        ->assertSee($enTitle);

    $this->get('/locale/ar');

    $this->get("/pages/{$slug}")
        ->assertOk()
        ->assertSee($arTitle);
})->with([
    ['about-us', 'About Us', 'من نحن'],
    ['contact-us', 'Contact Us', 'اتصل بنا'],
    ['privacy-policy', 'Privacy Policy', 'سياسة الخصوصية'],
    ['refund-policy', 'Refund & Modification Policy', 'سياسة الاسترداد والتعديل'],
]);

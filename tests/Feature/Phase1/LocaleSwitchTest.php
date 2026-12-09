<?php

use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('switches locale between English LTR and Arabic RTL', function () {
    $this->get('/locale/ar')->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('تأجير سيارات مع سائق وبدون سائق في البحرين');

    $this->get('/locale/en')->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('Prima Car Rental');
});

<?php

use App\Support\Money;

it('formats BHD amounts to 3 decimal places', function () {
    expect(Money::format(12500))->toBe('BHD 12.500')
        ->and(Money::format(500, false))->toBe('0.500')
        ->and(Money::toFils(15.25))->toBe(15250);
});

it('calculates 10% Bahrain VAT accurately in fils', function () {
    expect(Money::vatAmount(20000, 10.0))->toBe(2000);
});

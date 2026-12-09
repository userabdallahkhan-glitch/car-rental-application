<?php

namespace App\Support;

/**
 * Money helper for Bahraini Dinar (BHD), stored as integer fils (1 BHD = 1000 fils).
 */
final class Money
{
    public const FILS_PER_BHD = 1000;

    public static function format(int $fils, bool $withCurrency = true): string
    {
        $amount = number_format($fils / self::FILS_PER_BHD, 3, '.', ',');

        return $withCurrency ? "BHD {$amount}" : $amount;
    }

    public static function toFils(float|int|string $bhd): int
    {
        return (int) round(((float) $bhd) * self::FILS_PER_BHD);
    }

    public static function vatAmount(int $subtotalFils, float $vatRatePercent = 10.0): int
    {
        return (int) round($subtotalFils * ($vatRatePercent / 100));
    }
}

<?php

namespace App\Enums;

enum Locale: string
{
    case En = 'en';
    case Ar = 'ar';

    public function dir(): string
    {
        return $this === self::Ar ? 'rtl' : 'ltr';
    }

    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Ar => 'العربية',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

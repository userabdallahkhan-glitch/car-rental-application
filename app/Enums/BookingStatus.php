<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Booked = 'booked';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending Payment',
            self::Booked => 'Booked',
            self::NoShow => 'No Show',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
            self::Completed => 'Completed',
        };
    }
}

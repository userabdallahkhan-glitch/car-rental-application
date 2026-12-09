<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use InvalidArgumentException;

class SmsGatewayManager
{
    public function driver(?string $name = null): SmsGateway
    {
        $driver = $name ?? config('notifications.sms.driver', 'log');

        return match ($driver) {
            'log' => app(LogSmsDriver::class),
            'twilio' => app(TwilioSmsDriver::class),
            'unifonic' => app(UnifonicSmsDriver::class),
            default => throw new InvalidArgumentException("Unsupported SMS driver [{$driver}]."),
        };
    }
}

<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

class LogSmsDriver implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        Log::info('[SMS:LogDriver]', ['to' => $to, 'message' => $message]);

        return true;
    }
}

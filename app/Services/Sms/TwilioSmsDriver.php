<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;

class TwilioSmsDriver implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        $sid = config('notifications.sms.twilio.sid');
        $token = config('notifications.sms.twilio.token');
        $from = config('notifications.sms.twilio.from');

        if (! $sid || ! $token || ! $from) {
            return false;
        }

        $response = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $to,
                'Body' => $message,
            ]);

        return $response->successful();
    }
}

<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;

class UnifonicSmsDriver implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        $appSid = config('notifications.sms.unifonic.app_sid');
        $senderId = config('notifications.sms.unifonic.sender_id');

        if (! $appSid) {
            return false;
        }

        $response = Http::asForm()
            ->post('https://el.cloud.unifonic.com/rest/SMS/messages', [
                'AppSid' => $appSid,
                'SenderID' => $senderId,
                'Recipient' => ltrim($to, '+'),
                'Body' => $message,
            ]);

        return $response->successful();
    }
}

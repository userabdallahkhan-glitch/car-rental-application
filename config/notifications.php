<?php

return [
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'), // log, twilio, unifonic
        'sender_id' => env('SMS_SENDER_ID', 'PrimaCars'),
        'twilio' => [
            'sid' => env('TWILIO_SID'),
            'token' => env('TWILIO_TOKEN'),
            'from' => env('TWILIO_FROM'),
        ],
        'unifonic' => [
            'app_sid' => env('UNIFONIC_APP_SID'),
            'sender_id' => env('UNIFONIC_SENDER_ID', 'PrimaCars'),
        ],
    ],
];

<?php

return [
    'gateways' => [
        'mock' => [
            'enabled' => env('PAYMENT_MOCK_ENABLED', true),
            'secret' => env('PAYMENT_MOCK_SECRET', 'prima-mock-secret'),
        ],
        'payment_on_arrival' => [
            'enabled' => env('PAYMENT_ON_ARRIVAL_ENABLED', true),
        ],
        'benefit_gateway' => [
            'enabled' => env('BENEFIT_GATEWAY_ENABLED', false),
            'merchant_id' => env('BENEFIT_MERCHANT_ID'),
            'terminal_id' => env('BENEFIT_TERMINAL_ID'),
            'resource_key' => env('BENEFIT_RESOURCE_KEY'),
            'endpoint' => env('BENEFIT_ENDPOINT', 'https://test.benefit-gateway.bh/payment/API/hosted.htm'),
        ],
        'benefit_pay' => [
            'enabled' => env('BENEFIT_PAY_ENABLED', false),
            'merchant_id' => env('BENEFIT_PAY_MERCHANT_ID'),
            'secret_key' => env('BENEFIT_PAY_SECRET_KEY'),
        ],
        'credimax' => [
            'enabled' => env('CREDIMAX_ENABLED', false),
            'merchant_id' => env('CREDIMAX_MERCHANT_ID'),
            'api_password' => env('CREDIMAX_API_PASSWORD'),
            'endpoint' => env('CREDIMAX_ENDPOINT', 'https://credimax.gateway.mastercard.com/api/rest/version/72'),
        ],
    ],
];

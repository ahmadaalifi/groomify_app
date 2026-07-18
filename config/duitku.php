<?php

return [
    'sandbox' => (bool) env('DUITKU_SANDBOX', true),
    'merchant_code' => env('DUITKU_MERCHANT_CODE'),
    'api_key' => env('DUITKU_API_KEY'),
    'payment_method' => env('DUITKU_PAYMENT_METHOD', ''),
    'expiry_minutes' => (int) env('DUITKU_EXPIRY_MINUTES', 30),
    'base_url' => env(
        'DUITKU_BASE_URL',
        env('DUITKU_SANDBOX', true)
            ? 'https://sandbox.duitku.com/webapi/api'
            : 'https://passport.duitku.com/webapi/api'
    ),
];

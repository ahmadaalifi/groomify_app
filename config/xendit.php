<?php

return [
    'secret_key' => env('XENDIT_SECRET_KEY'),
    'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    'invoice_duration' => (int) env('XENDIT_INVOICE_DURATION', 1800),
    'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
];

<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:4200,http://127.0.0.1:4200')),
    )),
    'allowed_origins_patterns' => env('APP_ENV', 'production') === 'local' ? [
        '#^http://192\.168(?:\.\d{1,3}){2}:4200$#',
        '#^http://10(?:\.\d{1,3}){3}:4200$#',
        '#^http://172\.(?:1[6-9]|2\d|3[01])(?:\.\d{1,3}){2}:4200$#',
    ] : [],
    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Idempotency-Key',
        'X-Request-Id',
        'X-CSRF-Token',
        'X-XSRF-TOKEN',
    ],
    'exposed_headers' => ['X-Request-Id'],
    'max_age' => 0,
    'supports_credentials' => true,
];

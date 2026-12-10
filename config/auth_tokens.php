<?php

return [
    'issuer' => env('AUTH_JWT_ISSUER', env('APP_URL', '')),
    'audience' => env('AUTH_JWT_AUDIENCE', 'aricoma-pos'),
    'private_key_path' => env('AUTH_JWT_PRIVATE_KEY_PATH'),
    'public_key_path' => env('AUTH_JWT_PUBLIC_KEY_PATH'),
    'key_id' => env('AUTH_JWT_KEY_ID', 'aricoma-auth-2026-01'),
    'key_set' => env('AUTH_JWT_KEY_SET'),
    'access_ttl_seconds' => (int) env('AUTH_JWT_ACCESS_TTL', 900),
    'refresh_ttl_days' => (int) env('AUTH_REFRESH_TTL_DAYS', 7),
    'cookie_secure' => (bool) env('AUTH_COOKIE_SECURE', false),
    'login' => [
        'max_failures' => (int) env('AUTH_LOGIN_MAX_FAILURES', 5),
        'failure_window_seconds' => (int) env('AUTH_LOGIN_FAILURE_WINDOW_SECONDS', 900),
        'rate_limit_per_ip' => (int) env('AUTH_LOGIN_RATE_LIMIT_PER_IP', 30),
        'rate_limit_per_identity_ip' => (int) env('AUTH_LOGIN_RATE_LIMIT_PER_IDENTITY_IP', 5),
    ],
];

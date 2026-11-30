<?php

/* Exact-origin allowlist per environment, no wildcard (SDD 6.4). Enable credentials only on auth/cart routes when built. */
return [
    'paths' => ['v1/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'Idempotency-Key', 'If-Match', 'X-Correlation-Id', 'X-AL-Client'],
    'exposed_headers' => ['X-Correlation-Id', 'Retry-After', 'Deprecation'],
    'max_age' => 600,
    'supports_credentials' => false,
];

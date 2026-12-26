<?php

return [
    'url' => env('EXTERNAL_SERVICE_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/api/internal/fake-external-tickets'),
    'timeout' => (int) env('EXTERNAL_SERVICE_TIMEOUT', 10),
    'connect_timeout' => (int) env('EXTERNAL_SERVICE_CONNECT_TIMEOUT', 3),
    'fake_mode' => env('EXTERNAL_SERVICE_FAKE_MODE', 'success'),
    'fake_endpoint_enabled' => (bool) env('EXTERNAL_SERVICE_FAKE_ENDPOINT', true),
    'stale_lock_minutes' => (int) env('EXTERNAL_SERVICE_STALE_LOCK_MINUTES', 10),
];

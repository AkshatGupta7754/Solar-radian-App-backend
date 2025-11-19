<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout', 'attendance', 'storage/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'], //for development purpose
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true, // ← MUST BE FALSE WHEN USING '*'
];
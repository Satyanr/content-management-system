<?php

return [
    'trusted_proxies' => env('DEMO_TRUST_PROXY'),
    'trust_host' => (bool) env('DEMO_TRUST_HOST', false),
    'use_built_assets' => (bool) env('DEMO_USE_BUILT_ASSETS', false),
    'registration_enabled' => (bool) env('CMS_REGISTRATION_ENABLED', env('APP_ENV', 'production') !== 'production'),
];

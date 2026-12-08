<?php

return [
    'horizon_hours' => (int) env('PLAYER_HORIZON_HOURS', 72),
    'poll_interval_seconds' => 60,
    // Set these after verifying the exact published installer.
    'windows_download_url' => env('PLAYER_WINDOWS_DOWNLOAD_URL'),
    'windows_download_sha256' => env('PLAYER_WINDOWS_DOWNLOAD_SHA256'),
];

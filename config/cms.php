<?php

return [
    'mfa_required' => (bool) env('CMS_MFA_REQUIRED', env('APP_ENV') === 'production'),
    'media_max_files' => max(1, min(100, (int) env('CMS_MEDIA_MAX_FILES', 100))),
    'media_max_file_kib' => max(1, (int) env('CMS_MEDIA_MAX_FILE_KIB', 204800)),
    'media_max_batch_kib' => max(1, (int) env('CMS_MEDIA_MAX_BATCH_KIB', 512000)),
    'media_integrity_recheck_seconds' => max(1, (int) env('CMS_MEDIA_INTEGRITY_RECHECK_SECONDS', 3600)),
    'hsts' => (bool) env('CMS_HSTS', false),
    'dashboard_csp_report_only' => (bool) env('CMS_DASHBOARD_CSP_REPORT_ONLY', true),
];

<?php

return [
    'name' => getenv('APP_NAME') ?: 'Global College Clearance Management System',
    'env' => getenv('APP_ENV') ?: 'development',
    'debug' => filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN),
    'url' => getenv('APP_URL') ?: 'http://localhost:8000',
    'key' => getenv('APP_KEY') ?: 'GC_CLEARANCE_KEY_2026',
    'timezone' => 'Africa/Addis_Ababa',
    'default_locale' => getenv('DEFAULT_LOCALE') ?: 'en',
    'supported_locales' => explode(',', getenv('SUPPORTED_LOCALES') ?: 'en,am,om'),
];

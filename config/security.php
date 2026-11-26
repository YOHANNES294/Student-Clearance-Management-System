<?php

return [
    'session_lifetime' => (int)(getenv('SESSION_LIFETIME') ?: 1800), // 30 minutes
    'max_login_attempts' => (int)(getenv('MAX_LOGIN_ATTEMPTS') ?: 5),
    'lockout_time_minutes' => (int)(getenv('LOCKOUT_TIME_MINUTES') ?: 15),
    'allowed_receipt_mime_types' => [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ],
    'max_receipt_size_bytes' => 5 * 1024 * 1024, // 5MB
    'csrf_token_name' => '_csrf_token',
];

<?php

/**
 * Mẫu cấu hình Google OAuth.
 * Sao chép file này thành config/google.php (đã được Git ignore).
 * Điền GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI trong .env.
 */

require_once __DIR__ . '/environment.php';

$config = [
    'client_id' => clubsEnv('GOOGLE_CLIENT_ID', ''),
    'client_secret' => clubsEnv('GOOGLE_CLIENT_SECRET', ''),
    'redirect_uri' => clubsEnv('GOOGLE_REDIRECT_URI', ''),
];

foreach ($config as $key => $value) {
    if ($value === '') {
        throw new RuntimeException('Missing Google OAuth configuration');
    }
}

return $config;

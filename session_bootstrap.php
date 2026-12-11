<?php
// Central session cookie policy. Production deployments must serve the app
// over HTTPS because the session cookie is marked Secure in production.
$appConfig = require __DIR__ . '/app_config.php';
$isProduction = $appConfig['APP_ENV'] === 'production';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isProduction,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

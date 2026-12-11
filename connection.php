<?php
/**
 * Shared MySQL connection.
 * Values come from host environment settings or an optional private_config.php
 * file for hosts that do not expose environment variables to PHP.
 */

$appConfig = require __DIR__ . '/app_config.php';
$appEnvironment = $appConfig['APP_ENV'];
$dbHost = $appConfig['DB_HOST'];
$dbPort = $appConfig['DB_PORT'];
$dbName = $appConfig['DB_NAME'];
$dbUser = $appConfig['DB_USER'];
$dbPassword = $appConfig['DB_PASSWORD'];

date_default_timezone_set($appConfig['APP_TIMEZONE']);
error_reporting(E_ALL);
ini_set('display_errors', $appEnvironment === 'production' ? '0' : '1');
ini_set('log_errors', '1');

if ($appEnvironment === 'production' && ($dbPassword === '' || $dbUser === 'root')) {
    error_log('Production database configuration is incomplete or uses the root account.');
    http_response_code(500);
    exit('Service temporarily unavailable.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$connect = @mysqli_connect($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);

if (!$connect) {
    error_log('Database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Service temporarily unavailable.');
}

if (!mysqli_set_charset($connect, 'utf8mb4')) {
    error_log('Unable to configure utf8mb4 database connection.');
    http_response_code(500);
    exit('Service temporarily unavailable.');
}

// Keep the legacy variable used by delivery_person scripts.
$conn = $connect;

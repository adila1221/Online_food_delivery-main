<?php
// Optional host-specific private settings. Keep real credentials in
// private_config.php; that file is denied by the site's Apache rules.
$privateConfigPath = __DIR__ . '/private_config.php';
$privateConfig = is_file($privateConfigPath) ? require $privateConfigPath : [];
if (!is_array($privateConfig)) {
    $privateConfig = [];
}

$readConfig = static function (string $name, $fallback = null) use ($privateConfig) {
    $environmentValue = getenv($name);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }
    return $privateConfig[$name] ?? $fallback;
};

return [
    'APP_ENV' => $readConfig('APP_ENV', 'development'),
    'APP_TIMEZONE' => $readConfig('APP_TIMEZONE', 'Africa/Addis_Ababa'),
    'DB_HOST' => $readConfig('DB_HOST', '127.0.0.1'),
    'DB_PORT' => (int) $readConfig('DB_PORT', 3306),
    'DB_NAME' => $readConfig('DB_NAME', 'Ella_delivery'),
    'DB_USER' => $readConfig('DB_USER', 'root'),
    'DB_PASSWORD' => $readConfig('DB_PASSWORD', ''),
];

<?php
declare(strict_types=1);

/**
 * RONGKORI Application Bootstrap Configuration
 * Loads .env without external Composer dependencies for cPanel compatibility.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', BASE_PATH . '/public');
}

if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', BASE_PATH . '/storage');
}

/**
 * Lightweight, safe .env file loader (zero dependencies).
 */
$envFile = BASE_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }

            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
            if (!array_key_exists($key, $_SERVER)) {
                $_SERVER[$key] = $val;
            }
            putenv("{$key}={$val}");
        }
    }
}

$envGet = static function (string $key, string $default = ''): string {
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return (string) $val;
};

$appEnv = strtolower($envGet('APP_ENV', 'production'));
$appDebug = filter_var($envGet('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

if ($appEnv === 'production' && !$appDebug) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', $appDebug ? '1' : '0');
    error_reporting(E_ALL);
}

$timezone = $envGet('APP_TIMEZONE', 'Asia/Dhaka');
date_default_timezone_set($timezone);

return [
    'name'             => $envGet('APP_NAME', 'RONGKORI'),
    'env'              => $appEnv,
    'debug'            => $appDebug,
    'url'              => rtrim($envGet('APP_URL', ''), '/'),
    'timezone'         => $timezone,
    'default_lang'     => in_array($envGet('APP_DEFAULT_LANG', 'bn'), ['bn', 'en'], true) ? $envGet('APP_DEFAULT_LANG', 'bn') : 'bn',
    'supported_langs'  => ['bn', 'en'],
    'session_name'     => $envGet('SESSION_NAME', 'rongkori_sess'),
    'session_lifetime' => (int) $envGet('SESSION_LIFETIME', '7200'),
    'max_upload_size'  => (int) $envGet('MAX_UPLOAD_SIZE', '2097152'),
];

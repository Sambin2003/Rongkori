<?php
declare(strict_types=1);

/**
 * RONGKORI Database Configuration
 * Reads credentials strictly from environment variables (.env).
 */

$envGet = static function (string $key, string $default = ''): string {
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return (string) $val;
};

return [
    'driver'    => 'mysql',
    'host'      => $envGet('DB_HOST', 'localhost'),
    'port'      => $envGet('DB_PORT', '3306'),
    'database'  => $envGet('DB_DATABASE', ''),
    'username'  => $envGet('DB_USERNAME', ''),
    'password'  => $envGet('DB_PASSWORD', ''),
    'charset'   => $envGet('DB_CHARSET', 'utf8mb4'),
    'collation' => 'utf8mb4_unicode_ci',
];

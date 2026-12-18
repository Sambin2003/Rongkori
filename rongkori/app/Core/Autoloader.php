<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PSR-4 compatible zero-dependency autoloader for the App\ namespace.
 */
final class Autoloader
{
    public static function register(string $appDir): void
    {
        $baseDir = rtrim($appDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        spl_autoload_register(static function (string $class) use ($baseDir): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

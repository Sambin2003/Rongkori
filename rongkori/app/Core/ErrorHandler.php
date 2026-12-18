<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Global Error & Exception Handler logging to storage/logs/app.log
 * without exposing sensitive details to customers in production.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug = false): void
    {
        self::$debug = $debug;

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $e): void {
            self::handleException($e);
        });
    }

    public static function log(string $message, string $level = 'ERROR'): void
    {
        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/app.log';
        $timestamp = date('Y-m-d H:i:s');
        $line = sprintf("[%s] [%s] %s%s", $timestamp, strtoupper($level), $message, PHP_EOL);
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }

    private static function handleException(Throwable $e): void
    {
        $logMsg = sprintf(
            '%s: %s in %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        self::log($logMsg, 'CRITICAL');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (self::$debug) {
            http_response_code(500);
            echo '<pre style="font-family:monospace;padding:20px;background:#fffbf5;color:#242424;border:1px solid #e89b8a;">';
            echo htmlspecialchars($logMsg . "\n\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
            echo '</pre>';
            return;
        }

        try {
            Response::abort(500);
        } catch (Throwable) {
            http_response_code(500);
            echo '<h1>500 - Internal Server Error</h1>';
        }
    }
}

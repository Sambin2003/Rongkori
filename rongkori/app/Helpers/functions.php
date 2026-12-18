<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Session;
use App\Services\SettingsService;

/**
 * Global Helper Functions for Views and Controllers.
 */

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('t')) {
    function t(string $key, array $replace = []): string
    {
        return Lang::get($key, $replace);
    }
}

if (!function_exists('current_lang')) {
    function current_lang(): string
    {
        return Lang::current();
    }
}

if (!function_exists('localized')) {
    function localized(array $row, string $fieldPrefix): string
    {
        $lang = Lang::current();
        $primaryKey = $fieldPrefix . '_' . $lang;
        $fallbackKey = $fieldPrefix . '_' . ($lang === 'bn' ? 'en' : 'bn');
        return (string) ($row[$primaryKey] ?? $row[$fallbackKey] ?? '');
    }
}

if (!function_exists('base_url_prefix')) {
    function base_url_prefix(): string
    {
        static $prefix = null;
        if ($prefix !== null) {
            return $prefix;
        }
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = rtrim(dirname($scriptName), '/');
        $prefix = ($dir === '.' || $dir === '') ? '' : $dir;
        return $prefix;
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($clean === '//') {
            $clean = '/';
        }
        return base_url_prefix() . $clean;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return base_url_prefix() . '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('money')) {
    function money(string|int|float $amount): string
    {
        $symbol = SettingsService::get('currency_symbol', '৳');
        $formatted = number_format((float) $amount, 0, '.', ',');
        return $symbol . ' ' . $formatted;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::getFlash($key, $default);
    }
}

if (!function_exists('setting')) {
    function setting(string $key, string $default = ''): string
    {
        return SettingsService::get($key, $default);
    }
}

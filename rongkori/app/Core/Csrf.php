<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CSRF Protection using cryptographically secure tokens and timing-safe comparison.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function verify(?string $submittedToken = null): bool
    {
        $expected = Session::get(self::SESSION_KEY);
        $actual = $submittedToken ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if (!is_string($expected) || !is_string($actual) || $expected === '' || $actual === '') {
            return false;
        }

        return hash_equals($expected, $actual);
    }

    public static function rotate(): void
    {
        Session::set(self::SESSION_KEY, bin2hex(random_bytes(32)));
    }
}

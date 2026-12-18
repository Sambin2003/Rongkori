<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Bilingual Language Engine (Bengali default + English).
 */
final class Lang
{
    private static string $current = 'bn';
    private static array $translations = [];
    private static array $fallbackTranslations = [];

    public static function init(string $defaultLang = 'bn'): void
    {
        $supported = ['bn', 'en'];
        $lang = in_array($defaultLang, $supported, true) ? $defaultLang : 'bn';

        if (isset($_GET['lang']) && in_array((string) $_GET['lang'], $supported, true)) {
            $lang = (string) $_GET['lang'];
            self::persist($lang);
        } elseif (Session::has('app_lang') && in_array((string) Session::get('app_lang'), $supported, true)) {
            $lang = (string) Session::get('app_lang');
        } elseif (isset($_COOKIE['rongkori_lang']) && in_array((string) $_COOKIE['rongkori_lang'], $supported, true)) {
            $lang = (string) $_COOKIE['rongkori_lang'];
            Session::set('app_lang', $lang);
        }

        self::$current = $lang;
        self::$translations = self::loadFile($lang);
        self::$fallbackTranslations = $lang === 'en' ? self::$translations : self::loadFile('en');
    }

    public static function switchTo(string $lang): void
    {
        if (!in_array($lang, ['bn', 'en'], true)) {
            return;
        }
        self::$current = $lang;
        self::persist($lang);
        self::$translations = self::loadFile($lang);
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function isBn(): bool
    {
        return self::$current === 'bn';
    }

    public static function get(string $key, array $replace = []): string
    {
        $value = self::resolveKey(self::$translations, $key);
        if ($value === null) {
            $value = self::resolveKey(self::$fallbackTranslations, $key);
        }
        if ($value === null) {
            return $key;
        }

        foreach ($replace as $placeholder => $replacement) {
            $value = str_replace(':' . $placeholder, (string) $replacement, $value);
        }

        return $value;
    }

    private static function persist(string $lang): void
    {
        Session::set('app_lang', $lang);
        setcookie('rongkori_lang', $lang, [
            'expires'  => time() + (86400 * 30),
            'path'     => '/',
            'secure'   => Request::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function loadFile(string $lang): array
    {
        $path = BASE_PATH . '/resources/lang/' . $lang . '.php';
        if (is_file($path)) {
            $data = require $path;
            return is_array($data) ? $data : [];
        }
        return [];
    }

    private static function resolveKey(array $array, string $key): ?string
    {
        if (isset($array[$key]) && is_string($array[$key])) {
            return $array[$key];
        }

        $segments = explode('.', $key);
        $current = $array;
        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return is_string($current) ? $current : null;
    }
}

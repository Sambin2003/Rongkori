<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Loads and caches configurable site_settings from MySQL with safe fallbacks.
 */
final class SettingsService
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = [
            'brand_name_bn'           => 'রংকরি',
            'brand_name_en'           => 'RONGKORI',
            'tagline_bn'              => 'রঙে রাঙাও তোমার কল্পনা',
            'tagline_en'              => 'Color Your Imagination',
            'default_language'        => 'bn',
            'currency_symbol'         => '৳',
            'contact_phone'           => '+880 1700-000000',
            'whatsapp_number'         => '+880 1700-000000',
            'contact_email'           => 'hello@rongkori.com',
            'business_address_bn'     => 'ধানমন্ডি, ঢাকা-১২০৫, বাংলাদেশ',
            'business_address_en'     => 'Dhanmondi, Dhaka-1205, Bangladesh',
            'shipping_inside_dhaka'   => '60.00',
            'shipping_outside_dhaka'  => '120.00',
            'free_shipping_threshold' => '1200.00',
            'promo_banner_active'     => '1',
            'promo_banner_bn'         => '১২০০ টাকার বেশি অর্ডারে সারা বাংলাদেশে ফ্রি ডেলিভারি!',
            'promo_banner_en'         => 'Free delivery all over Bangladesh on orders above ৳1,200!',
        ];

        try {
            $rows = Database::fetchAll('SELECT setting_key, setting_value FROM site_settings');
            foreach ($rows as $row) {
                $defaults[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (\Throwable) {
            // Gracefully use defaults if DB is not yet imported
        }

        self::$cache = $defaults;
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return (string) ($all[$key] ?? $default);
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }
}

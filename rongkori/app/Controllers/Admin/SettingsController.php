<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\SettingsService;
use App\Services\UploadService;

/**
 * Admin Site Settings Controller (Brand, Logo, Favicon, Payment, Shipping, Banners)
 */
final class SettingsController extends AdminBaseController
{
    private const TEXT_KEYS = [
        'brand_name_bn'                 => 'brand',
        'brand_name_en'                 => 'brand',
        'tagline_bn'                    => 'brand',
        'tagline_en'                    => 'brand',
        'default_language'              => 'localization',
        'currency_symbol'               => 'localization',
        'contact_phone'                 => 'contact',
        'whatsapp_number'               => 'contact',
        'contact_email'                 => 'contact',
        'business_address_bn'           => 'contact',
        'business_address_en'           => 'contact',
        'facebook_url'                  => 'social',
        'instagram_url'                 => 'social',
        'youtube_url'                   => 'social',
        'shipping_inside_dhaka'         => 'shipping',
        'shipping_outside_dhaka'        => 'shipping',
        'free_shipping_threshold'       => 'shipping',
        'estimated_delivery_dhaka_bn'   => 'shipping',
        'estimated_delivery_dhaka_en'   => 'shipping',
        'estimated_delivery_outside_bn' => 'shipping',
        'estimated_delivery_outside_en' => 'shipping',
        'bkash_number'                  => 'payment',
        'bkash_instructions_bn'         => 'payment',
        'bkash_instructions_en'         => 'payment',
        'nagad_number'                  => 'payment',
        'nagad_instructions_bn'         => 'payment',
        'nagad_instructions_en'         => 'payment',
        'bank_details_bn'               => 'payment',
        'bank_details_en'               => 'payment',
        'promo_banner_bn'               => 'banner',
        'promo_banner_en'               => 'banner',
        'footer_about_bn'               => 'footer',
        'footer_about_en'               => 'footer',
    ];

    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');

        $this->renderAdmin('admin/settings/index', [
            'pageTitle' => Lang::get('admin.settings'),
            'activeNav' => 'settings',
            'cfg'       => SettingsService::all(),
        ]);
    }

    public function update(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_all');

        Database::beginTransaction();
        try {
            foreach (self::TEXT_KEYS as $key => $group) {
                $val = trim((string) $request->post($key, ''));
                if (in_array($key, ['shipping_inside_dhaka', 'shipping_outside_dhaka', 'free_shipping_threshold'], true)) {
                    $val = number_format(max(0, (float) $val), 2, '.', '');
                }
                if ($key === 'default_language' && !in_array($val, ['bn', 'en'], true)) {
                    $val = 'bn';
                }
                $this->upsertSetting($key, $val, $group);
            }

            $promoActive = $request->post('promo_banner_active') ? '1' : '0';
            $this->upsertSetting('promo_banner_active', $promoActive, 'banner');

            foreach (['site_logo', 'site_favicon'] as $mediaKey) {
                if (!empty($_FILES[$mediaKey]) && $_FILES[$mediaKey]['error'] !== UPLOAD_ERR_NO_FILE) {
                    $up = UploadService::uploadPublicImage($_FILES[$mediaKey], 'brand');
                    if (!$up['ok']) {
                        Database::rollBack();
                        Session::flash('error', Lang::get('admin.upload_invalid'));
                        Response::redirect('/admin/settings');
                    }
                    $oldPath = SettingsService::get($mediaKey, '');
                    UploadService::deletePublicFile($oldPath);
                    $this->upsertSetting($mediaKey, $up['path'], 'brand');
                }
            }

            Database::commit();
            SettingsService::clearCache();
            Session::flash('success', Lang::get('admin.saved_ok'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/settings');
    }

    private function upsertSetting(string $key, string $value, string $group): void
    {
        Database::execute(
            'INSERT INTO site_settings (setting_key, setting_value, setting_group)
             VALUES (:k, :v, :g)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)',
            ['k' => $key, 'v' => $value, 'g' => $group]
        );
    }
}

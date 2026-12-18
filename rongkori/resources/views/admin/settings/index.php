<?php
declare(strict_types=1);
?>
<form action="<?= e(url('/admin/settings')) ?>" method="post" enctype="multipart/form-data" class="admin-form">
    <?= csrf_field() ?>

    <div class="admin-card">
        <h2>Brand &amp; Localization</h2>
        <div class="form-grid-2">
            <div class="form-group"><label>Brand Name (BN)</label><input type="text" name="brand_name_bn" value="<?= e($cfg['brand_name_bn'] ?? '') ?>"></div>
            <div class="form-group"><label>Brand Name (EN)</label><input type="text" name="brand_name_en" value="<?= e($cfg['brand_name_en'] ?? '') ?>"></div>
            <div class="form-group"><label>Tagline (BN)</label><input type="text" name="tagline_bn" value="<?= e($cfg['tagline_bn'] ?? '') ?>"></div>
            <div class="form-group"><label>Tagline (EN)</label><input type="text" name="tagline_en" value="<?= e($cfg['tagline_en'] ?? '') ?>"></div>
            <div class="form-group">
                <label>Default Language</label>
                <select name="default_language">
                    <option value="bn" <?= ($cfg['default_language'] ?? 'bn') === 'bn' ? 'selected' : '' ?>>Bengali (বাংলা)</option>
                    <option value="en" <?= ($cfg['default_language'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                </select>
            </div>
            <div class="form-group"><label>Currency Symbol</label><input type="text" name="currency_symbol" value="<?= e($cfg['currency_symbol'] ?? '৳') ?>"></div>
            <div class="form-group">
                <label>Logo Upload (PNG/WEBP/JPG)</label>
                <input type="file" name="site_logo" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($cfg['site_logo'])): ?><img src="<?= e(url($cfg['site_logo'])) ?>" alt="" class="preview-thumb-lg"><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Favicon Upload (PNG/WEBP)</label>
                <input type="file" name="site_favicon" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($cfg['site_favicon'])): ?><img src="<?= e(url($cfg['site_favicon'])) ?>" alt="" class="preview-thumb-sm"><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <h2>Contact &amp; Social Media</h2>
        <div class="form-grid-3">
            <div class="form-group"><label>Contact Phone</label><input type="text" name="contact_phone" value="<?= e($cfg['contact_phone'] ?? '') ?>"></div>
            <div class="form-group"><label>WhatsApp Number</label><input type="text" name="whatsapp_number" value="<?= e($cfg['whatsapp_number'] ?? '') ?>"></div>
            <div class="form-group"><label>Contact Email</label><input type="email" name="contact_email" value="<?= e($cfg['contact_email'] ?? '') ?>"></div>
        </div>
        <div class="form-grid-2">
            <div class="form-group"><label>Business Address (BN)</label><input type="text" name="business_address_bn" value="<?= e($cfg['business_address_bn'] ?? '') ?>"></div>
            <div class="form-group"><label>Business Address (EN)</label><input type="text" name="business_address_en" value="<?= e($cfg['business_address_en'] ?? '') ?>"></div>
        </div>
        <div class="form-grid-3">
            <div class="form-group"><label>Facebook URL</label><input type="url" name="facebook_url" value="<?= e($cfg['facebook_url'] ?? '') ?>"></div>
            <div class="form-group"><label>Instagram URL</label><input type="url" name="instagram_url" value="<?= e($cfg['instagram_url'] ?? '') ?>"></div>
            <div class="form-group"><label>YouTube URL</label><input type="url" name="youtube_url" value="<?= e($cfg['youtube_url'] ?? '') ?>"></div>
        </div>
    </div>

    <div class="admin-card">
        <h2>Shipping Charges &amp; Delivery Time</h2>
        <div class="form-grid-3">
            <div class="form-group"><label>Inside Dhaka Charge (৳)</label><input type="number" step="0.01" name="shipping_inside_dhaka" value="<?= e($cfg['shipping_inside_dhaka'] ?? '60.00') ?>"></div>
            <div class="form-group"><label>Outside Dhaka Charge (৳)</label><input type="number" step="0.01" name="shipping_outside_dhaka" value="<?= e($cfg['shipping_outside_dhaka'] ?? '120.00') ?>"></div>
            <div class="form-group"><label>Free Shipping Threshold (৳)</label><input type="number" step="0.01" name="free_shipping_threshold" value="<?= e($cfg['free_shipping_threshold'] ?? '1200.00') ?>"></div>
        </div>
        <div class="form-grid-2">
            <div class="form-group"><label>Est. Delivery Dhaka (BN)</label><input type="text" name="estimated_delivery_dhaka_bn" value="<?= e($cfg['estimated_delivery_dhaka_bn'] ?? '') ?>"></div>
            <div class="form-group"><label>Est. Delivery Dhaka (EN)</label><input type="text" name="estimated_delivery_dhaka_en" value="<?= e($cfg['estimated_delivery_dhaka_en'] ?? '') ?>"></div>
            <div class="form-group"><label>Est. Delivery Outside Dhaka (BN)</label><input type="text" name="estimated_delivery_outside_bn" value="<?= e($cfg['estimated_delivery_outside_bn'] ?? '') ?>"></div>
            <div class="form-group"><label>Est. Delivery Outside Dhaka (EN)</label><input type="text" name="estimated_delivery_outside_en" value="<?= e($cfg['estimated_delivery_outside_en'] ?? '') ?>"></div>
        </div>
    </div>

    <div class="admin-card">
        <h2>Manual Payment Numbers &amp; Instructions</h2>
        <div class="form-grid-2">
            <div class="form-group"><label>bKash Number</label><input type="text" name="bkash_number" value="<?= e($cfg['bkash_number'] ?? '') ?>"></div>
            <div class="form-group"><label>Nagad Number</label><input type="text" name="nagad_number" value="<?= e($cfg['nagad_number'] ?? '') ?>"></div>
            <div class="form-group"><label>bKash Instructions (BN)</label><textarea name="bkash_instructions_bn" rows="2"><?= e($cfg['bkash_instructions_bn'] ?? '') ?></textarea></div>
            <div class="form-group"><label>bKash Instructions (EN)</label><textarea name="bkash_instructions_en" rows="2"><?= e($cfg['bkash_instructions_en'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Nagad Instructions (BN)</label><textarea name="nagad_instructions_bn" rows="2"><?= e($cfg['nagad_instructions_bn'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Nagad Instructions (EN)</label><textarea name="nagad_instructions_en" rows="2"><?= e($cfg['nagad_instructions_en'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Bank Details (BN)</label><textarea name="bank_details_bn" rows="2"><?= e($cfg['bank_details_bn'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Bank Details (EN)</label><textarea name="bank_details_en" rows="2"><?= e($cfg['bank_details_en'] ?? '') ?></textarea></div>
        </div>
    </div>

    <div class="admin-card">
        <h2>Promo Banner &amp; Footer</h2>
        <div class="checkbox-row">
            <label><input type="checkbox" name="promo_banner_active" value="1" <?= ($cfg['promo_banner_active'] ?? '1') === '1' ? 'checked' : '' ?>> Show Top Promo Banner</label>
        </div>
        <div class="form-grid-2">
            <div class="form-group"><label>Promo Banner Text (BN)</label><input type="text" name="promo_banner_bn" value="<?= e($cfg['promo_banner_bn'] ?? '') ?>"></div>
            <div class="form-group"><label>Promo Banner Text (EN)</label><input type="text" name="promo_banner_en" value="<?= e($cfg['promo_banner_en'] ?? '') ?>"></div>
            <div class="form-group"><label>Footer About (BN)</label><textarea name="footer_about_bn" rows="2"><?= e($cfg['footer_about_bn'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Footer About (EN)</label><textarea name="footer_about_en" rows="2"><?= e($cfg['footer_about_en'] ?? '') ?></textarea></div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary"><?= e(t('admin.save')) ?></button>
</form>

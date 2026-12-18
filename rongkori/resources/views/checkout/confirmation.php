<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>

<section class="section">
    <div class="container confirm-container">
        <div class="confirm-hero-card">
            <div class="confirm-icon-wrap">
                <i data-lucide="check-circle-2" class="icon-lg"></i>
            </div>
            <h1><?= e(t('checkout.confirm_heading')) ?></h1>
            <p><?= e(t('checkout.confirm_sub')) ?></p>

            <div class="confirm-badges">
                <div class="confirm-badge-item">
                    <span><?= e(t('tracking.order_number')) ?></span>
                    <strong><?= e($order['order_number']) ?></strong>
                </div>
                <div class="confirm-badge-item">
                    <span><?= e(t('checkout.tracking_token_label')) ?></span>
                    <code><?= e($order['tracking_token']) ?></code>
                </div>
            </div>
        </div>

        <div class="confirm-grid">
            <div class="checkout-card">
                <h2><?= e(t('checkout.ordered_items')) ?></h2>
                <ul class="checkout-items-list">
                    <?php foreach ($items as $item): ?>
                        <li>
                            <span>
                                <?= e($lang === 'bn' ? $item['product_title_bn'] : $item['product_title_en']) ?>
                                &times; <?= e((string) $item['quantity']) ?>
                            </span>
                            <strong><?= e(money($item['line_total'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <dl class="summary-rows">
                    <div><dt><?= e(t('cart.items_subtotal')) ?></dt><dd><?= e(money($order['subtotal'])) ?></dd></div>
                    <?php if ((float) $order['discount_amount'] > 0): ?>
                        <div class="discount-row"><dt><?= e(t('cart.discount')) ?></dt><dd>- <?= e(money($order['discount_amount'])) ?></dd></div>
                    <?php endif; ?>
                    <div><dt><?= e(t('cart.estimated_shipping')) ?></dt><dd><?= e(money($order['shipping_charge'])) ?></dd></div>
                    <div class="summary-total"><dt><?= e(t('cart.total')) ?></dt><dd><?= e(money($order['total_amount'])) ?></dd></div>
                </dl>
            </div>

            <div class="checkout-card">
                <h2><?= e(t('checkout.delivery_payment_info')) ?></h2>
                <dl class="confirm-meta-list">
                    <div><dt><?= e(t('checkout.full_name')) ?></dt><dd><?= e($order['customer_name']) ?></dd></div>
                    <div><dt><?= e(t('checkout.mobile')) ?></dt><dd><?= e($order['customer_mobile']) ?></dd></div>
                    <div><dt><?= e(t('checkout.full_address')) ?></dt><dd><?= e($order['delivery_address']) ?>, <?= e($order['upazila_thana']) ?>, <?= e($order['district']) ?>, <?= e($order['division']) ?></dd></div>
                    <div><dt><?= e(t('checkout.payment_method')) ?></dt><dd><?= e(t('checkout.' . $order['payment_method'])) ?></dd></div>
                    <div><dt><?= e(t('checkout.payment_status_label')) ?></dt><dd><span class="status-tag"><?= e(t('payment_status.' . $order['payment_status'])) ?></span></dd></div>
                    <div><dt><?= e(t('checkout.order_status_label')) ?></dt><dd><span class="status-tag status-stock"><?= e(t('order_status.' . $order['order_status'])) ?></span></dd></div>
                </dl>

                <div class="hero-actions mt-md">
                    <a href="<?= e(url('/track-order?order_number=' . urlencode($order['order_number']) . '&verifier=' . urlencode($order['tracking_token']))) ?>" class="btn btn-primary">
                        <?= e(t('hero.cta_track')) ?>
                    </a>
                    <a href="<?= e(url('/shop')) ?>" class="btn btn-outline">
                        <?= e(t('cart.continue_shopping')) ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

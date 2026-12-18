<?php
declare(strict_types=1);

$items = $summary['items'] ?? [];
$zone = $summary['delivery_zone'] ?? 'dhaka';
$netSubtotal = max(0.00, (float) ($summary['subtotal'] ?? 0) - (float) ($summary['discount'] ?? 0));
$freeThreshold = (float) ($summary['free_threshold'] ?? 1200);
$remainingForFree = max(0.00, $freeThreshold - $netSubtotal);
?>

<section class="page-banner">
    <div class="container">
        <h1><?= e(t('cart.title')) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (empty($items)): ?>
            <div class="empty-state-card">
                <i data-lucide="shopping-bag" class="icon-lg"></i>
                <h2><?= e(t('cart.empty_title')) ?></h2>
                <p><?= e(t('cart.empty_text')) ?></p>
                <a href="<?= e(url('/shop')) ?>" class="btn btn-primary"><?= e(t('cart.continue_shopping')) ?></a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items-col">
                    <div class="cart-table-wrap">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th><?= e(t('cart.product')) ?></th>
                                    <th><?= e(t('cart.price')) ?></th>
                                    <th><?= e(t('cart.qty')) ?></th>
                                    <th><?= e(t('cart.subtotal')) ?></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $entry): ?>
                                    <?php $book = $entry['product']; ?>
                                    <tr>
                                        <td>
                                            <div class="cart-book-cell">
                                                <a href="<?= e(url('/product/' . $book['slug'])) ?>" class="cart-book-title">
                                                    <?= e(localized($book, 'title')) ?>
                                                </a>
                                                <span class="cart-book-meta">
                                                    <?= e($book['sku']) ?> •
                                                    <?= e($book['fulfillment_type'] === 'pod' ? t('home.pod_badge') : t('home.in_stock')) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td><?= e(money($entry['unit_price'])) ?></td>
                                        <td>
                                            <form action="<?= e(url('/cart/update')) ?>" method="post" class="cart-qty-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= e((string) $book['id']) ?>">
                                                <input type="number" name="quantity" value="<?= e((string) $entry['quantity']) ?>" min="1" max="<?= e((string) $entry['available_stock']) ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('cart.update')) ?></button>
                                            </form>
                                        </td>
                                        <td><strong><?= e(money($entry['line_total'])) ?></strong></td>
                                        <td>
                                            <form action="<?= e(url('/cart/remove')) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= e((string) $book['id']) ?>">
                                                <button type="submit" class="btn-icon-danger" title="<?= e(t('cart.remove')) ?>" aria-label="<?= e(t('cart.remove')) ?>">
                                                    <i data-lucide="trash-2" class="icon-sm"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="cart-actions-row">
                        <a href="<?= e(url('/shop')) ?>" class="btn btn-outline">
                            <i data-lucide="arrow-left" class="icon-sm"></i>
                            <span><?= e(t('cart.continue_shopping')) ?></span>
                        </a>

                        <form action="<?= e(url('/cart/coupon')) ?>" method="post" class="coupon-form">
                            <?= csrf_field() ?>
                            <?php if (!empty($summary['coupon_code'])): ?>
                                <span class="coupon-active-tag"><?= e($summary['coupon_code']) ?></span>
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('cart.remove_coupon')) ?></button>
                            <?php else: ?>
                                <input type="hidden" name="action" value="apply">
                                <input type="text" name="coupon_code" placeholder="<?= e(t('cart.coupon_placeholder')) ?>" aria-label="<?= e(t('cart.coupon_label')) ?>">
                                <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('cart.apply_coupon')) ?></button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <aside class="summary-card">
                    <h2><?= e(t('cart.summary_title')) ?></h2>

                    <div class="zone-toggle">
                        <a href="<?= e(url('/cart?zone=dhaka')) ?>" class="zone-pill <?= $zone === 'dhaka' ? 'active' : '' ?>">
                            <?= e(t('cart.zone_dhaka')) ?> (<?= e(money($summary['inside_dhaka'] ?? 60)) ?>)
                        </a>
                        <a href="<?= e(url('/cart?zone=outside_dhaka')) ?>" class="zone-pill <?= $zone === 'outside_dhaka' ? 'active' : '' ?>">
                            <?= e(t('cart.zone_outside')) ?> (<?= e(money($summary['outside_dhaka'] ?? 120)) ?>)
                        </a>
                    </div>

                    <?php if ($freeThreshold > 0 && !$summary['free_shipping']): ?>
                        <p class="free-ship-hint">
                            <i data-lucide="truck" class="icon-sm"></i>
                            <span><?= e(t('cart.free_ship_hint', ['amount' => money($remainingForFree)])) ?></span>
                        </p>
                    <?php endif; ?>

                    <dl class="summary-rows">
                        <div>
                            <dt><?= e(t('cart.items_subtotal')) ?></dt>
                            <dd><?= e(money($summary['subtotal'])) ?></dd>
                        </div>
                        <?php if ((float) $summary['discount'] > 0): ?>
                            <div class="discount-row">
                                <dt><?= e(t('cart.discount')) ?> (<?= e((string) $summary['coupon_code']) ?>)</dt>
                                <dd>- <?= e(money($summary['discount'])) ?></dd>
                            </div>
                        <?php endif; ?>
                        <div>
                            <dt><?= e(t('cart.estimated_shipping')) ?></dt>
                            <dd><?= $summary['free_shipping'] ? e(t('cart.free_shipping')) : e(money($summary['shipping'])) ?></dd>
                        </div>
                        <div class="summary-total">
                            <dt><?= e(t('cart.total')) ?></dt>
                            <dd><?= e(money($summary['total'])) ?></dd>
                        </div>
                    </dl>

                    <a href="<?= e(url('/checkout')) ?>" class="btn btn-primary btn-lg btn-full">
                        <span><?= e(t('cart.proceed_checkout')) ?></span>
                        <i data-lucide="arrow-right" class="icon-sm"></i>
                    </a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

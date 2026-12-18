<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
$steps = $hasPod
    ? ['placed', 'processing', 'printing', 'quality_check', 'packed', 'shipped', 'delivered']
    : ['placed', 'processing', 'packed', 'shipped', 'delivered'];
?>

<section class="page-banner">
    <div class="container">
        <h1><?= e(t('tracking.title')) ?></h1>
        <p><?= e(t('tracking.subtitle')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container tracking-container">
        <form action="<?= e(url('/track-order')) ?>" method="get" class="tracking-card">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="trkOrderNo"><?= e(t('tracking.order_number')) ?></label>
                    <input type="text" id="trkOrderNo" name="order_number" value="<?= e($orderNumber ?? '') ?>" placeholder="RK-2612-XXXXXX" required>
                </div>
                <div class="form-group">
                    <label for="trkVerifier"><?= e(t('tracking.mobile_or_token')) ?></label>
                    <input type="text" id="trkVerifier" name="verifier" value="<?= e($verifier ?? '') ?>" placeholder="017XXXXXXXX" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i data-lucide="package-search" class="icon-sm"></i>
                <span><?= e(t('tracking.track_btn')) ?></span>
            </button>
        </form>

        <?php if (!empty($searched) && $order === null): ?>
            <div class="alert alert-error mt-md">
                <span><?= e(t('tracking.not_found')) ?></span>
            </div>
        <?php elseif ($order !== null): ?>
            <?php
            $currentIndex = array_search($order['order_status'], $steps, true);
            $isCancelled = $order['order_status'] === 'cancelled';
            ?>
            <div class="tracking-result-card mt-md">
                <div class="tracking-result-header">
                    <div>
                        <small class="muted-text"><?= e(t('tracking.order_number')) ?></small>
                        <h2>#<?= e($order['order_number']) ?></h2>
                        <small class="muted-text"><?= e($order['created_at']) ?> • <?= e($order['district']) ?>, <?= e($order['division']) ?></small>
                    </div>
                    <div class="tracking-status-badges">
                        <span class="status-tag <?= $isCancelled ? 'status-out' : 'status-stock' ?>">
                            <?= e(t('order_status.' . $order['order_status'])) ?>
                        </span>
                        <span class="status-tag">
                            <?= e(t('payment_status.' . $order['payment_status'])) ?>
                        </span>
                    </div>
                </div>

                <?php if (!$isCancelled): ?>
                    <ol class="tracking-stepper" aria-label="Order Progress">
                        <?php foreach ($steps as $idx => $stKey): ?>
                            <?php
                            $done = ($currentIndex !== false && $idx <= $currentIndex);
                            $active = ($currentIndex !== false && $idx === $currentIndex);
                            ?>
                            <li class="stepper-step <?= $done ? 'done' : '' ?> <?= $active ? 'active' : '' ?>">
                                <span class="stepper-dot"></span>
                                <span class="stepper-label"><?= e(t('order_status.' . $stKey)) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <?php if (!empty($shipments)): ?>
                    <div class="tracking-shipment-box">
                        <h3><?= e(t('tracking.courier_info')) ?></h3>
                        <?php foreach ($shipments as $sh): ?>
                            <div class="shipment-row">
                                <div>
                                    <strong><?= e($sh['courier_name']) ?></strong>
                                    <span class="badge-chip"><?= e(t('delivery_status.' . $sh['delivery_status'])) ?></span>
                                    <?php if (!empty($sh['tracking_number'])): ?>
                                        <div><small><?= e(t('tracking.consignment_no')) ?>: <code><?= e($sh['tracking_number']) ?></code></small></div>
                                    <?php endif; ?>
                                    <?php if (!empty($sh['delivery_notes'])): ?>
                                        <div><small class="muted-text"><?= e($sh['delivery_notes']) ?></small></div>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($sh['tracking_url'])): ?>
                                    <a href="<?= e($sh['tracking_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                                        <i data-lucide="external-link" class="icon-sm"></i>
                                        <span><?= e(t('tracking.live_courier_link')) ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="tracking-grid">
                    <div>
                        <h3><?= e(t('checkout.ordered_items')) ?></h3>
                        <ul class="checkout-items-list">
                            <?php foreach ($items as $it): ?>
                                <li>
                                    <span>
                                        <?= e($lang === 'bn' ? $it['product_title_bn'] : $it['product_title_en']) ?>
                                        &times; <?= e((string) $it['quantity']) ?>
                                        <?php if ($it['fulfillment_type'] === 'pod'): ?>
                                            <small class="status-tag status-pod"><?= e(t('home.pod_badge')) ?></small>
                                        <?php endif; ?>
                                    </span>
                                    <strong><?= e(t('task_status.' . ($it['task_status'] ?? 'pending'))) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="tracking-total-line">
                            <span><?= e(t('cart.total')) ?>:</span>
                            <strong><?= e(money($order['total_amount'])) ?></strong>
                        </p>
                    </div>

                    <div>
                        <h3><?= e(t('tracking.timeline_title')) ?></h3>
                        <ul class="public-timeline">
                            <?php foreach ($history as $h): ?>
                                <li>
                                    <strong><?= e(t('order_status.' . $h['status'])) ?></strong>
                                    <?php if (!empty($h['note'])): ?>
                                        <span><?= e($h['note']) ?></span>
                                    <?php endif; ?>
                                    <small class="muted-text"><?= e($h['created_at']) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

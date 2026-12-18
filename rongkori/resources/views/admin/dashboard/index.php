<?php
declare(strict_types=1);
$ov = $overview;
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_total_orders')) ?></span>
        <strong><?= e((string) $ov['total_orders']) ?></strong>
    </div>
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_today_orders')) ?></span>
        <strong><?= e((string) $ov['today_orders']) ?></strong>
    </div>
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_pending_orders')) ?></span>
        <strong><?= e((string) $ov['pending_orders']) ?></strong>
    </div>
    <div class="kpi-card accent-amber">
        <span><?= e(t('admin.kpi_total_revenue')) ?></span>
        <strong><?= e(money($ov['total_revenue'])) ?></strong>
    </div>
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_monthly_revenue')) ?></span>
        <strong><?= e(money($ov['monthly_revenue'])) ?></strong>
    </div>
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_total_products')) ?></span>
        <strong><?= e((string) $ov['total_products']) ?></strong>
    </div>
    <div class="kpi-card <?= $ov['low_stock_count'] > 0 ? 'accent-coral' : '' ?>">
        <span><?= e(t('admin.kpi_low_stock')) ?></span>
        <strong><?= e((string) $ov['low_stock_count']) ?></strong>
    </div>
    <div class="kpi-card <?= $ov['out_of_stock_count'] > 0 ? 'accent-coral' : '' ?>">
        <span><?= e(t('admin.kpi_out_of_stock')) ?></span>
        <strong><?= e((string) $ov['out_of_stock_count']) ?></strong>
    </div>
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_pending_payments')) ?></span>
        <strong><?= e((string) $ov['pending_verifications']) ?></strong>
    </div>
    <div class="kpi-card">
        <span><?= e(t('admin.kpi_pending_pod')) ?></span>
        <strong><?= e((string) $ov['pending_pod_tasks']) ?></strong>
    </div>
</div>

<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.recent_orders')) ?></h2>
        <div class="quick-links-row">
            <a href="<?= e(url('/admin/payments')) ?>" class="btn btn-primary btn-sm"><?= e(t('admin.payments')) ?> (<?= e((string) $ov['pending_verifications']) ?>)</a>
            <a href="<?= e(url('/admin/fulfillment')) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.fulfillment')) ?> (<?= e((string) $ov['pending_pod_tasks']) ?>)</a>
            <a href="<?= e(url('/admin/couriers')) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.couriers')) ?></a>
            <a href="<?= e(url('/admin/products/create')) ?>" class="btn btn-secondary btn-sm">+ <?= e(t('admin.add_product')) ?></a>
        </div>
    </div>

    <?php if (empty($ov['recent_orders'])): ?>
        <p class="muted-text"><?= e(t('admin.no_orders_yet')) ?></p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Mobile</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ov['recent_orders'] as $ord): ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/orders/' . $ord['id'])) ?>"><strong><?= e($ord['order_number']) ?></strong></a></td>
                            <td><?= e($ord['customer_name']) ?></td>
                            <td><?= e($ord['customer_mobile']) ?></td>
                            <td><?= e(money($ord['total_amount'])) ?></td>
                            <td><span class="badge"><?= e(t('payment_status.' . $ord['payment_status'])) ?></span></td>
                            <td><span class="badge"><?= e(t('order_status.' . $ord['order_status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

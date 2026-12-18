<?php
declare(strict_types=1);
$f = $filters;
?>

<div class="admin-card">
    <form action="<?= e(url('/admin/orders')) ?>" method="get" class="filter-bar-grid">
        <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Order #, Name, or Mobile...">
        <select name="order_status">
            <option value="">All Order Statuses</option>
            <?php foreach (['placed','processing','printing','quality_check','packed','shipped','delivered','cancelled'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $f['orderStatus'] === $st ? 'selected' : '' ?>><?= e(t('order_status.' . $st)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="payment_status">
            <option value="">All Payment Statuses</option>
            <?php foreach (['unpaid','pending_verification','paid','rejected','refunded'] as $ps): ?>
                <option value="<?= e($ps) ?>" <?= $f['paymentStatus'] === $ps ? 'selected' : '' ?>><?= e(t('payment_status.' . $ps)) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date_from" value="<?= e($f['dateFrom']) ?>" title="From">
        <input type="date" name="date_to" value="<?= e($f['dateTo']) ?>" title="To">
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('shop.apply_filters')) ?></button>
    </form>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>District</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Order Status</th>
                    <th>Date</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="muted-text"><?= e(t('admin.no_orders_yet')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td>
                                <strong><?= e($ord['order_number']) ?></strong>
                                <?php if ((int) $ord['pod_count'] > 0): ?>
                                    <span class="badge badge-amber">POD</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= e($ord['customer_name']) ?></div>
                                <small class="muted-text"><?= e($ord['customer_mobile']) ?></small>
                            </td>
                            <td><?= e($ord['district']) ?></td>
                            <td><strong><?= e(money($ord['total_amount'])) ?></strong></td>
                            <td>
                                <span class="badge <?= $ord['payment_status'] === 'paid' ? 'badge-sage' : ($ord['payment_status'] === 'pending_verification' ? 'badge-amber' : 'badge-coral') ?>">
                                    <?= e(t('payment_status.' . $ord['payment_status'])) ?>
                                </span>
                                <div><small class="muted-text"><?= e($ord['payment_method']) ?></small></div>
                            </td>
                            <td><span class="badge"><?= e(t('order_status.' . $ord['order_status'])) ?></span></td>
                            <td><small><?= e($ord['created_at']) ?></small></td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/admin/orders/' . $ord['id'])) ?>" class="btn btn-primary btn-sm"><?= e(t('home.view_details')) ?></a>
                                <a href="<?= e(url('/admin/orders/' . $ord['id'] . '/invoice')) ?>" target="_blank" class="btn btn-secondary btn-sm">Invoice</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

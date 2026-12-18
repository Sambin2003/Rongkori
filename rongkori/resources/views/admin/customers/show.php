<?php
declare(strict_types=1);
?>
<div class="card-header-row">
    <a href="<?= e(url('/admin/customers')) ?>" class="btn btn-secondary btn-sm">&larr; <?= e(t('admin.customers')) ?></a>
</div>

<div class="admin-detail-grid">
    <div class="admin-card">
        <h2><?= e($customer['full_name']) ?></h2>
        <p>Mobile: <strong><?= e($customer['mobile']) ?></strong></p>
        <p>Email: <?= e($customer['email'] ?: '—') ?></p>
        <p>Total Orders: <strong><?= e((string) $customer['total_orders']) ?></strong> | Total Spent: <strong><?= e(money($customer['total_spent'])) ?></strong></p>

        <h3>Saved Delivery Addresses</h3>
        <?php foreach ($addresses as $addr): ?>
            <p class="muted-text">&bull; <?= e($addr['full_address']) ?>, <?= e($addr['upazila_thana']) ?>, <?= e($addr['district']) ?>, <?= e($addr['division']) ?></p>
        <?php endforeach; ?>
    </div>

    <div class="admin-card">
        <h2>Order History</h2>
        <div class="table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/orders/' . $ord['id'])) ?>"><strong><?= e($ord['order_number']) ?></strong></a></td>
                            <td><?= e(money($ord['total_amount'])) ?></td>
                            <td><?= e(t('payment_status.' . $ord['payment_status'])) ?></td>
                            <td><?= e(t('order_status.' . $ord['order_status'])) ?></td>
                            <td><small><?= e($ord['created_at']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

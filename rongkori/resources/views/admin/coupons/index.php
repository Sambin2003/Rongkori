<?php
declare(strict_types=1);
?>
<div class="admin-card">
    <h2>Create New Coupon</h2>
    <form action="<?= e(url('/admin/coupons')) ?>" method="post" class="admin-form">
        <?= csrf_field() ?>
        <div class="form-grid-4">
            <div class="form-group">
                <label>Coupon Code *</label>
                <input type="text" name="code" required placeholder="EID20" maxlength="40">
            </div>
            <div class="form-group">
                <label>Discount Type</label>
                <select name="discount_type">
                    <option value="fixed">Fixed (৳)</option>
                    <option value="percentage">Percentage (%)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Discount Value *</label>
                <input type="number" name="discount_value" step="0.01" min="1" required>
            </div>
            <div class="form-group">
                <label>Min Order Amount (৳)</label>
                <input type="number" name="min_order_amount" step="0.01" min="0" value="0">
            </div>
        </div>
        <div class="form-grid-4">
            <div class="form-group">
                <label>Max Discount Cap (৳)</label>
                <input type="number" name="max_discount_amount" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label>Total Usage Limit</label>
                <input type="number" name="usage_limit" min="1">
            </div>
            <div class="form-group">
                <label>Per-Customer Limit</label>
                <input type="number" name="per_customer_limit" min="1" value="1">
            </div>
            <div class="form-group">
                <label>Expiry Date</label>
                <input type="date" name="expires_at">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Add Coupon</button>
    </form>
</div>

<div class="admin-card">
    <h2>All Coupons</h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Discount</th>
                    <th>Min Order</th>
                    <th>Used</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $cp): ?>
                    <tr>
                        <td><code><?= e($cp['code']) ?></code></td>
                        <td><?= $cp['discount_type'] === 'percentage' ? e($cp['discount_value']) . '%' : e(money($cp['discount_value'])) ?></td>
                        <td><?= e(money($cp['min_order_amount'])) ?></td>
                        <td><?= e((string) $cp['times_used']) ?><?= $cp['usage_limit'] ? ' / ' . e((string) $cp['usage_limit']) : '' ?></td>
                        <td><?= e($cp['expires_at'] ?: 'Never') ?></td>
                        <td><span class="badge <?= $cp['is_active'] ? 'badge-sage' : 'badge-coral' ?>"><?= $cp['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td class="actions-cell">
                            <form action="<?= e(url('/admin/coupons/' . $cp['id'] . '/toggle')) ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-secondary btn-sm">Toggle</button>
                            </form>
                            <form action="<?= e(url('/admin/coupons/' . $cp['id'] . '/delete')) ?>" method="post" onsubmit="return confirm('Delete coupon?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-sm"><?= e(t('admin.delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

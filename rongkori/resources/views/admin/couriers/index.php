<?php
declare(strict_types=1);
use App\Services\FulfillmentService;
?>

<div class="admin-card">
    <h2><?= e(t('admin.add_courier')) ?></h2>
    <form action="<?= e(url('/admin/couriers')) ?>" method="post" class="admin-form">
        <?= csrf_field() ?>
        <div class="form-grid-3">
            <div class="form-group">
                <label>Courier Name *</label>
                <input type="text" name="name" required maxlength="120" placeholder="Steadfast Courier">
            </div>
            <div class="form-group">
                <label>Tracking URL Template</label>
                <input type="url" name="tracking_url_template" maxlength="255" placeholder="https://steadfast.com.bd/t/{tracking_number}">
            </div>
            <div class="form-group">
                <label>Support Contact</label>
                <input type="text" name="contact_number" maxlength="30" placeholder="09678-045045">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('admin.save')) ?></button>
    </form>
</div>

<div class="admin-card">
    <h2><?= e(t('admin.couriers')) ?></h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Courier</th>
                    <th>Tracking URL Template</th>
                    <th>Contact</th>
                    <th>Dispatches</th>
                    <th><?= e(t('admin.status')) ?></th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($couriers as $c): ?>
                    <tr>
                        <td><strong><?= e($c['name']) ?></strong></td>
                        <td><code><?= e($c['tracking_url_template'] ?: '—') ?></code></td>
                        <td><?= e($c['contact_number'] ?: '—') ?></td>
                        <td><?= e((string) $c['total_shipments']) ?></td>
                        <td><span class="badge <?= $c['is_active'] ? 'badge-sage' : 'badge-coral' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <form action="<?= e(url('/admin/couriers/' . $c['id'] . '/toggle')) ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-secondary btn-sm">Toggle</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card">
    <h2><?= e(t('admin.recent_shipments')) ?></h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Courier &amp; Tracking</th>
                    <th>Dispatch Date</th>
                    <th>Update Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($shipments)): ?>
                    <tr><td colspan="5" class="muted-text"><?= e(t('admin.no_shipments_yet')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($shipments as $sh): ?>
                        <?php $trackUrl = FulfillmentService::buildCourierTrackingUrl($sh['tracking_url_template'] ?? null, $sh['tracking_number'] ?? null); ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/orders/' . $sh['order_id'])) ?>"><strong><?= e($sh['order_number']) ?></strong></a></td>
                            <td>
                                <div><?= e($sh['customer_name']) ?></div>
                                <small class="muted-text"><?= e($sh['district']) ?> • <?= e($sh['customer_mobile']) ?></small>
                            </td>
                            <td>
                                <strong><?= e($sh['courier_name']) ?></strong>
                                <?php if (!empty($sh['tracking_number'])): ?>
                                    <div>
                                        <code><?= e($sh['tracking_number']) ?></code>
                                        <?php if ($trackUrl !== null): ?>
                                            <a href="<?= e($trackUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Track</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($sh['dispatch_date'] ?: '—') ?></td>
                            <td>
                                <form action="<?= e(url('/admin/shipping/' . $sh['id'] . '/update')) ?>" method="post" class="inline-adjust-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="redirect_to" value="/admin/couriers">
                                    <select name="delivery_status">
                                        <?php foreach ($deliveryStatuses as $ds): ?>
                                            <option value="<?= e($ds) ?>" <?= $sh['delivery_status'] === $ds ? 'selected' : '' ?>><?= e(t('delivery_status.' . $ds)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="delivery_notes" value="<?= e($sh['delivery_notes'] ?? '') ?>" placeholder="Note">
                                    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('admin.save')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

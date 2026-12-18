<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>

<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.fulfillment')) ?></h2>
        <div class="actions-cell">
            <a href="<?= e(url('/admin/fulfillment?type=all&status=open')) ?>" class="btn btn-sm <?= $typeFilter === 'all' && $statusFilter === 'open' ? 'btn-primary' : 'btn-secondary' ?>"><?= e(t('admin.filter_open_tasks')) ?></a>
            <a href="<?= e(url('/admin/fulfillment?type=pod&status=' . urlencode($statusFilter))) ?>" class="btn btn-sm <?= $typeFilter === 'pod' ? 'btn-primary' : 'btn-secondary' ?>">POD Only</a>
            <a href="<?= e(url('/admin/fulfillment?type=own_stock&status=' . urlencode($statusFilter))) ?>" class="btn btn-sm <?= $typeFilter === 'own_stock' ? 'btn-primary' : 'btn-secondary' ?>">Own Stock Only</a>
            <a href="<?= e(url('/admin/fulfillment?type=all&status=all')) ?>" class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-secondary' ?>"><?= e(t('admin.filter_all')) ?></a>
            <a href="<?= e(url('/admin/printing-partners')) ?>" class="btn btn-sm btn-secondary"><?= e(t('admin.printing_partners')) ?></a>
        </div>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Book &amp; Qty</th>
                    <th>Type</th>
                    <th>Printing Partner &amp; Cost</th>
                    <th>Status &amp; QC Notes</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tasks)): ?>
                    <tr><td colspan="6" class="muted-text"><?= e(t('admin.no_tasks_found')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $tk): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('/admin/orders/' . $tk['order_id'])) ?>"><strong><?= e($tk['order_number']) ?></strong></a>
                                <div><small class="muted-text"><?= e($tk['customer_name']) ?> (<?= e($tk['district']) ?>)</small></div>
                                <div><span class="badge"><?= e(t('payment_status.' . $tk['payment_status'])) ?></span></div>
                            </td>
                            <td>
                                <strong><?= e($lang === 'bn' ? $tk['product_title_bn'] : $tk['product_title_en']) ?></strong>
                                <div><small class="muted-text"><?= e($tk['sku']) ?> &times; <?= e((string) $tk['quantity']) ?></small></div>
                            </td>
                            <td>
                                <span class="badge <?= $tk['fulfillment_type'] === 'pod' ? 'badge-amber' : 'badge-sage' ?>">
                                    <?= e(strtoupper($tk['fulfillment_type'])) ?>
                                </span>
                            </td>
                            <td colspan="3">
                                <form action="<?= e(url('/admin/fulfillment/' . $tk['id'] . '/update')) ?>" method="post" class="inline-adjust-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="redirect_to" value="<?= e('/admin/fulfillment?type=' . urlencode($typeFilter) . '&status=' . urlencode($statusFilter)) ?>">
                                    <?php if ($tk['fulfillment_type'] === 'pod'): ?>
                                        <select name="printing_partner_id" title="Printing Partner">
                                            <option value="0">— Printer —</option>
                                            <?php foreach ($partners as $pt): ?>
                                                <option value="<?= e((string) $pt['id']) ?>" <?= (int) $tk['printing_partner_id'] === (int) $pt['id'] ? 'selected' : '' ?>>
                                                    <?= e($pt['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="number" name="printing_cost" step="0.01" min="0" value="<?= e((string) $tk['printing_cost']) ?>" placeholder="Cost ৳" title="Printing Cost">
                                    <?php else: ?>
                                        <input type="hidden" name="printing_partner_id" value="0">
                                        <input type="hidden" name="printing_cost" value="0">
                                    <?php endif; ?>

                                    <select name="status">
                                        <?php foreach ($statuses as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $tk['status'] === $st ? 'selected' : '' ?>><?= e(t('task_status.' . $st)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="qc_notes" value="<?= e($tk['qc_notes'] ?? '') ?>" placeholder="QC / batch notes">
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

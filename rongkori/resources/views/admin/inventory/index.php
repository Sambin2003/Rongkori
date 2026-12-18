<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>

<div class="admin-card">
    <h2><?= e(t('admin.inventory')) ?></h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Book</th>
                    <th>Type</th>
                    <th>In Stock</th>
                    <th>Reserved</th>
                    <th>Available</th>
                    <th>Adjust Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php
                    $isPod = $item['fulfillment_type'] === 'pod';
                    $avail = max(0, (int) $item['stock_quantity'] - (int) $item['reserved_quantity']);
                    ?>
                    <tr>
                        <td><code><?= e($item['sku']) ?></code></td>
                        <td><strong><?= e(localized($item, 'title')) ?></strong></td>
                        <td><span class="badge <?= $isPod ? 'badge-amber' : 'badge-sage' ?>"><?= $isPod ? 'POD' : 'Own Stock' ?></span></td>
                        <td><?= e((string) $item['stock_quantity']) ?></td>
                        <td><?= e((string) $item['reserved_quantity']) ?></td>
                        <td>
                            <?php if ($isPod): ?>
                                <span class="muted-text">POD</span>
                            <?php else: ?>
                                <strong class="<?= $avail <= (int) $item['low_stock_threshold'] ? 'text-danger' : '' ?>"><?= e((string) $avail) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$isPod): ?>
                                <form action="<?= e(url('/admin/inventory/adjust')) ?>" method="post" class="inline-adjust-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= e((string) $item['id']) ?>">
                                    <select name="mode">
                                        <option value="add">+ Add</option>
                                        <option value="remove">- Remove</option>
                                        <option value="set">= Set</option>
                                    </select>
                                    <input type="number" name="quantity" min="0" value="1" required>
                                    <input type="text" name="reason" placeholder="Reason (e.g. restock)" value="restock" required>
                                    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('admin.save')) ?></button>
                                </form>
                            <?php else: ?>
                                <span class="muted-text">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card">
    <h2>Recent Inventory Movements</h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Book</th>
                    <th>Prev</th>
                    <th>Change</th>
                    <th>New</th>
                    <th>Reason</th>
                    <th>Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $m): ?>
                    <tr>
                        <td><small><?= e($m['created_at']) ?></small></td>
                        <td><code><?= e($m['sku']) ?></code> <?= e(localized($m, 'title')) ?></td>
                        <td><?= e((string) $m['previous_quantity']) ?></td>
                        <td><strong><?= $m['quantity_change'] >= 0 ? '+' . e((string) $m['quantity_change']) : e((string) $m['quantity_change']) ?></strong></td>
                        <td><?= e((string) $m['new_quantity']) ?></td>
                        <td><?= e($m['reason']) ?></td>
                        <td><?= e($m['admin_name'] ?? 'System') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

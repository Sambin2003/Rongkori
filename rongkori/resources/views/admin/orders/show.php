<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>

<div class="card-header-row">
    <div>
        <a href="<?= e(url('/admin/orders')) ?>" class="btn btn-secondary btn-sm">&larr; <?= e(t('admin.orders')) ?></a>
    </div>
    <div class="actions-cell">
        <a href="<?= e(url('/admin/orders/' . $order['id'] . '/invoice')) ?>" target="_blank" class="btn btn-primary btn-sm">Print Invoice</a>
    </div>
</div>

<div class="admin-detail-grid">
    <div class="admin-card">
        <h2>Order #<?= e($order['order_number']) ?></h2>
        <p class="muted-text">Tracking Token: <code><?= e($order['tracking_token']) ?></code> • Placed: <?= e($order['created_at']) ?></p>

        <div class="table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Fulfillment</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <strong><?= e($lang === 'bn' ? $it['product_title_bn'] : $it['product_title_en']) ?></strong>
                                <div><small class="muted-text"><?= e($it['sku']) ?></small></div>
                            </td>
                            <td><span class="badge <?= $it['fulfillment_type'] === 'pod' ? 'badge-amber' : 'badge-sage' ?>"><?= e($it['fulfillment_type']) ?></span></td>
                            <td><?= e(money($it['unit_price'])) ?></td>
                            <td><?= e((string) $it['quantity']) ?></td>
                            <td><strong><?= e(money($it['line_total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <dl class="summary-rows mt-md">
            <div><dt>Subtotal</dt><dd><?= e(money($order['subtotal'])) ?></dd></div>
            <div><dt>Discount <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></dt><dd>- <?= e(money($order['discount_amount'])) ?></dd></div>
            <div><dt>Shipping</dt><dd><?= e(money($order['shipping_charge'])) ?></dd></div>
            <div class="summary-total"><dt>Total</dt><dd><?= e(money($order['total_amount'])) ?></dd></div>
        </dl>
    </div>

    <div>
        <div class="admin-card">
            <h2>Customer &amp; Delivery</h2>
            <p><strong><?= e($order['customer_name']) ?></strong></p>
            <p>Mobile: <?= e($order['customer_mobile']) ?></p>
            <?php if (!empty($order['customer_email'])): ?><p>Email: <?= e($order['customer_email']) ?></p><?php endif; ?>
            <p><?= e($order['delivery_address']) ?>, <?= e($order['upazila_thana']) ?>, <?= e($order['district']) ?>, <?= e($order['division']) ?></p>
            <?php if (!empty($order['order_notes'])): ?>
                <p class="muted-text">Note: <?= e($order['order_notes']) ?></p>
            <?php endif; ?>
        </div>

        <div class="admin-card">
            <h2>Update Order Status</h2>
            <form action="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" method="post" class="admin-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Order Status</label>
                    <select name="order_status">
                        <?php foreach (['placed','processing','printing','quality_check','packed','shipped','delivered','cancelled'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= e(t('order_status.' . $st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>History Note</label>
                    <input type="text" name="note" placeholder="Optional status update note">
                </div>
                <div class="form-group">
                    <label>Internal Admin Notes</label>
                    <textarea name="internal_notes" rows="2"><?= e($order['internal_notes'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><?= e(t('admin.save')) ?></button>
            </form>
        </div>
    </div>
</div>

<div class="admin-detail-grid">
    <div class="admin-card">
        <h2>Payments &amp; Verification</h2>
        <?php foreach ($payments as $pay): ?>
            <div class="payment-record-box">
                <p><strong>Method:</strong> <?= e($pay['method']) ?> | <strong>Amount:</strong> <?= e(money($pay['amount'])) ?> | <span class="badge"><?= e(t('payment_status.' . $pay['status'])) ?></span></p>
                <?php if (!empty($pay['transaction_id'])): ?>
                    <p><strong>TrxID:</strong> <code><?= e($pay['transaction_id']) ?></code> <?= $pay['sender_number'] ? ' | From: ' . e($pay['sender_number']) : '' ?></p>
                <?php endif; ?>

                <div class="actions-cell mt-sm">
                    <?php if ($pay['status'] === 'pending_verification'): ?>
                        <form action="<?= e(url('/admin/payments/' . $pay['id'] . '/approve')) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary btn-sm">Approve Payment</button>
                        </form>
                        <form action="<?= e(url('/admin/payments/' . $pay['id'] . '/reject')) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="rejection_reason" value="Transaction ID not matched">
                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                        </form>
                    <?php elseif ($pay['method'] === 'cod' && $pay['status'] === 'unpaid'): ?>
                        <form action="<?= e(url('/admin/payments/' . $pay['id'] . '/collect-cod')) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary btn-sm">Mark COD Collected</button>
                        </form>
                    <?php elseif ($pay['status'] === 'paid'): ?>
                        <form action="<?= e(url('/admin/payments/' . $pay['id'] . '/refund')) ?>" method="post" onsubmit="return confirm('Record refund for this payment?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm">Record Refund</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (!empty($proofs)): ?>
            <h3>Uploaded Payment Proofs (Protected)</h3>
            <div class="gallery-manage-grid">
                <?php foreach ($proofs as $pr): ?>
                    <a href="<?= e(url('/admin/payment-proof/' . $pr['id'])) ?>" target="_blank" class="proof-link-card">
                        <img src="<?= e(url('/admin/payment-proof/' . $pr['id'])) ?>" alt="Payment Proof" class="preview-thumb-lg">
                        <small>Open Proof</small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="admin-card">
        <h2>Status History Log</h2>
        <ul class="history-timeline">
            <?php foreach ($history as $h): ?>
                <li>
                    <strong><?= e(t('order_status.' . $h['status'])) ?></strong>
                    <span><?= e($h['note'] ?? '') ?></span>
                    <small class="muted-text"><?= e($h['created_at']) ?> <?= $h['admin_name'] ? '• ' . e($h['admin_name']) : '' ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.item_fulfillment_tasks')) ?></h2>
        <a href="<?= e(url('/admin/fulfillment')) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.fulfillment')) ?></a>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Type</th>
                    <th>Partner, Cost, Status &amp; QC Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $tk): ?>
                    <tr>
                        <td>
                            <strong><?= e($lang === 'bn' ? $tk['product_title_bn'] : $tk['product_title_en']) ?></strong>
                            <div><small class="muted-text"><?= e($tk['sku']) ?> &times; <?= e((string) $tk['quantity']) ?></small></div>
                        </td>
                        <td><span class="badge <?= $tk['fulfillment_type'] === 'pod' ? 'badge-amber' : 'badge-sage' ?>"><?= e(strtoupper($tk['fulfillment_type'])) ?></span></td>
                        <td>
                            <form action="<?= e(url('/admin/fulfillment/' . $tk['id'] . '/update')) ?>" method="post" class="inline-adjust-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="redirect_to" value="<?= e('/admin/orders/' . $order['id']) ?>">
                                <?php if ($tk['fulfillment_type'] === 'pod'): ?>
                                    <select name="printing_partner_id">
                                        <option value="0">— Printer —</option>
                                        <?php foreach ($partners as $pt): ?>
                                            <option value="<?= e((string) $pt['id']) ?>" <?= (int) $tk['printing_partner_id'] === (int) $pt['id'] ? 'selected' : '' ?>><?= e($pt['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="number" name="printing_cost" step="0.01" min="0" value="<?= e((string) $tk['printing_cost']) ?>" placeholder="Cost ৳">
                                <?php else: ?>
                                    <input type="hidden" name="printing_partner_id" value="0">
                                    <input type="hidden" name="printing_cost" value="0">
                                <?php endif; ?>
                                <select name="status">
                                    <?php foreach ($taskStatuses as $ts): ?>
                                        <option value="<?= e($ts) ?>" <?= $tk['status'] === $ts ? 'selected' : '' ?>><?= e(t('task_status.' . $ts)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="qc_notes" value="<?= e($tk['qc_notes'] ?? '') ?>" placeholder="QC notes">
                                <button type="submit" class="btn btn-primary btn-sm"><?= e(t('admin.save')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.courier_dispatch')) ?></h2>
        <a href="<?= e(url('/admin/couriers')) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.couriers')) ?></a>
    </div>

    <?php if ($order['order_status'] !== 'cancelled'): ?>
        <form action="<?= e(url('/admin/orders/' . $order['id'] . '/dispatch')) ?>" method="post" class="admin-form">
            <?= csrf_field() ?>
            <div class="form-grid-4">
                <div class="form-group">
                    <label>Courier</label>
                    <select name="courier_id">
                        <option value="0">— Custom / Other —</option>
                        <?php foreach ($couriers as $cr): ?>
                            <option value="<?= e((string) $cr['id']) ?>"><?= e($cr['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Or Custom Courier Name</label>
                    <input type="text" name="courier_name" maxlength="120" placeholder="If not listed above">
                </div>
                <div class="form-group">
                    <label>Tracking / Consignment #</label>
                    <input type="text" name="tracking_number" maxlength="120" placeholder="SF-123456">
                </div>
                <div class="form-group">
                    <label>Dispatch Date</label>
                    <input type="date" name="dispatch_date" value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Delivery Status</label>
                    <select name="delivery_status">
                        <?php foreach ($deliveryStatuses as $ds): ?>
                            <option value="<?= e($ds) ?>"><?= e(t('delivery_status.' . $ds)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Delivery Notes</label>
                    <input type="text" name="delivery_notes" maxlength="255" placeholder="Parcel handed over to rider">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><?= e(t('admin.record_dispatch')) ?></button>
        </form>
    <?php endif; ?>

    <?php if (!empty($shipments)): ?>
        <div class="table-scroll mt-md">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Courier &amp; Tracking</th>
                        <th>Dispatch Date</th>
                        <th>Update Delivery Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($shipments as $sh): ?>
                        <?php $trackUrl = \App\Services\FulfillmentService::buildCourierTrackingUrl($sh['tracking_url_template'] ?? null, $sh['tracking_number'] ?? null); ?>
                        <tr>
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
                                    <input type="hidden" name="redirect_to" value="<?= e('/admin/orders/' . $order['id']) ?>">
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
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

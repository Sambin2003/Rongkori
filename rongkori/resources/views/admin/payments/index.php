<?php
declare(strict_types=1);
?>
<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.payments')) ?></h2>
        <div class="actions-cell">
            <a href="<?= e(url('/admin/payments?status=pending_verification')) ?>" class="btn btn-sm <?= $statusFilter === 'pending_verification' ? 'btn-primary' : 'btn-secondary' ?>">Pending Verification</a>
            <a href="<?= e(url('/admin/payments?status=unpaid')) ?>" class="btn btn-sm <?= $statusFilter === 'unpaid' ? 'btn-primary' : 'btn-secondary' ?>">Unpaid (COD)</a>
            <a href="<?= e(url('/admin/payments?status=paid')) ?>" class="btn btn-sm <?= $statusFilter === 'paid' ? 'btn-primary' : 'btn-secondary' ?>">Paid</a>
            <a href="<?= e(url('/admin/payments?status=all')) ?>" class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">All</a>
        </div>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>TrxID / Sender</th>
                    <th>Proof</th>
                    <th>Status</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/orders/' . $p['order_id'])) ?>"><strong><?= e($p['order_number']) ?></strong></a></td>
                        <td><?= e($p['customer_name']) ?><br><small class="muted-text"><?= e($p['customer_mobile']) ?></small></td>
                        <td><?= e($p['method']) ?></td>
                        <td><strong><?= e(money($p['amount'])) ?></strong></td>
                        <td>
                            <?php if (!empty($p['transaction_id'])): ?>
                                <code><?= e($p['transaction_id']) ?></code>
                                <?php if (!empty($p['sender_number'])): ?><br><small><?= e($p['sender_number']) ?></small><?php endif; ?>
                            <?php else: ?>
                                <span class="muted-text">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($p['proof_id'])): ?>
                                <a href="<?= e(url('/admin/payment-proof/' . $p['proof_id'])) ?>" target="_blank" class="btn btn-secondary btn-sm">View Proof</a>
                            <?php else: ?>
                                <span class="muted-text">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge"><?= e(t('payment_status.' . $p['status'])) ?></span></td>
                        <td class="actions-cell">
                            <?php if ($p['status'] === 'pending_verification'): ?>
                                <form action="<?= e(url('/admin/payments/' . $p['id'] . '/approve')) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                                </form>
                                <form action="<?= e(url('/admin/payments/' . $p['id'] . '/reject')) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="rejection_reason" value="Unverified TrxID">
                                    <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                </form>
                            <?php elseif ($p['method'] === 'cod' && $p['status'] === 'unpaid'): ?>
                                <form action="<?= e(url('/admin/payments/' . $p['id'] . '/collect-cod')) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Collect COD</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

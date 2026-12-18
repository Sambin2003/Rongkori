<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <title>Invoice #<?= e($order['order_number']) ?> | RONGKORI</title>
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="invoice-body">
<div class="invoice-sheet">
    <div class="invoice-header">
        <div>
            <h1><?= e(setting('brand_name_en', 'RONGKORI')) ?> — <?= e(setting('brand_name_bn', 'রংকরি')) ?></h1>
            <p><?= e(setting('tagline_en', 'Color Your Imagination')) ?></p>
            <small><?= e(setting('business_address_en')) ?> | <?= e(setting('contact_phone')) ?></small>
        </div>
        <div class="invoice-meta">
            <h2>INVOICE</h2>
            <p><strong>Order #:</strong> <?= e($order['order_number']) ?></p>
            <p><strong>Date:</strong> <?= e($order['created_at']) ?></p>
            <p><strong>Payment:</strong> <?= e(strtoupper($order['payment_method'])) ?> (<?= e($order['payment_status']) ?>)</p>
        </div>
    </div>

    <div class="invoice-customer">
        <strong>Bill / Deliver To:</strong>
        <p><?= e($order['customer_name']) ?> — <?= e($order['customer_mobile']) ?></p>
        <p><?= e($order['delivery_address']) ?>, <?= e($order['upazila_thana']) ?>, <?= e($order['district']) ?>, <?= e($order['division']) ?></p>
    </div>

    <table class="admin-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Item Description</th>
                <th>Unit Price</th>
                <th>Qty</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['sku']) ?></td>
                    <td><?= e($it['product_title_en']) ?> (<?= e($it['product_title_bn']) ?>)</td>
                    <td><?= e(money($it['unit_price'])) ?></td>
                    <td><?= e((string) $it['quantity']) ?></td>
                    <td><?= e(money($it['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="invoice-totals">
        <p>Subtotal: <strong><?= e(money($order['subtotal'])) ?></strong></p>
        <?php if ((float) $order['discount_amount'] > 0): ?>
            <p>Discount: <strong>- <?= e(money($order['discount_amount'])) ?></strong></p>
        <?php endif; ?>
        <p>Shipping: <strong><?= e(money($order['shipping_charge'])) ?></strong></p>
        <p class="invoice-grand-total">Grand Total: <strong><?= e(money($order['total_amount'])) ?></strong></p>
    </div>

    <div class="invoice-print-actions">
        <button type="button" onclick="window.print()" class="btn btn-primary">Print Invoice</button>
    </div>
</div>
</body>
</html>

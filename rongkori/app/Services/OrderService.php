<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Models\Product;

/**
 * Transactional Order & Payment Processing Service.
 * Prevents stock overselling using InnoDB SELECT ... FOR UPDATE row locks.
 */
final class OrderService
{
    public const VALID_DIVISIONS = [
        'Dhaka', 'Chattogram', 'Rajshahi', 'Khulna',
        'Barishal', 'Sylhet', 'Rangpur', 'Mymensingh',
    ];

    public const VALID_PAYMENT_METHODS = [
        'cod', 'bkash_manual', 'nagad_manual', 'bank_transfer',
    ];

    public static function placeGuestOrder(array $input, ?array $proofFile, string $clientIp): array
    {
        $rawCart = Session::get('cart', []);
        if (!is_array($rawCart) || $rawCart === []) {
            return ['ok' => false, 'reason' => 'empty_cart'];
        }

        // Validate & normalize inputs
        $name = trim((string) ($input['customer_name'] ?? ''));
        $mobile = self::normalizeBdMobile((string) ($input['customer_mobile'] ?? ''));
        $email = trim((string) ($input['customer_email'] ?? ''));
        $division = trim((string) ($input['division'] ?? ''));
        $district = trim((string) ($input['district'] ?? ''));
        $upazila = trim((string) ($input['upazila_thana'] ?? ''));
        $address = trim((string) ($input['delivery_address'] ?? ''));
        $notes = trim((string) ($input['order_notes'] ?? ''));
        $paymentMethod = trim((string) ($input['payment_method'] ?? 'cod'));
        $trxId = trim((string) ($input['transaction_id'] ?? ''));
        $senderNumber = trim((string) ($input['sender_number'] ?? ''));

        if (
            $name === '' || $mobile === null || $district === '' ||
            $upazila === '' || $address === '' ||
            !in_array($division, self::VALID_DIVISIONS, true) ||
            !in_array($paymentMethod, self::VALID_PAYMENT_METHODS, true)
        ) {
            return ['ok' => false, 'reason' => 'validation'];
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'reason' => 'invalid_email'];
        }

        $isManualPay = $paymentMethod !== 'cod';
        if ($isManualPay && $trxId === '') {
            return ['ok' => false, 'reason' => 'missing_trx_id'];
        }

        // Handle optional payment proof upload before transaction (or clean up on rollback)
        $uploadedProof = null;
        if ($isManualPay && $proofFile !== null && ($proofFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = UploadService::uploadPaymentProof($proofFile);
            if (!$up['ok']) {
                return ['ok' => false, 'reason' => 'invalid_proof'];
            }
            $uploadedProof = $up;
        }

        Database::beginTransaction();
        try {
            // 1. Lock product & inventory rows deterministically (sorted by ID to prevent deadlocks)
            $productIds = array_map('intval', array_keys($rawCart));
            sort($productIds);

            $lineItems = [];
            $subtotal = 0.00;

            foreach ($productIds as $pid) {
                $qty = max(1, min(50, (int) ($rawCart[$pid]['quantity'] ?? 1)));
                $product = Database::fetch(
                    "SELECT p.*, i.id AS inv_id, COALESCE(i.stock_quantity, 0) AS stock_quantity,
                            COALESCE(i.reserved_quantity, 0) AS reserved_quantity
                     FROM products p
                     LEFT JOIN inventory i ON i.product_id = p.id
                     WHERE p.id = :id AND p.status = 'published' AND p.deleted_at IS NULL
                     FOR UPDATE",
                    ['id' => $pid]
                );

                if ($product === null) {
                    Database::rollBack();
                    self::cleanupProof($uploadedProof);
                    return ['ok' => false, 'reason' => 'unavailable_item'];
                }

                if ($product['fulfillment_type'] === 'own_stock') {
                    $available = max(0, (int) $product['stock_quantity'] - (int) $product['reserved_quantity']);
                    if ($available < $qty) {
                        Database::rollBack();
                        self::cleanupProof($uploadedProof);
                        return ['ok' => false, 'reason' => 'insufficient_stock'];
                    }
                }

                $unitPrice = Product::effectivePrice($product);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                $lineItems[] = [
                    'product'    => $product,
                    'quantity'   => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            // 2. Server-side coupon verification & lock
            $discount = 0.00;
            $couponId = null;
            $couponCode = null;
            $sessionCoupon = Session::get('cart_coupon');

            if (is_string($sessionCoupon) && $sessionCoupon !== '') {
                $coupon = Database::fetch(
                    'SELECT * FROM coupons
                     WHERE code = :code
                       AND is_active = 1
                       AND (starts_at IS NULL OR starts_at <= NOW())
                       AND (expires_at IS NULL OR expires_at >= NOW())
                     FOR UPDATE',
                    ['code' => $sessionCoupon]
                );

                if ($coupon !== null && $subtotal >= (float) $coupon['min_order_amount']) {
                    $withinGlobal = $coupon['usage_limit'] === null || (int) $coupon['times_used'] < (int) $coupon['usage_limit'];
                    $customerUses = (int) Database::fetchColumn(
                        'SELECT COUNT(*) FROM coupon_redemptions WHERE coupon_id = :cid AND customer_mobile = :mob',
                        ['cid' => (int) $coupon['id'], 'mob' => $mobile]
                    );
                    $withinPerCustomer = $customerUses < (int) $coupon['per_customer_limit'];

                    if ($withinGlobal && $withinPerCustomer) {
                        $couponId = (int) $coupon['id'];
                        $couponCode = (string) $coupon['code'];
                        if ($coupon['discount_type'] === 'percentage') {
                            $discount = round($subtotal * ((float) $coupon['discount_value'] / 100), 2);
                            if ($coupon['max_discount_amount'] !== null) {
                                $discount = min($discount, (float) $coupon['max_discount_amount']);
                            }
                        } else {
                            $discount = min($subtotal, (float) $coupon['discount_value']);
                        }
                    }
                }
            }

            // 3. Server-side shipping calculation
            $insideDhakaFee = (float) SettingsService::get('shipping_inside_dhaka', '60.00');
            $outsideDhakaFee = (float) SettingsService::get('shipping_outside_dhaka', '120.00');
            $freeThreshold = (float) SettingsService::get('free_shipping_threshold', '1200.00');

            $isDhakaDistrict = in_array(mb_strtolower($district), ['dhaka', 'ঢাকা'], true);
            $netMerchandise = max(0.00, round($subtotal - $discount, 2));
            $shippingCharge = ($freeThreshold > 0 && $netMerchandise >= $freeThreshold)
                ? 0.00
                : ($isDhakaDistrict ? $insideDhakaFee : $outsideDhakaFee);

            $totalAmount = round($netMerchandise + $shippingCharge, 2);

            // 4. Customer upsert
            $customer = Database::fetch('SELECT id FROM customers WHERE mobile = :mobile FOR UPDATE', ['mobile' => $mobile]);
            if ($customer === null) {
                $customerId = (int) Database::insert(
                    'INSERT INTO customers (uuid, full_name, mobile, email, total_orders, total_spent)
                     VALUES (:uuid, :name, :mobile, :email, 1, :spent)',
                    [
                        'uuid'   => AdminAuthService::generateUuidV4(),
                        'name'   => $name,
                        'mobile' => $mobile,
                        'email'  => $email !== '' ? $email : null,
                        'spent'  => $totalAmount,
                    ]
                );
            } else {
                $customerId = (int) $customer['id'];
                Database::execute(
                    'UPDATE customers
                     SET full_name = :name,
                         email = COALESCE(:email, email),
                         total_orders = total_orders + 1,
                         total_spent = total_spent + :spent
                     WHERE id = :id',
                    [
                        'name'  => $name,
                        'email' => $email !== '' ? $email : null,
                        'spent' => $totalAmount,
                        'id'    => $customerId,
                    ]
                );
            }

            Database::execute(
                'UPDATE customer_addresses SET is_default = 0 WHERE customer_id = :cid',
                ['cid' => $customerId]
            );

            Database::insert(
                'INSERT INTO customer_addresses (customer_id, division, district, upazila_thana, full_address, is_default)
                 VALUES (:cid, :div, :dist, :upz, :addr, 1)',
                [
                    'cid'  => $customerId,
                    'div'  => $division,
                    'dist' => $district,
                    'upz'  => $upazila,
                    'addr' => $address,
                ]
            );

            // 5. Create parent order with secure UUID, order_number & tracking_token
            $orderUuid = AdminAuthService::generateUuidV4();
            $orderNumber = self::generateUniqueOrderNumber();
            $trackingToken = bin2hex(random_bytes(16));
            $paymentStatus = $isManualPay ? 'pending_verification' : 'unpaid';

            $orderId = (int) Database::insert(
                'INSERT INTO orders (
                    order_uuid, order_number, tracking_token, customer_id,
                    customer_name, customer_mobile, customer_email,
                    division, district, upazila_thana, delivery_address, order_notes,
                    coupon_id, coupon_code, subtotal, discount_amount, shipping_charge, total_amount,
                    payment_method, payment_status, order_status, placed_ip
                ) VALUES (
                    :uuid, :ord_no, :tok, :cid,
                    :cname, :cmob, :cemail,
                    :div, :dist, :upz, :addr, :notes,
                    :coup_id, :coup_code, :sub, :disc, :ship, :total,
                    :pmethod, :pstatus, :ostatus, :ip
                )',
                [
                    'uuid'      => $orderUuid,
                    'ord_no'    => $orderNumber,
                    'tok'       => $trackingToken,
                    'cid'       => $customerId,
                    'cname'     => $name,
                    'cmob'      => $mobile,
                    'cemail'    => $email !== '' ? $email : null,
                    'div'       => $division,
                    'dist'      => $district,
                    'upz'       => $upazila,
                    'addr'      => $address,
                    'notes'     => $notes !== '' ? $notes : null,
                    'coup_id'   => $couponId,
                    'coup_code' => $couponCode,
                    'sub'       => $subtotal,
                    'disc'      => $discount,
                    'ship'      => $shippingCharge,
                    'total'     => $totalAmount,
                    'pmethod'   => $paymentMethod,
                    'pstatus'   => $paymentStatus,
                    'ostatus'   => 'placed',
                    'ip'        => $clientIp,
                ]
            );

            // 6. Order items, inventory deduction & fulfillment task creation (supports mixed cart!)
            foreach ($lineItems as $item) {
                $p = $item['product'];
                $qty = $item['quantity'];

                $orderItemId = (int) Database::insert(
                    'INSERT INTO order_items (
                        order_id, product_id, sku, product_title_bn, product_title_en,
                        fulfillment_type, unit_price, quantity, line_total
                    ) VALUES (
                        :oid, :pid, :sku, :tbn, :ten, :ftype, :uprice, :qty, :ltotal
                    )',
                    [
                        'oid'    => $orderId,
                        'pid'    => (int) $p['id'],
                        'sku'    => (string) $p['sku'],
                        'tbn'    => (string) $p['title_bn'],
                        'ten'    => (string) $p['title_en'],
                        'ftype'  => (string) $p['fulfillment_type'],
                        'uprice' => $item['unit_price'],
                        'qty'    => $qty,
                        'ltotal' => $item['line_total'],
                    ]
                );

                // Create fulfillment task per line item (own_stock or pod)
                Database::insert(
                    'INSERT INTO fulfillment_tasks (task_uuid, order_id, order_item_id, fulfillment_type, status)
                     VALUES (:tuuid, :oid, :oiid, :ftype, :status)',
                    [
                        'tuuid'  => AdminAuthService::generateUuidV4(),
                        'oid'    => $orderId,
                        'oiid'   => $orderItemId,
                        'ftype'  => (string) $p['fulfillment_type'],
                        'status' => 'pending',
                    ]
                );

                if ($p['fulfillment_type'] === 'own_stock') {
                    $prevStock = (int) $p['stock_quantity'];
                    $newStock = $prevStock - $qty;

                    Database::execute(
                        'UPDATE inventory SET stock_quantity = :newq WHERE product_id = :pid',
                        ['newq' => $newStock, 'pid' => (int) $p['id']]
                    );

                    Database::insert(
                        'INSERT INTO inventory_movements (product_id, previous_quantity, quantity_change, new_quantity, reason, reference_order_id, notes)
                         VALUES (:pid, :prevq, :chg, :newq, :reason, :oid, :notes)',
                        [
                            'pid'    => (int) $p['id'],
                            'prevq'  => $prevStock,
                            'chg'    => -$qty,
                            'newq'   => $newStock,
                            'reason' => 'order_placed',
                            'oid'    => $orderId,
                            'notes'  => 'Order ' . $orderNumber,
                        ]
                    );
                }

                Database::execute(
                    'UPDATE products SET sales_count = sales_count + :qty WHERE id = :pid',
                    ['qty' => $qty, 'pid' => (int) $p['id']]
                );
            }

            // 7. Coupon redemption log
            if ($couponId !== null) {
                Database::execute('UPDATE coupons SET times_used = times_used + 1 WHERE id = :id', ['id' => $couponId]);
                Database::insert(
                    'INSERT INTO coupon_redemptions (coupon_id, order_id, customer_mobile, discount_applied)
                     VALUES (:cid, :oid, :mob, :disc)',
                    [
                        'cid'  => $couponId,
                        'oid'  => $orderId,
                        'mob'  => $mobile,
                        'disc' => $discount,
                    ]
                );
            }

            // 8. Payment & optional private payment proof record
            $paymentId = (int) Database::insert(
                'INSERT INTO payments (payment_uuid, order_id, method, amount, transaction_id, sender_number, status)
                 VALUES (:puuid, :oid, :method, :amt, :trx, :sender, :status)',
                [
                    'puuid'  => AdminAuthService::generateUuidV4(),
                    'oid'    => $orderId,
                    'method' => $paymentMethod,
                    'amt'    => $totalAmount,
                    'trx'    => $isManualPay ? $trxId : null,
                    'sender' => ($isManualPay && $senderNumber !== '') ? $senderNumber : null,
                    'status' => $paymentStatus,
                ]
            );

            if ($uploadedProof !== null) {
                Database::insert(
                    'INSERT INTO payment_proofs (payment_id, file_name, stored_path, mime_type, file_size)
                     VALUES (:pid, :fname, :spath, :mime, :fsize)',
                    [
                        'pid'   => $paymentId,
                        'fname' => $uploadedProof['file_name'],
                        'spath' => $uploadedProof['stored_path'],
                        'mime'  => $uploadedProof['mime_type'],
                        'fsize' => $uploadedProof['size'],
                    ]
                );
            }

            // 9. Initial status history log
            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note)
                 VALUES (:oid, :status, :note)',
                [
                    'oid'    => $orderId,
                    'status' => 'placed',
                    'note'   => $isManualPay ? 'Order placed with manual payment submission' : 'Order placed with Cash on Delivery',
                ]
            );

            Database::commit();

            // Clear cart session & store authorized confirmation reference
            Session::remove('cart');
            Session::remove('cart_coupon');
            $authorized = Session::get('authorized_orders', []);
            if (!is_array($authorized)) {
                $authorized = [];
            }
            $authorized[$orderUuid] = $trackingToken;
            Session::set('authorized_orders', $authorized);

            return [
                'ok'             => true,
                'order_uuid'     => $orderUuid,
                'order_number'   => $orderNumber,
                'tracking_token' => $trackingToken,
            ];
        } catch (\Throwable $e) {
            Database::rollBack();
            self::cleanupProof($uploadedProof);
            throw $e;
        }
    }

    public static function cancelOrderByAdmin(int $orderId, int $adminId, string $note = ''): array
    {
        Database::beginTransaction();
        try {
            $order = Database::fetch('SELECT * FROM orders WHERE id = :id FOR UPDATE', ['id' => $orderId]);
            if ($order === null) {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'not_found'];
            }
            if ($order['order_status'] === 'cancelled') {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'already_cancelled'];
            }
            if ($order['order_status'] === 'delivered') {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'already_delivered'];
            }

            $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = :oid', ['oid' => $orderId]);
            foreach ($items as $item) {
                if ($item['fulfillment_type'] === 'own_stock') {
                    $inv = Database::fetch(
                        'SELECT stock_quantity FROM inventory WHERE product_id = :pid FOR UPDATE',
                        ['pid' => (int) $item['product_id']]
                    );
                    if ($inv !== null) {
                        $prev = (int) $inv['stock_quantity'];
                        $restore = (int) $item['quantity'];
                        $new = $prev + $restore;
                        Database::execute(
                            'UPDATE inventory SET stock_quantity = :newq WHERE product_id = :pid',
                            ['newq' => $new, 'pid' => (int) $item['product_id']]
                        );
                        Database::insert(
                            'INSERT INTO inventory_movements (product_id, previous_quantity, quantity_change, new_quantity, reason, reference_order_id, admin_id, notes)
                             VALUES (:pid, :prevq, :chg, :newq, :reason, :oid, :aid, :notes)',
                            [
                                'pid'    => (int) $item['product_id'],
                                'prevq'  => $prev,
                                'chg'    => $restore,
                                'newq'   => $new,
                                'reason' => 'order_cancelled',
                                'oid'    => $orderId,
                                'aid'    => $adminId,
                                'notes'  => 'Restored on cancel of ' . $order['order_number'],
                            ]
                        );
                    }
                }
            }

            Database::execute(
                "UPDATE fulfillment_tasks SET status = 'cancelled'
                 WHERE order_id = :oid AND status NOT IN ('dispatched', 'completed')",
                ['oid' => $orderId]
            );

            Database::execute(
                "UPDATE orders SET order_status = 'cancelled' WHERE id = :id",
                ['id' => $orderId]
            );

            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, :status, :note, :aid)',
                [
                    'oid'    => $orderId,
                    'status' => 'cancelled',
                    'note'   => $note !== '' ? $note : 'Order cancelled by administrator',
                    'aid'    => $adminId,
                ]
            );

            Database::commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function normalizeBdMobile(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if (!is_string($digits)) {
            return null;
        }
        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        }
        if (preg_match('/^01[3-9]\d{8}$/', $digits) === 1) {
            return $digits;
        }
        return null;
    }

    private static function generateUniqueOrderNumber(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'RK-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $exists = (int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE order_number = :no', ['no' => $candidate]);
            if ($exists === 0) {
                return $candidate;
            }
        }
        return 'RK-' . date('ymdHis') . '-' . random_int(10, 99);
    }

    private static function cleanupProof(?array $uploadedProof): void
    {
        if ($uploadedProof !== null && !empty($uploadedProof['stored_path'])) {
            $full = UploadService::resolvePrivateProofPath($uploadedProof['stored_path']);
            if ($full !== null) {
                @unlink($full);
            }
        }
    }
}

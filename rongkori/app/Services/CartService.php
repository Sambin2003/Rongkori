<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Models\Product;

/**
 * Server-Authoritative Shopping Cart Service.
 * Never trusts client-submitted prices; validates stock & coupons against MySQL.
 */
final class CartService
{
    private const SESSION_KEY = 'cart';
    private const COUPON_KEY  = 'cart_coupon';

    public static function add(int $productId, int $quantity = 1): array
    {
        $quantity = max(1, min(50, $quantity));
        $products = Product::findPublishedByIds([$productId]);

        if (!isset($products[$productId])) {
            return ['ok' => false, 'reason' => 'not_found'];
        }

        $product = $products[$productId];
        $available = Product::availableStock($product);
        if ($available <= 0) {
            return ['ok' => false, 'reason' => 'out_of_stock'];
        }

        $cart = Session::get(self::SESSION_KEY, []);
        if (!is_array($cart)) {
            $cart = [];
        }

        $existingQty = (int) ($cart[$productId]['quantity'] ?? 0);
        $newQty = min($available, min(50, $existingQty + $quantity));

        if ($newQty <= 0) {
            return ['ok' => false, 'reason' => 'out_of_stock'];
        }

        $cart[$productId] = ['quantity' => $newQty];
        Session::set(self::SESSION_KEY, $cart);

        return ['ok' => true, 'quantity' => $newQty, 'capped' => ($existingQty + $quantity) > $available];
    }

    public static function update(int $productId, int $quantity): array
    {
        $cart = Session::get(self::SESSION_KEY, []);
        if (!is_array($cart) || !isset($cart[$productId])) {
            return ['ok' => false, 'reason' => 'not_in_cart'];
        }

        if ($quantity <= 0) {
            unset($cart[$productId]);
            Session::set(self::SESSION_KEY, $cart);
            return ['ok' => true, 'removed' => true];
        }

        $products = Product::findPublishedByIds([$productId]);
        if (!isset($products[$productId])) {
            unset($cart[$productId]);
            Session::set(self::SESSION_KEY, $cart);
            return ['ok' => false, 'reason' => 'not_found'];
        }

        $available = Product::availableStock($products[$productId]);
        if ($available <= 0) {
            unset($cart[$productId]);
            Session::set(self::SESSION_KEY, $cart);
            return ['ok' => false, 'reason' => 'out_of_stock'];
        }

        $finalQty = min($available, min(50, $quantity));
        $cart[$productId] = ['quantity' => $finalQty];
        Session::set(self::SESSION_KEY, $cart);

        return ['ok' => true, 'quantity' => $finalQty, 'capped' => $quantity > $available];
    }

    public static function remove(int $productId): void
    {
        $cart = Session::get(self::SESSION_KEY, []);
        if (is_array($cart) && isset($cart[$productId])) {
            unset($cart[$productId]);
            Session::set(self::SESSION_KEY, $cart);
        }
        if (empty($cart)) {
            Session::remove(self::COUPON_KEY);
        }
    }

    public static function applyCoupon(string $code): array
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            Session::remove(self::COUPON_KEY);
            return ['ok' => false, 'reason' => 'invalid'];
        }

        $coupon = Database::fetch(
            'SELECT * FROM coupons
             WHERE code = :code
               AND is_active = 1
               AND (starts_at IS NULL OR starts_at <= NOW())
               AND (expires_at IS NULL OR expires_at >= NOW())
             LIMIT 1',
            ['code' => $cleanCode]
        );

        if ($coupon === null) {
            return ['ok' => false, 'reason' => 'invalid'];
        }

        if ($coupon['usage_limit'] !== null && (int) $coupon['times_used'] >= (int) $coupon['usage_limit']) {
            return ['ok' => false, 'reason' => 'limit_reached'];
        }

        $summary = self::summary('dhaka');
        if ($summary['subtotal'] < (float) $coupon['min_order_amount']) {
            return [
                'ok'  => false,
                'reason' => 'min_amount',
                'min' => (float) $coupon['min_order_amount'],
            ];
        }

        Session::set(self::COUPON_KEY, $cleanCode);
        return ['ok' => true, 'code' => $cleanCode];
    }

    public static function removeCoupon(): void
    {
        Session::remove(self::COUPON_KEY);
    }

    public static function summary(string $deliveryZone = 'dhaka'): array
    {
        $rawCart = Session::get(self::SESSION_KEY, []);
        if (!is_array($rawCart) || $rawCart === []) {
            return [
                'items'          => [],
                'item_count'     => 0,
                'subtotal'       => 0.00,
                'discount'       => 0.00,
                'coupon_code'    => null,
                'shipping'       => 0.00,
                'free_shipping'  => false,
                'free_threshold' => (float) SettingsService::get('free_shipping_threshold', '1200.00'),
                'total'          => 0.00,
                'delivery_zone'  => $deliveryZone,
                'adjustments'    => [],
            ];
        }

        $productIds = array_keys($rawCart);
        $products = Product::findPublishedByIds($productIds);

        $items = [];
        $updatedCart = [];
        $adjustments = [];
        $subtotal = 0.00;
        $itemCount = 0;

        foreach ($rawCart as $pid => $entry) {
            $pid = (int) $pid;
            $qty = max(1, (int) ($entry['quantity'] ?? 1));

            if (!isset($products[$pid])) {
                $adjustments[] = 'removed_unavailable';
                continue;
            }

            $product = $products[$pid];
            $available = Product::availableStock($product);
            if ($available <= 0) {
                $adjustments[] = 'removed_out_of_stock';
                continue;
            }

            if ($qty > $available) {
                $qty = $available;
                $adjustments[] = 'adjusted_stock';
            }

            $unitPrice = Product::effectivePrice($product);
            $lineTotal = round($unitPrice * $qty, 2);
            $subtotal = round($subtotal + $lineTotal, 2);
            $itemCount += $qty;

            $updatedCart[$pid] = ['quantity' => $qty];
            $items[] = [
                'product'         => $product,
                'quantity'        => $qty,
                'available_stock' => $available,
                'unit_price'      => $unitPrice,
                'line_total'      => $lineTotal,
            ];
        }

        Session::set(self::SESSION_KEY, $updatedCart);

        // Calculate coupon discount server-side
        $discount = 0.00;
        $couponCode = Session::get(self::COUPON_KEY);
        $validCouponCode = null;

        if (is_string($couponCode) && $couponCode !== '' && $subtotal > 0) {
            $coupon = Database::fetch(
                'SELECT * FROM coupons
                 WHERE code = :code
                   AND is_active = 1
                   AND (starts_at IS NULL OR starts_at <= NOW())
                   AND (expires_at IS NULL OR expires_at >= NOW())
                 LIMIT 1',
                ['code' => $couponCode]
            );

            if (
                $coupon !== null
                && ($coupon['usage_limit'] === null || (int) $coupon['times_used'] < (int) $coupon['usage_limit'])
                && $subtotal >= (float) $coupon['min_order_amount']
            ) {
                $validCouponCode = (string) $coupon['code'];
                if ($coupon['discount_type'] === 'percentage') {
                    $discount = round($subtotal * ((float) $coupon['discount_value'] / 100), 2);
                    if ($coupon['max_discount_amount'] !== null) {
                        $discount = min($discount, (float) $coupon['max_discount_amount']);
                    }
                } else {
                    $discount = min($subtotal, (float) $coupon['discount_value']);
                }
            } else {
                Session::remove(self::COUPON_KEY);
            }
        }

        // Configurable shipping calculation
        $insideDhaka = (float) SettingsService::get('shipping_inside_dhaka', '60.00');
        $outsideDhaka = (float) SettingsService::get('shipping_outside_dhaka', '120.00');
        $freeThreshold = (float) SettingsService::get('free_shipping_threshold', '1200.00');

        $netMerchandise = max(0.00, round($subtotal - $discount, 2));
        $freeShipping = $freeThreshold > 0 && $netMerchandise >= $freeThreshold;
        $shipping = $items === [] ? 0.00 : ($freeShipping ? 0.00 : ($deliveryZone === 'outside_dhaka' ? $outsideDhaka : $insideDhaka));

        $total = round($netMerchandise + $shipping, 2);

        return [
            'items'          => $items,
            'item_count'     => $itemCount,
            'subtotal'       => $subtotal,
            'discount'       => $discount,
            'coupon_code'    => $validCouponCode,
            'shipping'       => $shipping,
            'free_shipping'  => $freeShipping,
            'free_threshold' => $freeThreshold,
            'inside_dhaka'   => $insideDhaka,
            'outside_dhaka'  => $outsideDhaka,
            'total'          => $total,
            'delivery_zone'  => $deliveryZone,
            'adjustments'    => $adjustments,
        ];
    }
}

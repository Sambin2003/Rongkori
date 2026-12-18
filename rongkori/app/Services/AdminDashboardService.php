<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Aggregates KPI metrics and recent activity for the Admin Dashboard.
 */
final class AdminDashboardService
{
    public static function overview(): array
    {
        $totalOrders = (int) Database::fetchColumn('SELECT COUNT(*) FROM orders');
        $todayOrders = (int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()');
        $pendingOrders = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM orders WHERE order_status IN ('placed', 'processing', 'printing', 'quality_check', 'packed')"
        );

        $totalRevenue = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM(total_amount), 0.00) FROM orders WHERE order_status <> 'cancelled' AND payment_status IN ('paid', 'pending_verification', 'unpaid')"
        );
        $monthlyRevenue = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM(total_amount), 0.00)
             FROM orders
             WHERE order_status <> 'cancelled'
               AND YEAR(created_at) = YEAR(CURDATE())
               AND MONTH(created_at) = MONTH(CURDATE())"
        );

        $totalProducts = (int) Database::fetchColumn('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL');
        $lowStockCount = (int) Database::fetchColumn(
            "SELECT COUNT(*)
             FROM products p
             INNER JOIN inventory i ON i.product_id = p.id
             WHERE p.deleted_at IS NULL
               AND p.fulfillment_type = 'own_stock'
               AND i.stock_quantity > 0
               AND i.stock_quantity <= i.low_stock_threshold"
        );
        $outOfStockCount = (int) Database::fetchColumn(
            "SELECT COUNT(*)
             FROM products p
             INNER JOIN inventory i ON i.product_id = p.id
             WHERE p.deleted_at IS NULL
               AND p.fulfillment_type = 'own_stock'
               AND i.stock_quantity <= 0"
        );

        $pendingVerifications = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM payments WHERE status = 'pending_verification'"
        );
        $pendingPodTasks = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM fulfillment_tasks
             WHERE fulfillment_type = 'pod'
               AND status IN ('pending', 'sent_to_printer', 'printing', 'quality_check', 'ready')"
        );

        $recentOrders = Database::fetchAll(
            'SELECT id, order_number, customer_name, customer_mobile, total_amount, payment_method, payment_status, order_status, created_at
             FROM orders
             ORDER BY id DESC
             LIMIT 8'
        );

        return [
            'total_orders'          => $totalOrders,
            'today_orders'          => $todayOrders,
            'pending_orders'        => $pendingOrders,
            'total_revenue'         => $totalRevenue,
            'monthly_revenue'       => $monthlyRevenue,
            'total_products'        => $totalProducts,
            'low_stock_count'       => $lowStockCount,
            'out_of_stock_count'    => $outOfStockCount,
            'pending_verifications' => $pendingVerifications,
            'pending_pod_tasks'     => $pendingPodTasks,
            'recent_orders'         => $recentOrders,
        ];
    }
}

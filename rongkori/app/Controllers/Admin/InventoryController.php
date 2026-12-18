<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;

/**
 * Admin Inventory & Stock Movement Audit Controller (Transactional Updates)
 */
final class InventoryController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $items = Database::fetchAll(
            "SELECT p.id, p.sku, p.title_bn, p.title_en, p.fulfillment_type, p.status,
                    COALESCE(i.stock_quantity, 0) AS stock_quantity,
                    COALESCE(i.reserved_quantity, 0) AS reserved_quantity,
                    COALESCE(i.low_stock_threshold, 5) AS low_stock_threshold
             FROM products p
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.deleted_at IS NULL
             ORDER BY (p.fulfillment_type = 'own_stock') DESC, stock_quantity ASC, p.id DESC"
        );

        $movements = Database::fetchAll(
            'SELECT m.*, p.sku, p.title_bn, p.title_en, a.full_name AS admin_name
             FROM inventory_movements m
             INNER JOIN products p ON p.id = m.product_id
             LEFT JOIN admins a ON a.id = m.admin_id
             ORDER BY m.id DESC
             LIMIT 30'
        );

        $this->renderAdmin('admin/inventory/index', [
            'pageTitle' => Lang::get('admin.inventory'),
            'activeNav' => 'inventory',
            'items'     => $items,
            'movements' => $movements,
        ]);
    }

    public function adjust(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $productId = (int) $request->post('product_id', 0);
        $mode = (string) $request->post('mode', 'add');
        $qty = max(0, (int) $request->post('quantity', 0));
        $reason = trim((string) $request->post('reason', 'manual_adjustment'));
        $notes = trim((string) $request->post('notes', ''));

        if ($productId <= 0 || !in_array($mode, ['add', 'remove', 'set'], true)) {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/inventory');
        }

        Database::beginTransaction();
        try {
            $inv = Database::fetch(
                'SELECT * FROM inventory WHERE product_id = :pid FOR UPDATE',
                ['pid' => $productId]
            );

            if ($inv === null) {
                Database::insert(
                    'INSERT INTO inventory (product_id, stock_quantity, reserved_quantity, low_stock_threshold) VALUES (:pid, 0, 0, 5)',
                    ['pid' => $productId]
                );
                $prevQty = 0;
            } else {
                $prevQty = (int) $inv['stock_quantity'];
            }

            $newQty = match ($mode) {
                'add'    => $prevQty + $qty,
                'remove' => max(0, $prevQty - $qty),
                'set'    => $qty,
            };

            $change = $newQty - $prevQty;

            Database::execute(
                'UPDATE inventory SET stock_quantity = :newq WHERE product_id = :pid',
                ['newq' => $newQty, 'pid' => $productId]
            );

            Database::insert(
                'INSERT INTO inventory_movements (product_id, previous_quantity, quantity_change, new_quantity, reason, admin_id, notes)
                 VALUES (:pid, :prevq, :chg, :newq, :reason, :aid, :notes)',
                [
                    'pid'    => $productId,
                    'prevq'  => $prevQty,
                    'chg'    => $change,
                    'newq'   => $newQty,
                    'reason' => $reason !== '' ? $reason : 'manual_adjustment',
                    'aid'    => AdminAuthService::id(),
                    'notes'  => $notes !== '' ? $notes : null,
                ]
            );

            Database::commit();
            Session::flash('success', Lang::get('admin.stock_adjusted'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/inventory');
    }
}

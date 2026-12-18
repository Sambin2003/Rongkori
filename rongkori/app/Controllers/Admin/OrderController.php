<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;
use App\Services\OrderService;

/**
 * Admin Order Management & Invoice Controller
 */
final class OrderController extends AdminBaseController
{
    public const ALLOWED_STATUSES = [
        'placed', 'processing', 'printing', 'quality_check', 'packed', 'shipped', 'delivered', 'cancelled',
    ];

    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_orders');

        $q = trim((string) $request->query('q', ''));
        $orderStatus = trim((string) $request->query('order_status', ''));
        $paymentStatus = trim((string) $request->query('payment_status', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $where = ['1=1'];
        $bind = [];

        if ($q !== '') {
            $where[] = '(o.order_number LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_mobile LIKE :q3)';
            $like = '%' . $q . '%';
            $bind['q1'] = $like;
            $bind['q2'] = $like;
            $bind['q3'] = $like;
        }
        if ($orderStatus !== '' && in_array($orderStatus, self::ALLOWED_STATUSES, true)) {
            $where[] = 'o.order_status = :ostatus';
            $bind['ostatus'] = $orderStatus;
        }
        if ($paymentStatus !== '') {
            $where[] = 'o.payment_status = :pstatus';
            $bind['pstatus'] = $paymentStatus;
        }
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'DATE(o.created_at) >= :dfrom';
            $bind['dfrom'] = $dateFrom;
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'DATE(o.created_at) <= :dto';
            $bind['dto'] = $dateTo;
        }

        $orders = Database::fetchAll(
            'SELECT o.*,
                    (SELECT COUNT(*) FROM fulfillment_tasks ft WHERE ft.order_id = o.id AND ft.fulfillment_type = \'pod\') AS pod_count
             FROM orders o
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY o.id DESC
             LIMIT 100',
            $bind
        );

        $this->renderAdmin('admin/orders/index', [
            'pageTitle' => Lang::get('admin.orders'),
            'activeNav' => 'orders',
            'orders'    => $orders,
            'filters'   => compact('q', 'orderStatus', 'paymentStatus', 'dateFrom', 'dateTo'),
        ]);
    }

    public function show(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_orders');
        $id = (int) ($params['id'] ?? 0);

        $order = Database::fetch('SELECT * FROM orders WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($order === null) {
            Response::abort(404);
            return;
        }

        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC', ['oid' => $id]);
        $payments = Database::fetchAll('SELECT * FROM payments WHERE order_id = :oid ORDER BY id DESC', ['oid' => $id]);
        $proofs = Database::fetchAll(
            'SELECT pp.*, p.id AS payment_id
             FROM payment_proofs pp
             INNER JOIN payments p ON p.id = pp.payment_id
             WHERE p.order_id = :oid
             ORDER BY pp.id DESC',
            ['oid' => $id]
        );
        $history = Database::fetchAll(
            'SELECT h.*, a.full_name AS admin_name
             FROM order_status_history h
             LEFT JOIN admins a ON a.id = h.changed_by_admin_id
             WHERE h.order_id = :oid
             ORDER BY h.id DESC',
            ['oid' => $id]
        );
        $tasks = Database::fetchAll(
            'SELECT ft.*, oi.product_title_bn, oi.product_title_en, oi.sku, oi.quantity, pp.name AS partner_name
             FROM fulfillment_tasks ft
             INNER JOIN order_items oi ON oi.id = ft.order_item_id
             LEFT JOIN printing_partners pp ON pp.id = ft.printing_partner_id
             WHERE ft.order_id = :oid
             ORDER BY ft.id ASC',
            ['oid' => $id]
        );
        $shipments = Database::fetchAll(
            'SELECT se.*, c.tracking_url_template
             FROM shipping_events se
             LEFT JOIN couriers c ON c.id = se.courier_id
             WHERE se.order_id = :oid
             ORDER BY se.id DESC',
            ['oid' => $id]
        );
        $partners = Database::fetchAll('SELECT id, name FROM printing_partners WHERE is_active = 1 ORDER BY name ASC');
        $couriers = Database::fetchAll('SELECT id, name, tracking_url_template FROM couriers WHERE is_active = 1 ORDER BY name ASC');

        $this->renderAdmin('admin/orders/show', [
            'pageTitle'        => Lang::get('admin.order_detail') . ' #' . $order['order_number'],
            'activeNav'        => 'orders',
            'order'            => $order,
            'items'            => $items,
            'payments'         => $payments,
            'proofs'           => $proofs,
            'history'          => $history,
            'tasks'            => $tasks,
            'shipments'        => $shipments,
            'partners'         => $partners,
            'couriers'         => $couriers,
            'taskStatuses'     => \App\Services\FulfillmentService::TASK_STATUSES,
            'deliveryStatuses' => \App\Services\FulfillmentService::DELIVERY_STATUSES,
        ]);
    }

    public function updateStatus(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_orders');
        $id = (int) ($params['id'] ?? 0);

        $newStatus = trim((string) $request->post('order_status', ''));
        $note = trim((string) $request->post('note', ''));
        $internalNotes = trim((string) $request->post('internal_notes', ''));

        if ($newStatus === 'cancelled') {
            $res = OrderService::cancelOrderByAdmin($id, (int) AdminAuthService::id(), $note);
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? Lang::get('admin.saved_ok') : Lang::get('errors.404_heading'));
            Response::redirect('/admin/orders/' . $id);
        }

        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/orders/' . $id);
        }

        Database::beginTransaction();
        try {
            $order = Database::fetch('SELECT id, order_status FROM orders WHERE id = :id FOR UPDATE', ['id' => $id]);
            if ($order === null) {
                Database::rollBack();
                Response::abort(404);
                return;
            }

            Database::execute(
                'UPDATE orders SET order_status = :status, internal_notes = :inotes WHERE id = :id',
                [
                    'status' => $newStatus,
                    'inotes' => $internalNotes !== '' ? $internalNotes : null,
                    'id'     => $id,
                ]
            );

            if ($order['order_status'] !== $newStatus || $note !== '') {
                Database::insert(
                    'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                     VALUES (:oid, :status, :note, :aid)',
                    [
                        'oid'    => $id,
                        'status' => $newStatus,
                        'note'   => $note !== '' ? $note : 'Status updated to ' . $newStatus,
                        'aid'    => AdminAuthService::id(),
                    ]
                );
            }

            Database::commit();
            Session::flash('success', Lang::get('admin.saved_ok'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/orders/' . $id);
    }

    public function invoice(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_orders');
        $id = (int) ($params['id'] ?? 0);

        $order = Database::fetch('SELECT * FROM orders WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($order === null) {
            Response::abort(404);
            return;
        }

        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC', ['oid' => $id]);

        $this->renderAdmin('admin/orders/invoice', [
            'pageTitle' => 'Invoice ' . $order['order_number'],
            'order'     => $order,
            'items'     => $items,
        ], null);
    }
}

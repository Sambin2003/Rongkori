<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;
use App\Services\FulfillmentService;

/**
 * Admin POD & Own-Stock Fulfillment Queue Controller
 */
final class FulfillmentController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');

        $typeFilter = trim((string) $request->query('type', 'all'));
        $statusFilter = trim((string) $request->query('status', 'open'));

        $where = ["o.order_status <> 'cancelled'"];
        $bind = [];

        if (in_array($typeFilter, ['pod', 'own_stock'], true)) {
            $where[] = 'ft.fulfillment_type = :ftype';
            $bind['ftype'] = $typeFilter;
        }

        if ($statusFilter === 'open') {
            $where[] = "ft.status IN ('pending', 'sent_to_printer', 'printing', 'quality_check', 'ready')";
        } elseif ($statusFilter !== 'all' && in_array($statusFilter, FulfillmentService::TASK_STATUSES, true)) {
            $where[] = 'ft.status = :fstatus';
            $bind['fstatus'] = $statusFilter;
        }

        $tasks = Database::fetchAll(
            'SELECT ft.*,
                    o.order_number, o.customer_name, o.customer_mobile, o.district, o.order_status, o.payment_status,
                    oi.sku, oi.product_title_bn, oi.product_title_en, oi.quantity,
                    pp.name AS partner_name
             FROM fulfillment_tasks ft
             INNER JOIN orders o ON o.id = ft.order_id
             INNER JOIN order_items oi ON oi.id = ft.order_item_id
             LEFT JOIN printing_partners pp ON pp.id = ft.printing_partner_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ft.id DESC
             LIMIT 120',
            $bind
        );

        $partners = Database::fetchAll(
            'SELECT id, name, mobile FROM printing_partners WHERE is_active = 1 ORDER BY name ASC'
        );

        $this->renderAdmin('admin/fulfillment/index', [
            'pageTitle'    => Lang::get('admin.fulfillment'),
            'activeNav'    => 'fulfillment',
            'tasks'        => $tasks,
            'partners'     => $partners,
            'typeFilter'   => $typeFilter,
            'statusFilter' => $statusFilter,
            'statuses'     => FulfillmentService::TASK_STATUSES,
        ]);
    }

    public function updateTask(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');
        $taskId = (int) ($params['id'] ?? 0);

        $res = FulfillmentService::updateTask($taskId, $request->post(), (int) AdminAuthService::id());
        if ($res['ok']) {
            Session::flash('success', Lang::get('admin.saved_ok'));
        } else {
            Session::flash('error', Lang::get('validation.required'));
        }

        Response::redirect($this->safeRedirect($request->post('redirect_to', '/admin/fulfillment')));
    }

    private function safeRedirect(mixed $raw): string
    {
        $path = is_string($raw) ? trim($raw) : '';
        $prefix = base_url_prefix();
        if ($prefix !== '' && str_starts_with($path, $prefix . '/')) {
            $path = substr($path, strlen($prefix));
        }
        if (str_starts_with($path, '/admin/')) {
            return $path;
        }
        return '/admin/fulfillment';
    }
}

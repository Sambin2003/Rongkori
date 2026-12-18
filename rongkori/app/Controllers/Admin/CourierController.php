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
 * Admin Couriers CRUD & Order Dispatch / Delivery Tracking Controller
 */
final class CourierController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');

        $couriers = Database::fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM shipping_events se WHERE se.courier_id = c.id) AS total_shipments
             FROM couriers c
             ORDER BY c.is_active DESC, c.name ASC'
        );

        $shipments = Database::fetchAll(
            'SELECT se.*, o.order_number, o.customer_name, o.customer_mobile, o.district, c.tracking_url_template
             FROM shipping_events se
             INNER JOIN orders o ON o.id = se.order_id
             LEFT JOIN couriers c ON c.id = se.courier_id
             ORDER BY se.id DESC
             LIMIT 60'
        );

        $this->renderAdmin('admin/couriers/index', [
            'pageTitle'        => Lang::get('admin.couriers'),
            'activeNav'        => 'couriers',
            'couriers'         => $couriers,
            'shipments'        => $shipments,
            'deliveryStatuses' => FulfillmentService::DELIVERY_STATUSES,
        ]);
    }

    public function storeCourier(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');

        $name = trim((string) $request->post('name', ''));
        $template = trim((string) $request->post('tracking_url_template', ''));
        $contact = trim((string) $request->post('contact_number', ''));

        if ($name === '') {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/couriers');
        }

        if ($template !== '' && !str_starts_with($template, 'https://') && !str_starts_with($template, 'http://')) {
            Session::flash('error', Lang::get('admin.invalid_tracking_url'));
            Response::redirect('/admin/couriers');
        }

        Database::insert(
            'INSERT INTO couriers (name, tracking_url_template, contact_number, is_active)
             VALUES (:name, :tpl, :contact, 1)',
            [
                'name'    => $name,
                'tpl'     => $template !== '' ? $template : null,
                'contact' => $contact !== '' ? $contact : null,
            ]
        );

        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/couriers');
    }

    public function toggleCourier(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE couriers SET is_active = 1 - is_active WHERE id = :id', ['id' => $id]);
        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/couriers');
    }

    public function dispatchOrder(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');
        $orderId = (int) ($params['id'] ?? 0);

        $res = FulfillmentService::dispatchOrder($orderId, $request->post(), (int) AdminAuthService::id());
        if ($res['ok']) {
            Session::flash('success', Lang::get('admin.dispatch_saved'));
        } else {
            Session::flash('error', Lang::get('validation.required'));
        }

        Response::redirect('/admin/orders/' . $orderId);
    }

    public function updateShipment(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_fulfillment');
        $eventId = (int) ($params['id'] ?? 0);
        $status = trim((string) $request->post('delivery_status', ''));
        $notes = trim((string) $request->post('delivery_notes', ''));

        $res = FulfillmentService::updateShipmentEvent($eventId, $status, $notes, (int) AdminAuthService::id());
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? Lang::get('admin.saved_ok') : Lang::get('validation.required'));

        $redirectTo = $this->safeRedirect($request->post('redirect_to', '/admin/couriers'));
        Response::redirect($redirectTo);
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
        return '/admin/couriers';
    }
}

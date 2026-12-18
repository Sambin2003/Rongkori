<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;

/**
 * Admin Customer Management Controller
 */
final class CustomerController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_orders');

        $q = trim((string) $request->query('q', ''));
        $where = '1=1';
        $bind = [];

        if ($q !== '') {
            $where = '(full_name LIKE :q1 OR mobile LIKE :q2 OR email LIKE :q3)';
            $like = '%' . $q . '%';
            $bind['q1'] = $like;
            $bind['q2'] = $like;
            $bind['q3'] = $like;
        }

        $customers = Database::fetchAll(
            "SELECT * FROM customers WHERE {$where} ORDER BY total_spent DESC, id DESC LIMIT 100",
            $bind
        );

        $this->renderAdmin('admin/customers/index', [
            'pageTitle' => Lang::get('admin.customers'),
            'activeNav' => 'customers',
            'customers' => $customers,
            'searchQ'   => $q,
        ]);
    }

    public function show(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_orders');
        $id = (int) ($params['id'] ?? 0);

        $customer = Database::fetch('SELECT * FROM customers WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($customer === null) {
            Response::abort(404);
            return;
        }

        $addresses = Database::fetchAll('SELECT * FROM customer_addresses WHERE customer_id = :cid ORDER BY id DESC', ['cid' => $id]);
        $orders = Database::fetchAll('SELECT * FROM orders WHERE customer_id = :cid ORDER BY id DESC', ['cid' => $id]);

        $this->renderAdmin('admin/customers/show', [
            'pageTitle' => $customer['full_name'],
            'activeNav' => 'customers',
            'customer'  => $customer,
            'addresses' => $addresses,
            'orders'    => $orders,
        ]);
    }
}

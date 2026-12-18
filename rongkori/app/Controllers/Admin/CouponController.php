<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Admin Coupons & Discounts Controller
 */
final class CouponController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $coupons = Database::fetchAll('SELECT * FROM coupons ORDER BY id DESC');

        $this->renderAdmin('admin/coupons/index', [
            'pageTitle' => Lang::get('admin.coupons'),
            'activeNav' => 'coupons',
            'coupons'   => $coupons,
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');

        $code = strtoupper(trim((string) $request->post('code', '')));
        $type = $request->post('discount_type', 'fixed') === 'percentage' ? 'percentage' : 'fixed';
        $value = round((float) $request->post('discount_value', 0), 2);
        $minOrder = round(max(0, (float) $request->post('min_order_amount', 0)), 2);
        $maxDiscRaw = trim((string) $request->post('max_discount_amount', ''));
        $maxDisc = $maxDiscRaw !== '' ? round((float) $maxDiscRaw, 2) : null;
        $usageLimitRaw = trim((string) $request->post('usage_limit', ''));
        $usageLimit = $usageLimitRaw !== '' ? max(1, (int) $usageLimitRaw) : null;
        $perCust = max(1, (int) $request->post('per_customer_limit', 1));
        $expiresRaw = trim((string) $request->post('expires_at', ''));
        $expiresAt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresRaw) === 1
            ? $expiresRaw . ' 23:59:59'
            : null;

        if ($code === '' || $value <= 0) {
            Session::flash('error', Lang::get('validation.required'));
            Response::redirect('/admin/coupons');
        }

        try {
            Database::insert(
                'INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount_amount, usage_limit, per_customer_limit, expires_at, is_active)
                 VALUES (:code, :dtype, :dval, :min_ord, :max_disc, :ulimit, :pclimit, :exp, 1)',
                [
                    'code'     => $code,
                    'dtype'    => $type,
                    'dval'     => $value,
                    'min_ord'  => $minOrder,
                    'max_disc' => $maxDisc,
                    'ulimit'   => $usageLimit,
                    'pclimit'  => $perCust,
                    'exp'      => $expiresAt,
                ]
            );
            Session::flash('success', Lang::get('admin.saved_ok'));
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/coupons');
    }

    public function toggle(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE coupons SET is_active = 1 - is_active WHERE id = :id', ['id' => $id]);
        Session::flash('success', Lang::get('admin.saved_ok'));
        Response::redirect('/admin/coupons');
    }

    public function delete(Request $request, array $params = []): void
    {
        $this->requirePermission('manage_catalog');
        $id = (int) ($params['id'] ?? 0);
        Database::execute('DELETE FROM coupons WHERE id = :id', ['id' => $id]);
        Session::flash('success', Lang::get('admin.deleted_ok'));
        Response::redirect('/admin/coupons');
    }
}

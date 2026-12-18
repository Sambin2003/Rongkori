<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CartService;

/**
 * Shopping Cart Controller (Server-Authoritative Stock & Price Validation)
 */
final class CartController extends BaseController
{
    public function index(Request $request, array $params = []): void
    {
        $zone = (string) $request->query('zone', Session::get('delivery_zone', 'dhaka'));
        if (!in_array($zone, ['dhaka', 'outside_dhaka'], true)) {
            $zone = 'dhaka';
        }
        Session::set('delivery_zone', $zone);

        $summary = CartService::summary($zone);

        $this->render('cart/index', [
            'pageTitle' => Lang::get('cart.title'),
            'summary'   => $summary,
        ]);
    }

    public function add(Request $request, array $params = []): void
    {
        $productId = (int) $request->post('product_id', 0);
        $quantity = max(1, (int) $request->post('quantity', 1));
        $redirectTo = trim((string) $request->post('redirect_to', '/cart'));

        $result = CartService::add($productId, $quantity);
        if (!$result['ok']) {
            $msgKey = $result['reason'] === 'out_of_stock' ? 'cart.out_of_stock_msg' : 'errors.404_heading';
            Session::flash('error', Lang::get($msgKey));
        } else {
            Session::flash('success', !empty($result['capped']) ? Lang::get('cart.stock_capped_msg') : Lang::get('cart.added_msg'));
        }

        $prefix = base_url_prefix();
        if ($prefix !== '' && str_starts_with($redirectTo, $prefix . '/')) {
            $redirectTo = substr($redirectTo, strlen($prefix));
        }

        $safeTarget = str_starts_with($redirectTo, '/') && !str_starts_with($redirectTo, '//') ? $redirectTo : '/cart';
        Response::redirect($safeTarget);
    }

    public function update(Request $request, array $params = []): void
    {
        $productId = (int) $request->post('product_id', 0);
        $quantity = (int) $request->post('quantity', 1);

        $result = CartService::update($productId, $quantity);
        if ($result['ok']) {
            $msg = !empty($result['removed'])
                ? Lang::get('cart.removed_msg')
                : (!empty($result['capped']) ? Lang::get('cart.stock_capped_msg') : Lang::get('cart.updated_msg'));
            Session::flash('success', $msg);
        } elseif (($result['reason'] ?? '') === 'out_of_stock') {
            Session::flash('error', Lang::get('cart.out_of_stock_msg'));
        }

        Response::redirect('/cart');
    }

    public function remove(Request $request, array $params = []): void
    {
        $productId = (int) $request->post('product_id', 0);
        CartService::remove($productId);
        Session::flash('success', Lang::get('cart.removed_msg'));
        Response::redirect('/cart');
    }

    public function coupon(Request $request, array $params = []): void
    {
        $action = (string) $request->post('action', 'apply');
        if ($action === 'remove') {
            CartService::removeCoupon();
            Session::flash('success', Lang::get('cart.updated_msg'));
            Response::redirect('/cart');
        }

        $code = (string) $request->post('coupon_code', '');
        $res = CartService::applyCoupon($code);

        if ($res['ok']) {
            Session::flash('success', Lang::get('cart.coupon_applied', ['code' => $res['code']]));
        } elseif (($res['reason'] ?? '') === 'min_amount') {
            Session::flash('error', Lang::get('cart.coupon_min', ['amount' => money((float) $res['min'])]));
        } elseif (($res['reason'] ?? '') === 'limit_reached') {
            Session::flash('error', Lang::get('cart.coupon_limit'));
        } else {
            Session::flash('error', Lang::get('cart.coupon_invalid'));
        }

        Response::redirect('/cart');
    }
}

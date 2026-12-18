<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CartService;
use App\Services\OrderService;

/**
 * Guest Checkout & Order Confirmation Controller
 */
final class CheckoutController extends BaseController
{
    public function index(Request $request, array $params = []): void
    {
        $zone = (string) Session::get('delivery_zone', 'dhaka');
        $summary = CartService::summary($zone);

        if (empty($summary['items'])) {
            Session::flash('error', Lang::get('cart.empty_title'));
            Response::redirect('/cart');
        }

        $old = Session::getFlash('checkout_old', []);
        if (!is_array($old)) {
            $old = [];
        }

        $this->render('checkout/index', [
            'pageTitle' => Lang::get('checkout.title'),
            'summary'   => $summary,
            'divisions' => $this->divisionLabels(),
            'old'       => $old,
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $post = $request->post();
        Session::flash('checkout_old', $post);

        $proofFile = $_FILES['payment_proof'] ?? null;
        $res = OrderService::placeGuestOrder(
            $post,
            is_array($proofFile) ? $proofFile : null,
            $request->ip()
        );

        if (!$res['ok']) {
            $reason = (string) ($res['reason'] ?? 'validation');
            $msg = match ($reason) {
                'empty_cart'         => Lang::get('cart.empty_title'),
                'insufficient_stock',
                'unavailable_item'   => Lang::get('checkout.err_stock'),
                'missing_trx_id'     => Lang::get('checkout.err_trx_required'),
                'invalid_proof'      => Lang::get('admin.upload_invalid'),
                'invalid_email'      => Lang::get('checkout.err_email'),
                default              => Lang::get('checkout.err_validation'),
            };
            Session::flash('error', $msg);
            Response::redirect($reason === 'empty_cart' || $reason === 'insufficient_stock' ? '/cart' : '/checkout');
        }

        Session::getFlash('checkout_old'); // Clear old input on success
        Response::redirect('/order-confirmation/' . $res['order_uuid']);
    }

    public function confirmation(Request $request, array $params = []): void
    {
        $uuid = trim((string) ($params['uuid'] ?? ''));
        $tokenParam = trim((string) $request->query('token', ''));

        $order = Database::fetch(
            'SELECT * FROM orders WHERE order_uuid = :uuid LIMIT 1',
            ['uuid' => $uuid]
        );

        if ($order === null) {
            Response::abort(404);
            return;
        }

        // Security check: only authorized session OR valid tracking token can view confirmation
        $authorized = Session::get('authorized_orders', []);
        $hasSessionAuth = is_array($authorized) && isset($authorized[$uuid]) && hash_equals((string) $authorized[$uuid], (string) $order['tracking_token']);
        $hasTokenAuth = $tokenParam !== '' && hash_equals((string) $order['tracking_token'], $tokenParam);

        if (!$hasSessionAuth && !$hasTokenAuth) {
            Response::abort(404);
            return;
        }

        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = :oid', ['oid' => (int) $order['id']]);
        $payment = Database::fetch('SELECT * FROM payments WHERE order_id = :oid ORDER BY id DESC LIMIT 1', ['oid' => (int) $order['id']]);

        $this->render('checkout/confirmation', [
            'pageTitle' => Lang::get('checkout.confirm_title'),
            'order'     => $order,
            'items'     => $items,
            'payment'   => $payment,
        ]);
    }

    private function divisionLabels(): array
    {
        return [
            'Dhaka'      => Lang::isBn() ? 'ঢাকা' : 'Dhaka',
            'Chattogram' => Lang::isBn() ? 'চট্টগ্রাম' : 'Chattogram',
            'Rajshahi'   => Lang::isBn() ? 'রাজশাহী' : 'Rajshahi',
            'Khulna'     => Lang::isBn() ? 'খুলনা' : 'Khulna',
            'Barishal'   => Lang::isBn() ? 'বরিশাল' : 'Barishal',
            'Sylhet'     => Lang::isBn() ? 'সিলেট' : 'Sylhet',
            'Rangpur'    => Lang::isBn() ? 'রংপুর' : 'Rangpur',
            'Mymensingh' => Lang::isBn() ? 'ময়মনসিংহ' : 'Mymensingh',
        ];
    }
}

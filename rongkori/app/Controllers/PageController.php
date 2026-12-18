<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Models\StaticPage;
use App\Services\FulfillmentService;
use App\Services\OrderService;

/**
 * Editable CMS Static Pages & Secure Live Order Tracking Controller
 */
final class PageController extends BaseController
{
    public function show(Request $request, array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $page = StaticPage::findPublishedBySlug($slug);

        if ($page === null) {
            Response::abort(404);
            return;
        }

        $this->render('pages/show', [
            'pageTitle'       => localized($page, 'title'),
            'metaDescription' => Lang::isBn() ? ($page['meta_desc_bn'] ?? '') : ($page['meta_desc_en'] ?? ''),
            'page'            => $page,
        ]);
    }

    public function trackOrder(Request $request, array $params = []): void
    {
        $orderNumber = strtoupper(trim((string) $request->query('order_number', '')));
        $verifier = trim((string) $request->query('verifier', ''));
        $searched = ($orderNumber !== '' || $verifier !== '');

        $order = null;
        $items = [];
        $history = [];
        $shipments = [];
        $hasPod = false;

        if ($orderNumber !== '' && $verifier !== '') {
            $candidate = Database::fetch(
                'SELECT id, order_number, tracking_token, customer_name, customer_mobile,
                        division, district, upazila_thana, total_amount,
                        payment_method, payment_status, order_status, created_at
                 FROM orders
                 WHERE order_number = :ord_no
                 LIMIT 1',
                ['ord_no' => $orderNumber]
            );

            if ($candidate !== null) {
                $normalizedInputMobile = OrderService::normalizeBdMobile($verifier);
                $mobileMatches = $normalizedInputMobile !== null
                    && hash_equals((string) $candidate['customer_mobile'], $normalizedInputMobile);
                $tokenMatches = hash_equals((string) $candidate['tracking_token'], $verifier);

                if ($mobileMatches || $tokenMatches) {
                    $order = $candidate;

                    $items = Database::fetchAll(
                        'SELECT oi.product_title_bn, oi.product_title_en, oi.quantity, oi.fulfillment_type, oi.line_total,
                                ft.status AS task_status
                         FROM order_items oi
                         LEFT JOIN fulfillment_tasks ft ON ft.order_item_id = oi.id
                         WHERE oi.order_id = :oid
                         ORDER BY oi.id ASC',
                        ['oid' => (int) $order['id']]
                    );

                    foreach ($items as $it) {
                        if ($it['fulfillment_type'] === 'pod') {
                            $hasPod = true;
                            break;
                        }
                    }

                    $history = Database::fetchAll(
                        'SELECT status, note, created_at
                         FROM order_status_history
                         WHERE order_id = :oid
                         ORDER BY id DESC',
                        ['oid' => (int) $order['id']]
                    );

                    $rawShipments = Database::fetchAll(
                        'SELECT se.courier_name, se.tracking_number, se.dispatch_date, se.delivery_status,
                                se.delivery_notes, c.tracking_url_template
                         FROM shipping_events se
                         LEFT JOIN couriers c ON c.id = se.courier_id
                         WHERE se.order_id = :oid
                         ORDER BY se.id DESC',
                        ['oid' => (int) $order['id']]
                    );

                    foreach ($rawShipments as $sh) {
                        $sh['tracking_url'] = FulfillmentService::buildCourierTrackingUrl(
                            $sh['tracking_url_template'] ?? null,
                            $sh['tracking_number'] ?? null
                        );
                        $shipments[] = $sh;
                    }
                }
            }
        }

        $this->render('pages/track-order', [
            'pageTitle'   => Lang::get('tracking.title'),
            'orderNumber' => $orderNumber,
            'verifier'    => $verifier,
            'searched'    => $searched,
            'order'       => $order,
            'items'       => $items,
            'history'     => $history,
            'shipments'   => $shipments,
            'hasPod'      => $hasPod,
        ]);
    }
}

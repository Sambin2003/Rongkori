<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuthService;
use App\Services\UploadService;

/**
 * Admin Payment Verification, COD Collection, Refund & Private Proof Streaming
 */
final class PaymentController extends AdminBaseController
{
    public function index(Request $request, array $params = []): void
    {
        $this->requirePermission('verify_payments');

        $statusFilter = trim((string) $request->query('status', 'pending_verification'));
        $where = '1=1';
        $bind = [];

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $where = 'p.status = :status';
            $bind['status'] = $statusFilter;
        }

        $payments = Database::fetchAll(
            "SELECT p.*, o.order_number, o.customer_name, o.customer_mobile, o.order_status,
                    (SELECT pp.id FROM payment_proofs pp WHERE pp.payment_id = p.id ORDER BY pp.id DESC LIMIT 1) AS proof_id
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             WHERE {$where}
             ORDER BY p.id DESC
             LIMIT 100",
            $bind
        );

        $this->renderAdmin('admin/payments/index', [
            'pageTitle'    => Lang::get('admin.payments'),
            'activeNav'    => 'payments',
            'payments'     => $payments,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function approve(Request $request, array $params = []): void
    {
        $this->requirePermission('verify_payments');
        $paymentId = (int) ($params['id'] ?? 0);
        $adminId = (int) AdminAuthService::id();

        Database::beginTransaction();
        try {
            $payment = Database::fetch('SELECT * FROM payments WHERE id = :id FOR UPDATE', ['id' => $paymentId]);
            if ($payment === null) {
                Database::rollBack();
                Response::abort(404);
                return;
            }

            $order = Database::fetch('SELECT id, order_status FROM orders WHERE id = :oid FOR UPDATE', ['oid' => (int) $payment['order_id']]);

            Database::execute(
                "UPDATE payments SET status = 'paid', verified_by_admin_id = :aid, verified_at = NOW(), rejection_reason = NULL WHERE id = :id",
                ['aid' => $adminId, 'id' => $paymentId]
            );

            $nextOrderStatus = ($order && $order['order_status'] === 'placed') ? 'processing' : ($order['order_status'] ?? 'processing');
            Database::execute(
                "UPDATE orders SET payment_status = 'paid', order_status = :ostatus WHERE id = :oid",
                ['ostatus' => $nextOrderStatus, 'oid' => (int) $payment['order_id']]
            );

            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, :status, :note, :aid)',
                [
                    'oid'    => (int) $payment['order_id'],
                    'status' => $nextOrderStatus,
                    'note'   => 'Payment verified and approved by admin',
                    'aid'    => $adminId,
                ]
            );

            Database::commit();
            Session::flash('success', Lang::get('admin.payment_approved'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($this->safeBack('/admin/payments'));
    }

    public function reject(Request $request, array $params = []): void
    {
        $this->requirePermission('verify_payments');
        $paymentId = (int) ($params['id'] ?? 0);
        $reason = trim((string) $request->post('rejection_reason', 'Transaction could not be verified'));
        $adminId = (int) AdminAuthService::id();

        Database::beginTransaction();
        try {
            $payment = Database::fetch('SELECT * FROM payments WHERE id = :id FOR UPDATE', ['id' => $paymentId]);
            if ($payment === null) {
                Database::rollBack();
                Response::abort(404);
                return;
            }

            $order = Database::fetch('SELECT order_status FROM orders WHERE id = :oid FOR UPDATE', ['oid' => (int) $payment['order_id']]);

            Database::execute(
                "UPDATE payments SET status = 'rejected', verified_by_admin_id = :aid, verified_at = NOW(), rejection_reason = :reason WHERE id = :id",
                ['aid' => $adminId, 'reason' => $reason, 'id' => $paymentId]
            );

            Database::execute(
                "UPDATE orders SET payment_status = 'rejected' WHERE id = :oid",
                ['oid' => (int) $payment['order_id']]
            );

            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, :status, :note, :aid)',
                [
                    'oid'    => (int) $payment['order_id'],
                    'status' => $order['order_status'] ?? 'placed',
                    'note'   => 'Payment rejected: ' . $reason,
                    'aid'    => $adminId,
                ]
            );

            Database::commit();
            Session::flash('success', Lang::get('admin.payment_rejected'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($this->safeBack('/admin/payments'));
    }

    public function collectCod(Request $request, array $params = []): void
    {
        $this->requirePermission('verify_payments');
        $paymentId = (int) ($params['id'] ?? 0);
        $adminId = (int) AdminAuthService::id();

        Database::beginTransaction();
        try {
            $payment = Database::fetch("SELECT * FROM payments WHERE id = :id AND method = 'cod' FOR UPDATE", ['id' => $paymentId]);
            if ($payment === null) {
                Database::rollBack();
                Response::abort(404);
                return;
            }

            Database::execute(
                "UPDATE payments SET status = 'paid', verified_by_admin_id = :aid, verified_at = NOW() WHERE id = :id",
                ['aid' => $adminId, 'id' => $paymentId]
            );
            Database::execute(
                "UPDATE orders SET payment_status = 'paid' WHERE id = :oid",
                ['oid' => (int) $payment['order_id']]
            );
            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, (SELECT order_status FROM orders WHERE id = :oid2), :note, :aid)',
                [
                    'oid'  => (int) $payment['order_id'],
                    'oid2' => (int) $payment['order_id'],
                    'note' => 'COD cash payment marked as collected',
                    'aid'  => $adminId,
                ]
            );

            Database::commit();
            Session::flash('success', Lang::get('admin.saved_ok'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($this->safeBack('/admin/payments'));
    }

    public function refund(Request $request, array $params = []): void
    {
        $this->requirePermission('verify_payments');
        $paymentId = (int) ($params['id'] ?? 0);
        $note = trim((string) $request->post('note', 'Payment refunded'));
        $adminId = (int) AdminAuthService::id();

        Database::beginTransaction();
        try {
            $payment = Database::fetch('SELECT * FROM payments WHERE id = :id FOR UPDATE', ['id' => $paymentId]);
            if ($payment === null) {
                Database::rollBack();
                Response::abort(404);
                return;
            }

            Database::execute(
                "UPDATE payments SET status = 'refunded', verified_by_admin_id = :aid, verified_at = NOW() WHERE id = :id",
                ['aid' => $adminId, 'id' => $paymentId]
            );
            Database::execute(
                "UPDATE orders SET payment_status = 'refunded' WHERE id = :oid",
                ['oid' => (int) $payment['order_id']]
            );
            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, (SELECT order_status FROM orders WHERE id = :oid2), :note, :aid)',
                [
                    'oid'  => (int) $payment['order_id'],
                    'oid2' => (int) $payment['order_id'],
                    'note' => $note !== '' ? $note : 'Payment refunded',
                    'aid'  => $adminId,
                ]
            );

            Database::commit();
            Session::flash('success', Lang::get('admin.saved_ok'));
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($this->safeBack('/admin/payments'));
    }

    public function viewProof(Request $request, array $params = []): void
    {
        $this->requirePermission('verify_payments');
        $proofId = (int) ($params['id'] ?? 0);

        $proof = Database::fetch('SELECT * FROM payment_proofs WHERE id = :id LIMIT 1', ['id' => $proofId]);
        if ($proof === null) {
            Response::abort(404);
            return;
        }

        $fullPath = UploadService::resolvePrivateProofPath((string) $proof['stored_path']);
        if ($fullPath === null) {
            Response::abort(404);
            return;
        }

        header('Content-Type: ' . $proof['mime_type']);
        header('Content-Disposition: inline');
        header('Content-Length: ' . (string) filesize($fullPath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($fullPath);
        exit;
    }

    private function safeBack(string $default): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref !== '') {
            $parsed = parse_url($ref);
            $path = ($parsed['path'] ?? '') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
            $prefix = base_url_prefix();
            if ($prefix !== '' && str_starts_with($path, $prefix . '/')) {
                $path = substr($path, strlen($prefix));
            }
            if (str_starts_with($path, '/admin/')) {
                return $path;
            }
        }
        return $default;
    }
}

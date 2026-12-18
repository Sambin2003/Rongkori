<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Print-on-Demand (POD), Own-Stock Fulfillment & Courier Dispatch Service
 */
final class FulfillmentService
{
    public const TASK_STATUSES = [
        'pending',
        'sent_to_printer',
        'printing',
        'quality_check',
        'ready',
        'dispatched',
        'completed',
        'cancelled',
    ];

    public const DELIVERY_STATUSES = [
        'dispatched',
        'in_transit',
        'out_for_delivery',
        'delivered',
        'returned',
    ];

    public static function updateTask(int $taskId, array $input, int $adminId): array
    {
        $status = trim((string) ($input['status'] ?? ''));
        $partnerIdRaw = (int) ($input['printing_partner_id'] ?? 0);
        $printingCost = round(max(0.00, (float) ($input['printing_cost'] ?? 0)), 2);
        $qcNotes = trim((string) ($input['qc_notes'] ?? ''));

        if (!in_array($status, self::TASK_STATUSES, true)) {
            return ['ok' => false, 'reason' => 'invalid_status'];
        }

        $partnerId = null;
        if ($partnerIdRaw > 0) {
            $exists = (int) Database::fetchColumn('SELECT COUNT(*) FROM printing_partners WHERE id = :id', ['id' => $partnerIdRaw]);
            if ($exists > 0) {
                $partnerId = $partnerIdRaw;
            }
        }

        Database::beginTransaction();
        try {
            $task = Database::fetch('SELECT * FROM fulfillment_tasks WHERE id = :id FOR UPDATE', ['id' => $taskId]);
            if ($task === null) {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'not_found'];
            }

            $sentAt = $task['sent_at'];
            if (in_array($status, ['sent_to_printer', 'printing'], true) && $sentAt === null) {
                $sentAt = date('Y-m-d H:i:s');
            }

            $readyAt = $task['ready_at'];
            if (in_array($status, ['ready', 'dispatched', 'completed'], true) && $readyAt === null) {
                $readyAt = date('Y-m-d H:i:s');
            }

            $dispatchedAt = $task['dispatched_at'];
            if (in_array($status, ['dispatched', 'completed'], true) && $dispatchedAt === null) {
                $dispatchedAt = date('Y-m-d H:i:s');
            }

            Database::execute(
                'UPDATE fulfillment_tasks
                 SET printing_partner_id = :pid,
                     printing_cost = :cost,
                     status = :status,
                     qc_notes = :notes,
                     assigned_admin_id = :aid,
                     sent_at = :sent_at,
                     ready_at = :ready_at,
                     dispatched_at = :disp_at
                 WHERE id = :id',
                [
                    'pid'      => $task['fulfillment_type'] === 'pod' ? $partnerId : null,
                    'cost'     => $printingCost,
                    'status'   => $status,
                    'notes'    => $qcNotes !== '' ? $qcNotes : null,
                    'aid'      => $adminId,
                    'sent_at'  => $sentAt,
                    'ready_at' => $readyAt,
                    'disp_at'  => $dispatchedAt,
                    'id'       => $taskId,
                ]
            );

            self::syncParentOrderStatus((int) $task['order_id'], $adminId);

            Database::commit();
            return ['ok' => true, 'order_id' => (int) $task['order_id']];
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function dispatchOrder(int $orderId, array $input, int $adminId): array
    {
        $courierIdRaw = (int) ($input['courier_id'] ?? 0);
        $customName = trim((string) ($input['courier_name'] ?? ''));
        $trackingNo = trim((string) ($input['tracking_number'] ?? ''));
        $dispatchDateRaw = trim((string) ($input['dispatch_date'] ?? ''));
        $deliveryStatus = trim((string) ($input['delivery_status'] ?? 'dispatched'));
        $deliveryNotes = trim((string) ($input['delivery_notes'] ?? ''));

        if (!in_array($deliveryStatus, self::DELIVERY_STATUSES, true)) {
            $deliveryStatus = 'dispatched';
        }

        $dispatchDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dispatchDateRaw) === 1
            ? $dispatchDateRaw
            : date('Y-m-d');

        $courierId = null;
        $courierName = $customName;

        if ($courierIdRaw > 0) {
            $courier = Database::fetch('SELECT id, name FROM couriers WHERE id = :id LIMIT 1', ['id' => $courierIdRaw]);
            if ($courier !== null) {
                $courierId = (int) $courier['id'];
                if ($courierName === '') {
                    $courierName = (string) $courier['name'];
                }
            }
        }

        if ($courierName === '') {
            return ['ok' => false, 'reason' => 'courier_required'];
        }

        Database::beginTransaction();
        try {
            $order = Database::fetch('SELECT id, order_status FROM orders WHERE id = :id FOR UPDATE', ['id' => $orderId]);
            if ($order === null) {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'not_found'];
            }
            if ($order['order_status'] === 'cancelled') {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'cancelled'];
            }

            Database::insert(
                'INSERT INTO shipping_events (
                    order_id, courier_id, courier_name, tracking_number,
                    dispatch_date, delivery_status, delivery_notes, updated_by_admin_id
                ) VALUES (
                    :oid, :cid, :cname, :tno, :ddate, :dstatus, :dnotes, :aid
                )',
                [
                    'oid'     => $orderId,
                    'cid'     => $courierId,
                    'cname'   => $courierName,
                    'tno'     => $trackingNo !== '' ? $trackingNo : null,
                    'ddate'   => $dispatchDate,
                    'dstatus' => $deliveryStatus,
                    'dnotes'  => $deliveryNotes !== '' ? $deliveryNotes : null,
                    'aid'     => $adminId,
                ]
            );

            $taskTargetStatus = $deliveryStatus === 'delivered' ? 'completed' : 'dispatched';
            Database::execute(
                "UPDATE fulfillment_tasks
                 SET status = :tstatus,
                     dispatched_at = COALESCE(dispatched_at, NOW()),
                     ready_at = COALESCE(ready_at, NOW()),
                     assigned_admin_id = COALESCE(assigned_admin_id, :aid)
                 WHERE order_id = :oid AND status NOT IN ('cancelled', 'completed')",
                [
                    'tstatus' => $taskTargetStatus,
                    'aid'     => $adminId,
                    'oid'     => $orderId,
                ]
            );

            $newOrderStatus = $deliveryStatus === 'delivered' ? 'delivered' : 'shipped';
            if ($order['order_status'] !== $newOrderStatus) {
                Database::execute(
                    'UPDATE orders SET order_status = :ostatus WHERE id = :oid',
                    ['ostatus' => $newOrderStatus, 'oid' => $orderId]
                );
            }

            $historyNote = $newOrderStatus === 'delivered'
                ? 'Delivered via ' . $courierName . ($trackingNo !== '' ? ' (Tracking: ' . $trackingNo . ')' : '')
                : 'Dispatched via ' . $courierName . ($trackingNo !== '' ? ' (Tracking: ' . $trackingNo . ')' : '');

            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, :status, :note, :aid)',
                [
                    'oid'    => $orderId,
                    'status' => $newOrderStatus,
                    'note'   => $historyNote,
                    'aid'    => $adminId,
                ]
            );

            Database::commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function updateShipmentEvent(int $eventId, string $deliveryStatus, string $notes, int $adminId): array
    {
        if (!in_array($deliveryStatus, self::DELIVERY_STATUSES, true)) {
            return ['ok' => false, 'reason' => 'invalid_status'];
        }

        Database::beginTransaction();
        try {
            $event = Database::fetch('SELECT * FROM shipping_events WHERE id = :id FOR UPDATE', ['id' => $eventId]);
            if ($event === null) {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'not_found'];
            }

            Database::execute(
                'UPDATE shipping_events
                 SET delivery_status = :dstatus,
                     delivery_notes = :dnotes,
                     updated_by_admin_id = :aid
                 WHERE id = :id',
                [
                    'dstatus' => $deliveryStatus,
                    'dnotes'  => $notes !== '' ? $notes : null,
                    'aid'     => $adminId,
                    'id'      => $eventId,
                ]
            );

            $orderId = (int) $event['order_id'];
            $order = Database::fetch('SELECT order_status FROM orders WHERE id = :oid FOR UPDATE', ['oid' => $orderId]);

            if ($order !== null && $order['order_status'] !== 'cancelled') {
                if ($deliveryStatus === 'delivered' && $order['order_status'] !== 'delivered') {
                    Database::execute("UPDATE orders SET order_status = 'delivered' WHERE id = :oid", ['oid' => $orderId]);
                    Database::execute(
                        "UPDATE fulfillment_tasks SET status = 'completed' WHERE order_id = :oid AND status <> 'cancelled'",
                        ['oid' => $orderId]
                    );
                    Database::insert(
                        'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                         VALUES (:oid, :status, :note, :aid)',
                        [
                            'oid'    => $orderId,
                            'status' => 'delivered',
                            'note'   => 'Courier marked shipment delivered (' . $event['courier_name'] . ')',
                            'aid'    => $adminId,
                        ]
                    );
                } elseif ($deliveryStatus !== 'delivered') {
                    Database::insert(
                        'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                         VALUES (:oid, :status, :note, :aid)',
                        [
                            'oid'    => $orderId,
                            'status' => $order['order_status'],
                            'note'   => 'Courier update (' . $event['courier_name'] . '): ' . str_replace('_', ' ', $deliveryStatus),
                            'aid'    => $adminId,
                        ]
                    );
                }
            }

            Database::commit();
            return ['ok' => true, 'order_id' => $orderId];
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function buildCourierTrackingUrl(?string $template, ?string $trackingNumber): ?string
    {
        if ($template === null || trim($template) === '' || $trackingNumber === null || trim($trackingNumber) === '') {
            return null;
        }
        $cleanTemplate = trim($template);
        if (!str_starts_with($cleanTemplate, 'https://') && !str_starts_with($cleanTemplate, 'http://')) {
            return null;
        }
        return str_replace('{tracking_number}', rawurlencode(trim($trackingNumber)), $cleanTemplate);
    }

    private static function syncParentOrderStatus(int $orderId, int $adminId): void
    {
        $order = Database::fetch('SELECT id, order_status FROM orders WHERE id = :oid FOR UPDATE', ['oid' => $orderId]);
        if ($order === null || in_array($order['order_status'], ['shipped', 'delivered', 'cancelled'], true)) {
            return;
        }

        $tasks = Database::fetchAll(
            "SELECT fulfillment_type, status FROM fulfillment_tasks WHERE order_id = :oid AND status <> 'cancelled'",
            ['oid' => $orderId]
        );
        if ($tasks === []) {
            return;
        }

        $statuses = array_column($tasks, 'status');
        $hasPrinting = in_array('sent_to_printer', $statuses, true) || in_array('printing', $statuses, true);
        $hasPending = in_array('pending', $statuses, true);
        $hasQc = in_array('quality_check', $statuses, true);

        $allReadyOrBeyond = count(array_filter(
            $statuses,
            static fn (string $s): bool => in_array($s, ['ready', 'dispatched', 'completed'], true)
        )) === count($statuses);

        $allDispatchedOrBeyond = count(array_filter(
            $statuses,
            static fn (string $s): bool => in_array($s, ['dispatched', 'completed'], true)
        )) === count($statuses);

        $target = null;
        if ($allDispatchedOrBeyond) {
            $target = 'shipped';
        } elseif ($allReadyOrBeyond && in_array($order['order_status'], ['placed', 'processing', 'printing', 'quality_check'], true)) {
            $target = 'packed';
        } elseif (!$hasPending && !$hasPrinting && $hasQc && in_array($order['order_status'], ['placed', 'processing', 'printing'], true)) {
            $target = 'quality_check';
        } elseif ($hasPrinting && in_array($order['order_status'], ['placed', 'processing'], true)) {
            $target = 'printing';
        }

        if ($target !== null && $target !== $order['order_status']) {
            Database::execute('UPDATE orders SET order_status = :ostatus WHERE id = :oid', ['ostatus' => $target, 'oid' => $orderId]);
            Database::insert(
                'INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id)
                 VALUES (:oid, :status, :note, :aid)',
                [
                    'oid'    => $orderId,
                    'status' => $target,
                    'note'   => 'Auto-updated from item fulfillment progress',
                    'aid'    => $adminId,
                ]
            );
        }
    }
}

<?php
require_once 'config.php';
requireRole('cashier');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = getDB();
$uid    = $_SESSION['user_id'];

switch ($action) {

    // ── PENDING ORDERS (unpaid, waiting for cashier) ──────────
    case 'get_pending_orders':
        $stmt = $db->query("
            SELECT o.id, o.total_amount, o.payment_status, o.order_status, o.created_at,
                   u.name AS customer_name, u.phone AS customer_phone,
                   STRING_AGG(mi.name || ' x' || oi.quantity, ', ') AS items
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            JOIN order_items oi ON oi.order_id = o.id
            JOIN menu_items mi ON mi.id = oi.menu_item_id
            WHERE o.payment_status='unpaid' AND o.order_status='pending'
            GROUP BY o.id, u.name, u.phone ORDER BY o.created_at ASC
        ");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    // ── MARK AS PAID ──────────────────────────────────────────
    case 'mark_paid':
        $order_id = intval($_POST['order_id'] ?? 0);

        // Verify order exists and is unpaid
        $stmt = $db->prepare("SELECT * FROM orders WHERE id=? AND payment_status='unpaid'");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        if (!$order) jsonResponse(['success' => false, 'message' => 'Order not found or already paid.']);

        $db->beginTransaction();
        try {
            $db->prepare("UPDATE orders SET payment_status='paid', order_status='accepted', cashier_id=?, paid_at=NOW() WHERE id=?")
               ->execute([$uid, $order_id]);
            $db->prepare("INSERT INTO payments (order_id, cashier_id, amount) VALUES (?,?,?)")
               ->execute([$order_id, $uid, $order['total_amount']]);
            $db->commit();
            jsonResponse(['success' => true, 'message' => 'Payment confirmed. Order sent to chef!']);
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
        }

    // ── MARK AS NOT PAID (reject order) ───────────────────────
    case 'mark_not_paid':
        $order_id = intval($_POST['order_id'] ?? 0);
        $db->prepare("UPDATE orders SET order_status='pending' WHERE id=? AND payment_status='unpaid'")->execute([$order_id]);
        jsonResponse(['success' => true, 'message' => 'Order marked as not paid.']);

    // ── TODAY'S PROCESSED ORDERS ──────────────────────────────
    case 'my_today_orders':
        $stmt = $db->prepare("
            SELECT o.id, o.total_amount, o.order_status, o.paid_at,
                   u.name AS customer_name,
                   STRING_AGG(mi.name || ' x' || oi.quantity, ', ') AS items
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            JOIN order_items oi ON oi.order_id = o.id
            JOIN menu_items mi ON mi.id = oi.menu_item_id
            WHERE o.cashier_id=? AND DATE(o.paid_at)=CURRENT_DATE
            GROUP BY o.id, u.name ORDER BY o.paid_at DESC
        ");
        $stmt->execute([$uid]);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

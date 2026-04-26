<?php
require_once 'config.php';
requireRole('chef');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = getDB();
$uid    = $_SESSION['user_id'];

switch ($action) {

    // ── ORDERS READY TO COOK (paid, accepted) ─────────────────
    case 'get_cooking_queue':
        $stmt = $db->query("
            SELECT o.id, o.total_amount, o.order_status, o.paid_at,
                   u.name AS customer_name,
                   STRING_AGG(mi.name || ' x' || oi.quantity, ', ') AS items
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            JOIN order_items oi ON oi.order_id = o.id
            JOIN menu_items mi ON mi.id = oi.menu_item_id
            WHERE o.payment_status='paid' AND o.order_status IN ('accepted','cooking')
            GROUP BY o.id, u.name ORDER BY o.paid_at ASC
        ");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    // ── START COOKING ─────────────────────────────────────────
    case 'start_cooking':
        $order_id = intval($_POST['order_id'] ?? 0);
        $db->prepare("UPDATE orders SET order_status='cooking', chef_id=? WHERE id=? AND order_status='accepted'")
           ->execute([$uid, $order_id]);
        jsonResponse(['success' => true, 'message' => 'Order marked as cooking.']);

    // ── MARK FOOD READY ───────────────────────────────────────
    case 'mark_ready':
        $order_id = intval($_POST['order_id'] ?? 0);
        $db->prepare("UPDATE orders SET order_status='ready', chef_id=?, ready_at=NOW() WHERE id=? AND order_status='cooking'")
           ->execute([$uid, $order_id]);
        // Customer will see 'ready' status on their dashboard
        jsonResponse(['success' => true, 'message' => 'Food marked as ready! Customer notified.']);

    // ── COMPLETED ORDERS TODAY ────────────────────────────────
    case 'completed_today':
        $stmt = $db->prepare("
            SELECT o.id, o.order_status, o.ready_at,
                   u.name AS customer_name,
                   STRING_AGG(mi.name || ' x' || oi.quantity, ', ') AS items
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            JOIN order_items oi ON oi.order_id = o.id
            JOIN menu_items mi ON mi.id = oi.menu_item_id
            WHERE o.chef_id=? AND DATE(o.ready_at)=CURRENT_DATE AND o.order_status IN ('ready','delivered')
            GROUP BY o.id, u.name ORDER BY o.ready_at DESC
        ");
        $stmt->execute([$uid]);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

<?php
require_once 'config.php';
requireLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = getDB();
$uid    = $_SESSION['user_id'];

switch ($action) {

    // ── VIEW MENU ─────────────────────────────────────────────
    case 'get_menu':
        $stmt = $db->query("SELECT * FROM menu_items WHERE is_available=TRUE ORDER BY category, name");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    // ── PLACE ORDER ───────────────────────────────────────────
    case 'place_order':
        $items = json_decode($_POST['items'] ?? '[]', true);
        if (empty($items)) jsonResponse(['success' => false, 'message' => 'No items selected.']);

        // Check if customer already has an active unpaid order
        $stmt = $db->prepare("SELECT id FROM orders WHERE customer_id=? AND payment_status='unpaid' AND order_status NOT IN ('delivered')");
        $stmt->execute([$uid]);
        if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'You already have an active order. Please wait for it to complete.']);

        $db->beginTransaction();
        try {
            $total = 0;
            $validated = [];
            foreach ($items as $item) {
                $mid = intval($item['menu_item_id']);
                $qty = intval($item['quantity']);
                if ($qty < 1) continue;
                $row = $db->prepare("SELECT id, price FROM menu_items WHERE id=? AND is_available=TRUE");
                $row->execute([$mid]);
                $mi = $row->fetch();
                if (!$mi) continue;
                $total += $mi['price'] * $qty;
                $validated[] = ['id' => $mid, 'qty' => $qty, 'price' => $mi['price']];
            }
            if (empty($validated)) { $db->rollBack(); jsonResponse(['success' => false, 'message' => 'No valid items.']); }

            $stmt = $db->prepare("INSERT INTO orders (customer_id, total_amount) VALUES (?,?) RETURNING id");
            $stmt->execute([$uid, $total]);
            $order_id = $stmt->fetch()['id'];

            $ins = $db->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price) VALUES (?,?,?,?)");
            foreach ($validated as $v) {
                $ins->execute([$order_id, $v['id'], $v['qty'], $v['price']]);
            }
            $db->commit();
            jsonResponse(['success' => true, 'message' => 'Order placed! Please pay at the cashier counter.', 'order_id' => $order_id]);
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(['success' => false, 'message' => 'Order failed: ' . $e->getMessage()]);
        }

    // ── MY ORDERS ─────────────────────────────────────────────
    case 'my_orders':
        $stmt = $db->prepare("
            SELECT o.id, o.total_amount, o.payment_status, o.order_status, o.created_at,
                   STRING_AGG(mi.name || ' x' || oi.quantity, ', ') AS items
            FROM orders o
            JOIN order_items oi ON oi.order_id = o.id
            JOIN menu_items mi ON mi.id = oi.menu_item_id
            WHERE o.customer_id=?
            GROUP BY o.id ORDER BY o.created_at DESC
        ");
        $stmt->execute([$uid]);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

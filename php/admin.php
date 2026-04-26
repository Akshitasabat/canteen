<?php
require_once 'config.php';
requireAdmin();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();

switch ($action) {

    // ── DASHBOARD STATS ───────────────────────────────────────
    case 'stats':
        $customers = $db->query("SELECT COUNT(*) AS c FROM users WHERE role='customer' AND status='approved'")->fetch()['c'];
        $staff     = $db->query("SELECT COUNT(*) AS c FROM users WHERE role IN ('chef','cashier') AND status='approved'")->fetch()['c'];
        $pending   = $db->query("SELECT COUNT(*) AS c FROM users WHERE status='pending'")->fetch()['c'];
        $today_earn= $db->query("SELECT COALESCE(SUM(amount),0) AS t FROM payments WHERE DATE(paid_at)=CURRENT_DATE")->fetch()['t'];
        jsonResponse(['success' => true, 'customers' => $customers, 'staff' => $staff, 'pending' => $pending, 'today_earning' => $today_earn]);

    // ── CUSTOMERS ─────────────────────────────────────────────
    case 'get_customers':
        $stmt = $db->query("
            SELECT u.id, u.name, u.email, u.phone, u.created_at,
                   COUNT(o.id) AS total_orders,
                   COALESCE(SUM(o.total_amount),0) AS total_spent
            FROM users u
            LEFT JOIN orders o ON o.customer_id = u.id
            WHERE u.role='customer' AND u.status='approved'
            GROUP BY u.id ORDER BY u.created_at DESC
        ");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'get_customer_orders':
        $cid  = intval($_GET['customer_id'] ?? 0);
        $stmt = $db->prepare("
            SELECT o.id, o.total_amount, o.payment_status, o.order_status, o.created_at,
                   STRING_AGG(mi.name || ' x' || oi.quantity, ', ') AS items
            FROM orders o
            JOIN order_items oi ON oi.order_id = o.id
            JOIN menu_items mi ON mi.id = oi.menu_item_id
            WHERE o.customer_id = ?
            GROUP BY o.id ORDER BY o.created_at DESC
        ");
        $stmt->execute([$cid]);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    // ── STAFF 
    case 'get_staff':
        $stmt = $db->query("SELECT id, name, email, phone, role, status, is_present, salary, created_at FROM users WHERE role IN ('chef','cashier') ORDER BY role, name");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'approve_staff':
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE users SET status='approved' WHERE id=? AND role IN ('chef','cashier')")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Staff approved.']);

    case 'reject_staff':
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE users SET status='rejected' WHERE id=? AND role IN ('chef','cashier')")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Staff rejected.']);

    case 'delete_staff':
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM users WHERE id=? AND role IN ('chef','cashier')")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Staff removed.']);

    case 'set_salary':
        $id     = intval($_POST['id'] ?? 0);
        $salary = floatval($_POST['salary'] ?? 0);
        $db->prepare("UPDATE users SET salary=? WHERE id=?")->execute([$salary, $id]);
        jsonResponse(['success' => true, 'message' => 'Salary updated.']);

    case 'set_role':
        $id   = intval($_POST['id'] ?? 0);
        $role = $_POST['role'] ?? '';
        if (!in_array($role, ['chef', 'cashier'])) jsonResponse(['success' => false, 'message' => 'Invalid role.']);
        // Check cashier limit if switching to cashier
        if ($role === 'cashier') {
            $stmt = $db->prepare("SELECT COUNT(*) AS cnt FROM users WHERE role='cashier' AND status='approved' AND id != ?");
            $stmt->execute([$id]);
            if ($stmt->fetch()['cnt'] >= 2) jsonResponse(['success' => false, 'message' => 'Cashier slots full.']);
        }
        $db->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $id]);
        jsonResponse(['success' => true, 'message' => 'Role updated.']);
    case 'set_attendance':
        $id = intval($_POST['id'] ?? 0);
        // Convert to PostgreSQL boolean string
        $is_present = (isset($_POST['is_present']) && $_POST['is_present'] == '1') ? 'true' : 'false'; 
        
        $db->prepare("UPDATE users SET is_present=? WHERE id=?")->execute([$is_present, $id]);
        jsonResponse(['success' => true, 'message' => 'Attendance status updated.']);    
    // ── MENU 
    case 'get_menu':
        $stmt = $db->query("SELECT * FROM menu_items ORDER BY category, name");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'add_menu_item':
        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $cat   = trim($_POST['category'] ?? '');
        if (!$name || $price <= 0) jsonResponse(['success' => false, 'message' => 'Name and price required.']);
        $db->prepare("INSERT INTO menu_items (name, description, price, category) VALUES (?,?,?,?)")->execute([$name, $desc, $price, $cat]);
        jsonResponse(['success' => true, 'message' => 'Menu item added.']);

    case 'update_menu_item':
        $id    = intval($_POST['id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $cat   = trim($_POST['category'] ?? '');
        $avail = isset($_POST['is_available']) ? (int)$_POST['is_available'] : 1;
        if (!$name || $price <= 0) jsonResponse(['success' => false, 'message' => 'Name and price required.']);
        $db->prepare("UPDATE menu_items SET name=?, description=?, price=?, category=?, is_available=? WHERE id=?")
           ->execute([$name, $desc, $price, $cat, $avail, $id]);
        jsonResponse(['success' => true, 'message' => 'Menu item updated.']);

    case 'delete_menu_item':
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM menu_items WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Menu item deleted.']);

    // ── EARNINGS 
    case 'earnings_daily':
        $stmt = $db->query("SELECT * FROM daily_earnings LIMIT 30");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'earnings_monthly':
        $stmt = $db->query("SELECT * FROM monthly_earnings LIMIT 24");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'earnings_yearly':
        $stmt = $db->query("SELECT * FROM yearly_earnings");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    // ── ALL ORDERS 
    case 'get_orders':
        $stmt = $db->query("
            SELECT o.id, o.total_amount, o.payment_status, o.order_status, o.created_at, o.paid_at,
                   u.name AS customer_name,
                   c.name AS cashier_name,
                   ch.name AS chef_name
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            LEFT JOIN users c ON c.id = o.cashier_id
            LEFT JOIN users ch ON ch.id = o.chef_id
            ORDER BY o.created_at DESC LIMIT 100
        ");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

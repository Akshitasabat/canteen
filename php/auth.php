<?php
require_once 'config.php';
session_start();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ── REGISTER 
    case 'register':
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? '';

        if (!$name || !$password || !$role) {
            jsonResponse(['success' => false, 'message' => 'Name, password and role are required.']);
        }
        if (!in_array($role, ['customer', 'chef', 'cashier'])) {
            jsonResponse(['success' => false, 'message' => 'Invalid role.']);
        }
        if (!$email && !$phone) {
            jsonResponse(['success' => false, 'message' => 'Provide email or phone number.']);
        }

        $db = getDB();

        // Check cashier limit (max 2)
        if ($role === 'cashier') {
            $stmt = $db->query("SELECT COUNT(*) AS cnt FROM users WHERE role='cashier' AND status='approved'");
            $row  = $stmt->fetch();
            if ($row['cnt'] >= 2) {
                jsonResponse(['success' => false, 'message' => 'Cashier slots are full. Cannot register as cashier.']);
            }
        }

        // Check duplicate
        if ($email) {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Email already registered.']);
        }
        if ($phone) {
            $stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
            $stmt->execute([$phone]);
            if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Phone already registered.']);
        }

        $hash   = password_hash($password, PASSWORD_DEFAULT);
        $status = ($role === 'customer') ? 'approved' : 'pending'; // customers auto-approved

        $stmt = $db->prepare("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$name, $email ?: null, $phone ?: null, $hash, $role, $status]);

        $msg = ($role === 'customer') ? 'Registered successfully! You can now log in.' : 'Registered! Awaiting admin approval.';
        jsonResponse(['success' => true, 'message' => $msg]);

    // ── LOGIN  ─
    case 'login':
        $identifier = trim($_POST['identifier'] ?? ''); // email or phone
        $password   = $_POST['password'] ?? '';
        $role       = $_POST['role'] ?? '';

        // Admin login
        if ($role === 'admin') {
            if ($identifier === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
                $_SESSION['admin'] = true;
                $_SESSION['name']  = 'Admin';
                jsonResponse(['success' => true, 'role' => 'admin', 'name' => 'Admin']);
            }
            jsonResponse(['success' => false, 'message' => 'Invalid admin credentials.']);
        }

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE (email=? OR phone=?) AND role=?");
        $stmt->execute([$identifier, $identifier, $role]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            jsonResponse(['success' => false, 'message' => 'Invalid credentials.']);
        }
        if ($user['status'] === 'pending') {
            jsonResponse(['success' => false, 'message' => 'Your account is awaiting admin approval.']);
        }
        if ($user['status'] === 'rejected') {
            jsonResponse(['success' => false, 'message' => 'Your registration was rejected by admin.']);
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['name']    = $user['name'];

        jsonResponse(['success' => true, 'role' => $user['role'], 'name' => $user['name'], 'id' => $user['id']]);

    // ── LOGOUT  
    case 'logout':
        session_destroy();
        jsonResponse(['success' => true]);

    // ── SESSION CHECK 
    case 'check':
        if (!empty($_SESSION['admin'])) {
            jsonResponse(['success' => true, 'role' => 'admin', 'name' => 'Admin']);
        } elseif (!empty($_SESSION['user_id'])) {
            jsonResponse(['success' => true, 'role' => $_SESSION['role'], 'name' => $_SESSION['name'], 'id' => $_SESSION['user_id']]);
        } else {
            jsonResponse(['success' => false]);
        }

    // ── CASHIER SLOT CHECK 
    case 'cashier_slots':
        $db   = getDB();
        $stmt = $db->query("SELECT COUNT(*) AS cnt FROM users WHERE role='cashier' AND status='approved'");
        $row  = $stmt->fetch();
        jsonResponse(['success' => true, 'slots_available' => ($row['cnt'] < 2)]);

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

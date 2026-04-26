<?php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '5432');
define('DB_NAME', 'canteen_db');
define('DB_USER', 'postgres');       // Your pgAdmin4 username
define('DB_PASS', '4827');  // Your pgAdmin4 password

// Admin credentials (hardcoded as per requirement)
define('ADMIN_EMAIL', 'admin@canteen.com');
define('ADMIN_PASSWORD', 'Admin@1234');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function requireLogin() {
    session_start();
    if (empty($_SESSION['user_id']) && empty($_SESSION['admin'])) {
        jsonResponse(['success' => false, 'message' => 'Not logged in', 'redirect' => '../index.html']);
    }
}

function requireAdmin() {
    session_start();
    if (empty($_SESSION['admin'])) {
        jsonResponse(['success' => false, 'message' => 'Admin access required']);
    }
}

function requireRole($role) {
    session_start();
    if (empty($_SESSION['role']) || $_SESSION['role'] !== $role) {
        jsonResponse(['success' => false, 'message' => 'Access denied']);
    }
}

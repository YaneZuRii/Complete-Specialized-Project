<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once 'db.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi kết nối database.']);
    exit;
}
$conn->set_charset('utf8mb4');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}
$USER_ID = (int)$_SESSION['user_id'];

// Check role
$role_sql = "SELECT role FROM users WHERE id = ? LIMIT 1";
$role_stmt = $conn->prepare($role_sql);
$isAdmin = false;
if ($role_stmt) {
    $role_stmt->bind_param('i', $USER_ID);
    $role_stmt->execute();
    $role_result = $role_stmt->get_result();
    if ($role_row = $role_result->fetch_assoc()) {
        $role = mb_strtolower(trim($role_row['role'] ?? ''), 'UTF-8');
        $isAdmin = ($role === 'admin' || $role === 'nhanvien');
    }
    $role_stmt->close();
}

if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden.']);
    exit;
}

$sql = "SELECT o.*, u.fullname, u.phone, u.email, p.name as product_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        LEFT JOIN products p ON o.product_id = p.id 
        ORDER BY o.created_at DESC LIMIT 100";
$stmt = $conn->prepare($sql);
$orders = [];
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    $stmt->close();
} else {
    error_log("Error preparing query: " . $conn->error);
}

echo json_encode([
    'success' => true,
    'orders' => $orders,
    'count' => count($orders)
], JSON_UNESCAPED_UNICODE);
?>


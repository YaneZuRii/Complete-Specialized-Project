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

$user_id = (int)$_SESSION['user_id'];
$role_sql = "SELECT role FROM users WHERE id = ? LIMIT 1";
$role_stmt = $conn->prepare($role_sql);
if ($role_stmt) {
    $role_stmt->bind_param('i', $user_id);
    $role_stmt->execute();
    $role_result = $role_stmt->get_result();
    $role_row = $role_result->fetch_assoc();
    $role_stmt->close();
    
    if ($role_row) {
        $role = mb_strtolower(trim($role_row['role'] ?? ''), 'UTF-8');
        if ($role !== 'admin' && $role !== 'nhanvien') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden.']);
            exit;
        }
    }
}

$completed_count = 0;
try {
    $count_sql = "SELECT COUNT(*) as total FROM orders WHERE status = 'completed'";
    $count_result = $conn->query($count_sql);
    if ($count_result) {
        $count_row = $count_result->fetch_assoc();
        $completed_count = (int)($count_row['total'] ?? 0);
    }
} catch (mysqli_sql_exception $e) {
    $completed_count = 0;
}

// Đếm số đơn hàng đang chờ
$pending_count = 0;
try {
    $pending_sql = "SELECT COUNT(*) as total FROM orders WHERE status = 'pending'";
    $pending_result = $conn->query($pending_sql);
    if ($pending_result) {
        $pending_row = $pending_result->fetch_assoc();
        $pending_count = (int)($pending_row['total'] ?? 0);
    }
} catch (mysqli_sql_exception $e) {
    $pending_count = 0;
}

echo json_encode([
    'success' => true,
    'completed_count' => $completed_count,
    'pending_count' => $pending_count
]);
?>


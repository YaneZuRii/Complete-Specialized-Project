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

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID.']);
    exit;
}

$sql = "SELECT o.*, u.fullname, u.phone, u.city, u.district, u.ward, u.email, u.avatar as user_avatar, p.name as product_name, p.cover_image,
        COALESCE(o.deposit, 100000) as deposit,
        COALESCE(o.gtd, 0) as gtd,
        COALESCE(o.current_payment, 0) as current_payment,
        COALESCE(o.rental_fee, 0) as rental_fee,
        COALESCE(o.total_amount, 0) as total_amount,
        COALESCE(o.refund_amount, 0) as refund_amount
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        LEFT JOIN products p ON o.product_id = p.id 
        WHERE o.id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    $stmt->close();
    
    if ($order) {
        echo json_encode([
            'success' => true,
            'order' => $order
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy đơn hàng.'
        ]);
    }
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi truy vấn database: ' . $conn->error
    ]);
}
?>


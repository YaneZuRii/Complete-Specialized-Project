<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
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

$sql = "SELECT o.*, p.name as product_name 
        FROM orders o 
        LEFT JOIN products p ON o.product_id = p.id 
        WHERE o.user_id = ? AND o.status = 'completed' 
        ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $completed_orders = [];
    while ($row = $result->fetch_assoc()) {
        try {
            $check_review_sql = "SELECT id FROM reviews WHERE order_id = ? AND user_id = ?";
            $check_review_stmt = $conn->prepare($check_review_sql);
            if ($check_review_stmt) {
                $check_review_stmt->bind_param('ii', $row['id'], $user_id);
                $check_review_stmt->execute();
                $has_review = $check_review_stmt->get_result()->fetch_assoc();
                $check_review_stmt->close();
                $row['has_review'] = !empty($has_review);
            } else {
                $row['has_review'] = false;
            }
        } catch (mysqli_sql_exception $e) {
            $row['has_review'] = false;
        }
        $completed_orders[] = $row;
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn database.']);
    exit;
}

echo json_encode([
    'success' => true,
    'orders' => $completed_orders
]);
?>


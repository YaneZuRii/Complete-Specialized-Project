<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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

$input = json_decode(file_get_contents('php://input'), true);
$review_id = isset($input['review_id']) ? (int)$input['review_id'] : 0;
$response_text = trim($input['response_text'] ?? '');

if ($review_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID đánh giá không hợp lệ.']);
    exit;
}

if (empty($response_text)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập nội dung phản hồi.']);
    exit;
}


$get_review_sql = "SELECT r.user_id, r.order_id, o.product_id 
                   FROM reviews r 
                   LEFT JOIN orders o ON r.order_id = o.id 
                   WHERE r.id = ? LIMIT 1";
$get_review_stmt = $conn->prepare($get_review_sql);
$review_user_id = 0;
$product_id = 0;
if ($get_review_stmt) {
    $get_review_stmt->bind_param('i', $review_id);
    $get_review_stmt->execute();
    $review_result = $get_review_stmt->get_result();
    if ($review_row = $review_result->fetch_assoc()) {
        $review_user_id = (int)$review_row['user_id'];
        $product_id = (int)($review_row['product_id'] ?? 0);
    }
    $get_review_stmt->close();
}

$sql = "UPDATE reviews SET response_text = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param('si', $response_text, $review_id);
    if ($stmt->execute()) {
        if ($review_user_id > 0 && $product_id > 0) {
            try {
                // Lấy tên sản phẩm
                $product_sql = "SELECT name FROM products WHERE id = ? LIMIT 1";
                $product_stmt = $conn->prepare($product_sql);
                $product_name = 'sản phẩm';
                if ($product_stmt) {
                    $product_stmt->bind_param('i', $product_id);
                    $product_stmt->execute();
                    $product_result = $product_stmt->get_result();
                    if ($product_row = $product_result->fetch_assoc()) {
                        $product_name = $product_row['name'] ?? 'sản phẩm';
                    }
                    $product_stmt->close();
                }
                
                $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'review', ?, ?, ?, 0, NOW())";
                $notification_stmt = $conn->prepare($notification_sql);
                if ($notification_stmt) {
                    $notification_title = "Trả lời đánh giá";
                    $notification_message = "Đánh giá của bạn về sản phẩm \"$product_name\" đã được trả lời. Nhấn vào để xem chi tiết.";
                    $notification_stmt->bind_param('issi', $review_user_id, $notification_title, $notification_message, $product_id);
                    $notification_stmt->execute();
                    $notification_stmt->close();
                }
            } catch (mysqli_sql_exception $e) {
                error_log('Error creating notification: ' . $e->getMessage());
            }
        }
        
        if (function_exists('logActivity')) {
            logActivity($conn, $USER_ID, 'reply_review', "Phản hồi đánh giá #$review_id", $review_id, 'review');
        }
        echo json_encode([
            'success' => true,
            'message' => 'Phản hồi thành công.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi cập nhật phản hồi: ' . $stmt->error
        ]);
    }
    $stmt->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error
    ]);
}
?>


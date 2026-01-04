<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['count']) && $_GET['count'] === '1') {
        $count_sql = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0";
        $count_stmt = $conn->prepare($count_sql);
        if ($count_stmt) {
            $count_stmt->bind_param("i", $user_id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result->fetch_assoc();
            $unread_count = (int)($count_row['unread_count'] ?? 0);
            $count_stmt->close();
            
            echo json_encode([
                'success' => true,
                'unread_count' => $unread_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn database.']);
        }
    } else {
        $sql = "SELECT id, type, title, message, related_id, is_read, created_at 
                FROM notifications 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 50";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $notifications = [];
            while ($row = $result->fetch_assoc()) {
                if ($row['type'] === 'review' && $row['related_id']) {
                    $row['product_id'] = $row['related_id'];
                }
                $notifications[] = $row;
            }
            $stmt->close();
            
            echo json_encode([
                'success' => true,
                'notifications' => $notifications
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn database.']);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $notification_id = isset($data['id']) ? (int)$data['id'] : 0;
    
    if ($notification_id > 0) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ii", $notification_id, $user_id);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Đã đánh dấu đã đọc.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật.']);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn database.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'ID thông báo không hợp lệ.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}
?>


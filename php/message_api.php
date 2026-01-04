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
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_input = json_decode(file_get_contents('php://input'), true);
    if ($post_input && isset($post_input['action'])) {
        $action = $post_input['action'];
    } elseif (isset($_POST['action'])) {
        $action = $_POST['action'];
    }
}

if ($action === 'send') {
    // Gửi tin nhắn
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        $data = $_POST;
    }
    
    if (isset($data['action'])) {
        unset($data['action']);
    }
    
    $to_user_id = isset($data['to_user_id']) ? (int)$data['to_user_id'] : 0;
    $message = trim($data['message'] ?? '');
    $product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
    if ($product_id <= 0) $product_id = null;
    
    if ($to_user_id <= 0 || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }
    
    $user_sql = "SELECT role FROM users WHERE id = ? LIMIT 1";
    $user_stmt = $conn->prepare($user_sql);
    $user_stmt->bind_param('i', $user_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_row = $user_result->fetch_assoc();
    $user_role = mb_strtolower(trim($user_row['role'] ?? 'khach'), 'UTF-8');
    $user_stmt->close();
    
    if ($user_role === 'khach') {
        $to_user_sql = "SELECT role FROM users WHERE id = ? LIMIT 1";
        $to_user_stmt = $conn->prepare($to_user_sql);
        $to_user_stmt->bind_param('i', $to_user_id);
        $to_user_stmt->execute();
        $to_user_result = $to_user_stmt->get_result();
        $to_user_row = $to_user_result->fetch_assoc();
        $to_user_role = mb_strtolower(trim($to_user_row['role'] ?? ''), 'UTF-8');
        $to_user_stmt->close();
        
        if ($to_user_role !== 'nhanvien' && $to_user_role !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Không có quyền gửi tin nhắn.']);
            exit;
        }
    }
    
    // Lưu tin nhắn
    $insert_sql = "INSERT INTO messages (from_user_id, to_user_id, message, is_read, product_id, created_at) VALUES (?, ?, ?, 0, ?, NOW())";
    $insert_stmt = $conn->prepare($insert_sql);
    if (!$insert_stmt) {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
        exit;
    }
    
    $insert_stmt->bind_param('iisi', $user_id, $to_user_id, $message, $product_id);
    if ($insert_stmt->execute()) {
        $message_id = $insert_stmt->insert_id;
        
        // Log activity - chỉ log khi admin/nhanvien gửi tin nhắn
        if (function_exists('logActivity') && ($user_role === 'admin' || $user_role === 'nhanvien')) {
            // Lấy tên người nhận
            $to_user_sql = "SELECT fullname FROM users WHERE id = ? LIMIT 1";
            $to_user_stmt = $conn->prepare($to_user_sql);
            $to_user_name = 'Người dùng';
            if ($to_user_stmt) {
                $to_user_stmt->bind_param('i', $to_user_id);
                $to_user_stmt->execute();
                $to_user_result = $to_user_stmt->get_result();
                if ($to_user_row = $to_user_result->fetch_assoc()) {
                    $to_user_name = $to_user_row['fullname'] ?? 'Người dùng';
                }
                $to_user_stmt->close();
            }
            
            logActivity($conn, $user_id, 'send_message', "Gửi tin nhắn cho " . $to_user_name, $message_id, 'message');
        }
        
        echo json_encode(['success' => true, 'message_id' => $message_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi gửi tin nhắn: ' . $insert_stmt->error]);
    }
    $insert_stmt->close();
    
} elseif ($action === 'get') {
    $other_user_id = isset($_GET['other_user_id']) ? (int)$_GET['other_user_id'] : 0;
    
    if ($other_user_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }
    
    $messages_sql = "SELECT m.*, u1.fullname as from_name, u1.avatar as from_avatar, u2.fullname as to_name, u2.avatar as to_avatar,
                     p.name as product_name, p.cover_image as product_image
                     FROM messages m
                     LEFT JOIN users u1 ON m.from_user_id = u1.id
                     LEFT JOIN users u2 ON m.to_user_id = u2.id
                     LEFT JOIN products p ON m.product_id = p.id
                     WHERE (m.from_user_id = ? AND m.to_user_id = ?) OR (m.from_user_id = ? AND m.to_user_id = ?)
                     ORDER BY m.created_at ASC";
    $messages_stmt = $conn->prepare($messages_sql);
    if (!$messages_stmt) {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
        exit;
    }
    
    $messages_stmt->bind_param('iiii', $user_id, $other_user_id, $other_user_id, $user_id);
    $messages_stmt->execute();
    $messages_result = $messages_stmt->get_result();
    
    $messages = [];
    while ($row = $messages_result->fetch_assoc()) {
        $messages[] = [
            'id' => (int)$row['id'],
            'from_user_id' => (int)$row['from_user_id'],
            'to_user_id' => (int)$row['to_user_id'],
            'message' => $row['message'],
            'is_read' => (int)$row['is_read'],
            'created_at' => $row['created_at'],
            'from_name' => $row['from_name'] ?? 'Người dùng',
            'from_avatar' => $row['from_avatar'] ?? 'uploads/default-avatar.png',
            'is_me' => (int)$row['from_user_id'] === $user_id,
            'product_id' => !empty($row['product_id']) ? (int)$row['product_id'] : null,
            'product_name' => $row['product_name'] ?? null,
            'product_image' => $row['product_image'] ?? null
        ];
    }
    $messages_stmt->close();
    
    $update_sql = "UPDATE messages SET is_read = 1 WHERE from_user_id = ? AND to_user_id = ? AND is_read = 0";
    $update_stmt = $conn->prepare($update_sql);
    if ($update_stmt) {
        $update_stmt->bind_param('ii', $other_user_id, $user_id);
        $update_stmt->execute();
        $update_stmt->close();
    }
    
    echo json_encode(['success' => true, 'messages' => $messages]);
    
} elseif ($action === 'list') {
    $user_sql = "SELECT role FROM users WHERE id = ? LIMIT 1";
    $user_stmt = $conn->prepare($user_sql);
    $user_stmt->bind_param('i', $user_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_row = $user_result->fetch_assoc();
    $user_role = mb_strtolower(trim($user_row['role'] ?? 'khach'), 'UTF-8');
    $user_stmt->close();
    
    if ($user_role === 'khach') {
        $list_sql = "SELECT DISTINCT u.id, u.fullname, u.avatar, u.role,
                     (SELECT COUNT(*) FROM messages WHERE from_user_id = u.id AND to_user_id = ? AND is_read = 0) as unread_count,
                     (SELECT message FROM messages WHERE (from_user_id = u.id AND to_user_id = ?) OR (from_user_id = ? AND to_user_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message,
                     (SELECT created_at FROM messages WHERE (from_user_id = u.id AND to_user_id = ?) OR (from_user_id = ? AND to_user_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message_time
                     FROM users u
                     INNER JOIN messages m ON (m.from_user_id = u.id OR m.to_user_id = u.id)
                     WHERE (m.from_user_id = ? OR m.to_user_id = ?) AND u.id != ? AND (u.role = 'nhanvien' OR u.role = 'admin')
                     GROUP BY u.id
                     ORDER BY last_message_time DESC";
        $list_stmt = $conn->prepare($list_sql);
        if ($list_stmt) {
            $list_stmt->bind_param('iiiiiiii', $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
        }
    } else {
        $list_sql = "SELECT DISTINCT u.id, u.fullname, u.avatar, u.role,
                     (SELECT COUNT(*) FROM messages WHERE from_user_id = u.id AND to_user_id = ? AND is_read = 0) as unread_count,
                     (SELECT message FROM messages WHERE (from_user_id = u.id AND to_user_id = ?) OR (from_user_id = ? AND to_user_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message,
                     (SELECT created_at FROM messages WHERE (from_user_id = u.id AND to_user_id = ?) OR (from_user_id = ? AND to_user_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message_time
                     FROM users u
                     INNER JOIN messages m ON (m.from_user_id = u.id OR m.to_user_id = u.id)
                     WHERE (m.from_user_id = ? OR m.to_user_id = ?) AND u.id != ? AND u.role = 'khach'
                     GROUP BY u.id
                     ORDER BY last_message_time DESC";
        $list_stmt = $conn->prepare($list_sql);
        if ($list_stmt) {
            $list_stmt->bind_param('iiiiiiii', $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
        }
    }
    
    if (!$list_stmt) {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
        exit;
    }
    
    $list_stmt->execute();
    $list_result = $list_stmt->get_result();
    
    $conversations = [];
    while ($row = $list_result->fetch_assoc()) {
        $conversations[] = [
            'user_id' => (int)$row['id'],
            'fullname' => $row['fullname'] ?? 'Người dùng',
            'avatar' => $row['avatar'] ?? 'uploads/default-avatar.png',
            'role' => $row['role'] ?? 'khach',
            'unread_count' => (int)$row['unread_count'],
            'last_message' => $row['last_message'] ?? '',
            'last_message_time' => $row['last_message_time'] ?? ''
        ];
    }
    $list_stmt->close();
    
    error_log('Conversations for user ' . $user_id . ' (role: ' . $user_role . '): ' . json_encode($conversations));
    
    echo json_encode(['success' => true, 'conversations' => $conversations], JSON_UNESCAPED_UNICODE);
    
} elseif ($action === 'unread_count') {
    // Đếm số tin nhắn chưa đọc
    $count_sql = "SELECT COUNT(*) as count FROM messages WHERE to_user_id = ? AND is_read = 0";
    $count_stmt = $conn->prepare($count_sql);
    if ($count_stmt) {
        $count_stmt->bind_param('i', $user_id);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $count_row = $count_result->fetch_assoc();
        $unread_count = (int)($count_row['count'] ?? 0);
        $count_stmt->close();
        
        echo json_encode(['success' => true, 'unread_count' => $unread_count]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Action không hợp lệ.']);
}


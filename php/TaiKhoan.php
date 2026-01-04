<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "SELECT id, fullname, avatar, phone, email, city, district, ward, COALESCE(balance, 0) as balance FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user) {
            $balance = floatval($user['balance'] ?? 0);
            echo json_encode([
                'success' => true,
                'user' => $user,
                'user_balance' => $balance
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Không tìm thấy thông tin người dùng.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi truy vấn database.'
        ]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode([
            'success' => false,
            'message' => 'Dữ liệu không hợp lệ.'
        ]);
        exit;
    }
    
    $fullname = isset($data['fullname']) ? trim($data['fullname']) : '';
    $phone = isset($data['phone']) ? trim($data['phone']) : '';
    $email = isset($data['email']) ? trim($data['email']) : '';
    $district = isset($data['district']) ? trim($data['district']) : '';
    $address_detail = isset($data['address_detail']) ? trim($data['address_detail']) : '';
    $avatar = isset($data['avatar']) ? trim($data['avatar']) : '';
    
    $errors = [];
    
    if (empty($fullname) || strlen($fullname) < 2) {
        $errors[] = 'Họ và tên phải có tối thiểu 2 ký tự.';
    }
    
    if (!empty($phone) && !preg_match('/^0\d{9,10}$/', $phone)) {
        $errors[] = 'Số điện thoại phải bắt đầu bằng số 0 và có 10-11 chữ số.';
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }
    
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => implode(' ', $errors)
        ]);
        exit;
    }
    
    $updateFields = [];
    $params = [];
    $types = '';
    
    $updateFields[] = "fullname = ?";
    $params[] = $fullname;
    $types .= 's';
    
    $updateFields[] = "phone = ?";
    $params[] = $phone;
    $types .= 's';
    
    $updateFields[] = "email = ?";
    $params[] = $email;
    $types .= 's';
    
    $updateFields[] = "district = ?";
    $params[] = $district;
    $types .= 's';
    
    $updateFields[] = "ward = ?";
    $params[] = $address_detail;
    $types .= 's';
    
    if (!empty($avatar)) {
        $updateFields[] = "avatar = ?";
        $params[] = $avatar;
        $types .= 's';
    }
    
    $params[] = $user_id;
    $types .= 'i';
    
    $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) {
            $stmt->close();
            
            $selectSql = "SELECT id, fullname, avatar, phone, email, city, district, ward, COALESCE(balance, 0) as balance FROM users WHERE id = ?";
            $selectStmt = $conn->prepare($selectSql);
            $selectStmt->bind_param('i', $user_id);
            $selectStmt->execute();
            $result = $selectStmt->get_result();
            $updatedUser = $result->fetch_assoc();
            $selectStmt->close();
            
            $balance = floatval($updatedUser['balance'] ?? 0);
            echo json_encode([
                'success' => true,
                'message' => 'Cập nhật thông tin thành công.',
                'user' => $updatedUser,
                'user_balance' => $balance
            ]);
        } else {
            $stmt->close();
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi cập nhật thông tin: ' . $stmt->error
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}
?>


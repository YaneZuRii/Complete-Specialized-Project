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

$action = $_GET['action'] ?? '';

if ($action === 'get_staff') {
    $customer_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    
    if ($customer_user_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }
    
    $staff_sql = "SELECT id FROM users WHERE (role = 'admin' OR role = 'nhanvien') ORDER BY id ASC LIMIT 1";
    $staff_stmt = $conn->prepare($staff_sql);
    if ($staff_stmt) {
        $staff_stmt->execute();
        $staff_result = $staff_stmt->get_result();
        $staff_row = $staff_result->fetch_assoc();
        $staff_stmt->close();
        
        if ($staff_row) {
            echo json_encode([
                'success' => true,
                'staff_id' => (int)$staff_row['id']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Không tìm thấy nhân viên.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi truy vấn database.'
        ]);
    }
    exit;
}

$user = null;
$user_balance = 0;

if (!empty($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    
    $sql = "SELECT id, fullname, avatar, phone, email, city, district, ward, role FROM users WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user) {
            try {
                $balance_sql = "SELECT COALESCE(balance, 0) as balance FROM users WHERE id = ?";
                $balance_stmt = $conn->prepare($balance_sql);
                if ($balance_stmt) {
                    $balance_stmt->bind_param('i', $user_id);
                    if ($balance_stmt->execute()) {
                        $balance_result = $balance_stmt->get_result();
                        if ($balance_row = $balance_result->fetch_assoc()) {
                            $user_balance = floatval($balance_row['balance'] ?? 0);
                        }
                    }
                    $balance_stmt->close();
                }
            } catch (mysqli_sql_exception $e) {
                $user_balance = 0;
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'user' => $user,
    'user_balance' => $user_balance
]);
?>


<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/db.php';

function respond($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['email']) || !isset($input['password'])) {
        respond([
            'success' => false,
            'message' => 'Email và password là bắt buộc',
        ], 400);
    }
    
    $email = trim($input['email']);
    $password = trim($input['password']);
    
    if (empty($email) || empty($password)) {
        respond([
            'success' => false,
            'message' => 'Email và password không được để trống',
        ], 400);
    }
    
    try {
        $stmt = $conn->prepare('SELECT id, fullname, email, role, avatar, balance, phone, password FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if (!$user) {
            respond([
                'success' => false,
                'message' => 'Email hoặc mật khẩu không chính xác',
            ], 401);
        }
        
        if (!password_verify($password, $user['password'])) {
            respond([
                'success' => false,
                'message' => 'Email hoặc mật khẩu không chính xác',
            ], 401);
        }
        
        unset($user['password']);
        
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        $token = bin2hex(random_bytes(32));

        logActivity($conn, (int)$user['id'], 'login', 'Đăng nhập vào hệ thống', null, null);
        
        respond([
            'success' => true,
            'message' => 'Đăng nhập thành công',
            'token' => $token,
            'user' => [
                'id' => (int)$user['id'],
                'fullname' => $user['fullname'],
                'email' => $user['email'],
                'role' => $user['role'],
                'avatar' => $user['avatar'],
                'balance' => (float)$user['balance'],
                'phone' => $user['phone'],
            ]
        ], 200);
        
    } catch (Exception $e) {
        respond([
            'success' => false,
            'message' => 'Lỗi server: ' . $e->getMessage(),
        ], 500);
    }
}

if ($method === 'GET') {
    $token = null;
    
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        $matches = [];
        if (preg_match('/Bearer\s+(.+)/', $headers['Authorization'], $matches)) {
            $token = $matches[1];
        }
    }
    
    if (!$token) {
        respond([
            'success' => false,
            'message' => 'Không có token',
        ], 401);
    }
    

    respond([
        'success' => true,
        'message' => 'Token hợp lệ',
    ], 200);
}

respond([
    'success' => false,
    'message' => 'Phương thức không được hỗ trợ',
], 405);

<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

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

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'POST') {
    respond(['success' => false, 'message' => 'Phương thức không được hỗ trợ'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    respond(['success' => false, 'message' => 'Dữ liệu không hợp lệ'], 400);
}

$fullname = trim($input['fullname'] ?? '');
$email = trim($input['email'] ?? '');
$password = trim($input['password'] ?? '');

if ($fullname === '' || $email === '' || $password === '') {
    respond(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'Email không hợp lệ'], 400);
}

try {
    $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->bind_param('s', $email);
    $check->execute();
    $res = $check->get_result();
    if ($res && $res->fetch_assoc()) {
        $check->close();
        respond(['success' => false, 'message' => 'Email đã được đăng ký'], 409);
    }
    $check->close();

    $hashed = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $conn->prepare('INSERT INTO users (fullname, email, password, role, balance) VALUES (?, ?, ?, "khach", 0)');
    if (!$stmt) {
        respond(['success' => false, 'message' => 'Không thể chuẩn bị truy vấn'], 500);
    }
    $stmt->bind_param('sss', $fullname, $email, $hashed);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        respond(['success' => false, 'message' => 'Đăng ký thất bại'], 500);
    }

    respond(['success' => true, 'message' => 'Đăng ký thành công']);

} catch (Exception $e) {
    respond(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
}

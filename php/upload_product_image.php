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

if (!isset($_FILES['image'])) {
    echo json_encode(['success' => false, 'message' => 'Không có file được upload.']);
    exit;
}

$file = $_FILES['image'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxSize = 10 * 1024 * 1024;

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Chỉ chấp nhận file ảnh (JPEG, PNG, GIF, WebP).']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Kích thước file không được vượt quá 10MB.']);
    exit;
}

$uploadDir = __DIR__ . '/uploads/products/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$fileName = 'product_' . time() . '_' . uniqid() . '.' . $extension;
$filePath = $uploadDir . $fileName;

if (move_uploaded_file($file['tmp_name'], $filePath)) {
    $relativePath = 'uploads/products/' . $fileName;
    echo json_encode([
        'success' => true,
        'message' => 'Upload ảnh thành công.',
        'image_path' => $relativePath
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi upload file.']);
}
?>


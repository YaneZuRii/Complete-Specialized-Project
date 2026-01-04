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

if (!isset($_FILES['image'])) {
    echo json_encode(['success' => false, 'message' => 'Không có file được upload.']);
    exit;
}

$file = $_FILES['image'];
$type = isset($_POST['type']) ? trim($_POST['type']) : 'general';
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxSize = 10 * 1024 * 1024; // 10MB

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Chỉ chấp nhận file ảnh (JPEG, PNG, GIF, WebP).']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Kích thước file không được vượt quá 10MB.']);
    exit;
}

// Tạo thư mục upload nếu chưa có
$uploadDir = __DIR__ . '/uploads/';
if ($type === 'feedback') {
    $uploadDir = __DIR__ . '/uploads/feedback/';
}

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Tạo tên file unique
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = $type . '_' . time() . '_' . $USER_ID . '_' . uniqid() . '.' . $extension;
$filepath = $uploadDir . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // Trả về đường dẫn relative từ thư mục gốc
    $relativePath = 'uploads/' . ($type === 'feedback' ? 'feedback/' : '') . $filename;
    echo json_encode([
        'success' => true,
        'url' => $relativePath,
        'message' => 'Upload thành công.'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi upload file.']);
}
?>


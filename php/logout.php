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

require_once __DIR__ . '/db.php';

if (!empty($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    logActivity($conn, $user_id, 'logout', 'Đăng xuất khỏi hệ thống', null, null);
}

session_destroy();
$_SESSION = [];

echo json_encode([
    'success' => true,
    'message' => 'Đăng xuất thành công'
]);
?>


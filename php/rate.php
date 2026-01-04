<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/db.php';

function respond($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    respond(['success' => false, 'message' => 'Lỗi kết nối database'], 500);
}
$conn->set_charset('utf8mb4');

if (empty($_SESSION['user_id'])) {
    respond(['success' => false, 'message' => 'Cần đăng nhập để đánh giá'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Phương thức không hỗ trợ'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = isset($input['order_id']) ? intval($input['order_id']) : 0;
$rating = isset($input['rating']) ? intval($input['rating']) : 0;
$content = trim($input['content'] ?? '');
$images = $input['images'] ?? null; 
$userId = (int)$_SESSION['user_id'];

if ($orderId <= 0 || $rating < 1 || $rating > 5) {
    respond(['success' => false, 'message' => 'Dữ liệu không hợp lệ'], 400);
}

$orderSql = "SELECT id, user_id, product_id, status FROM orders WHERE id = ? LIMIT 1";
$orderStmt = $conn->prepare($orderSql);
if (!$orderStmt) {
    respond(['success' => false, 'message' => 'Không thể kiểm tra đơn hàng'], 500);
}
$orderStmt->bind_param('i', $orderId);
$orderStmt->execute();
$orderRes = $orderStmt->get_result();
$order = $orderRes->fetch_assoc();
$orderStmt->close();

if (!$order || intval($order['user_id']) !== $userId || $order['status'] !== 'completed') {
    respond(['success' => false, 'message' => 'Đơn hàng không hợp lệ để đánh giá'], 403);
}

$checkSql = "SELECT id FROM reviews WHERE order_id = ? AND user_id = ? LIMIT 1";
$checkStmt = $conn->prepare($checkSql);
if ($checkStmt) {
    $checkStmt->bind_param('ii', $orderId, $userId);
    $checkStmt->execute();
    $has = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    if ($has) {
        respond(['success' => false, 'message' => 'Bạn đã đánh giá đơn hàng này'], 409);
    }
}

$imagesJson = null;
if (is_array($images)) {
    $imagesJson = json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

$insertSql = "INSERT INTO reviews (user_id, order_id, rating, content, images) VALUES (?, ?, ?, ?, ?)";
$insertStmt = $conn->prepare($insertSql);
if (!$insertStmt) {
    respond(['success' => false, 'message' => 'Không thể lưu đánh giá'], 500);
}
$insertStmt->bind_param('iiiss', $userId, $orderId, $rating, $content, $imagesJson);
$ok = $insertStmt->execute();
$insertStmt->close();

if (!$ok) {
    respond(['success' => false, 'message' => 'Lưu đánh giá thất bại'], 500);
}

respond(['success' => true, 'message' => 'Đã gửi đánh giá thành công']);

?>
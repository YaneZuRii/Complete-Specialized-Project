<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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
$status = isset($_GET['status']) ? trim($_GET['status']) : 'pending';

$count = 0;
try {
    $sql = "SELECT COUNT(*) AS cnt FROM orders WHERE user_id = ? AND status = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('is', $user_id, $status);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = (int)($row['cnt'] ?? 0);
        }
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    $count = 0;
}

echo json_encode([
    'success' => true,
    'count' => $count,
    'status' => $status
]);
?>


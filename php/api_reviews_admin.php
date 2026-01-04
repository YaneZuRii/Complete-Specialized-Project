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

try {
    $check_column = $conn->query("SHOW COLUMNS FROM reviews LIKE 'response_text'");
    $has_response_text = ($check_column && $check_column->num_rows > 0);
    if ($check_column) $check_column->free();
    
    if (!$has_response_text) {
        $conn->query("ALTER TABLE reviews ADD COLUMN response_text TEXT DEFAULT NULL AFTER images");
    }
} catch (mysqli_sql_exception $e) {
    error_log('Error checking/adding response_text column: ' . $e->getMessage());
}

$reviews = [];
try {
    $reviews_sql = "SELECT r.id, r.user_id, r.order_id, r.rating, r.content, r.images, r.created_at,
                    COALESCE(r.response_text, '') as response_text,
                    u.fullname, u.avatar, 
                    o.created_at as order_date, o.product_name, o.product_id
                    FROM reviews r
                    LEFT JOIN users u ON r.user_id = u.id
                    LEFT JOIN orders o ON r.order_id = o.id
                    ORDER BY r.created_at DESC
                    LIMIT 100";
    $reviews_result = $conn->query($reviews_sql);
    if ($reviews_result) {
        while ($row = $reviews_result->fetch_assoc()) {
            if (!empty($row['images']) && is_string($row['images'])) {
                $decoded = json_decode($row['images'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $row['images'] = $decoded;
                }
            }
            $reviews[] = $row;
        }
    } else {
        error_log('Query failed: ' . $conn->error);
    }
} catch (mysqli_sql_exception $e) {
    error_log('Error fetching reviews: ' . $e->getMessage());
}

error_log('Total reviews found: ' . count($reviews));

echo json_encode([
    'success' => true,
    'reviews' => $reviews,
    'count' => count($reviews)
], JSON_UNESCAPED_UNICODE);
?>


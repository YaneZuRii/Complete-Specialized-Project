<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
require_once 'db.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi kết nối database.']);
    exit;
}
$conn->set_charset('utf8mb4');

function fix_image_path($path) {
    if (empty($path)) return '';
    
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }
    
    if (strpos($path, '../') === 0) {
        return $path;
    }
    
    $cleanPath = str_replace('../', '', $path);
    
    if (strpos($cleanPath, 'uploads/') === 0) {
        return $cleanPath; 
    } else if (strpos($cleanPath, 'img/') === 0) {
        return '../' . $cleanPath;
    }
    
    if (strpos($path, 'uploads/') === 0) {
        return $path; 
    } else if (strpos($path, 'img/') === 0) {
        return '../' . $path;
    }
    
    return $path;
}

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID sản phẩm không hợp lệ'
    ]);
    exit;
}

$rentCount = 0;
$reviewCount = 0;
$reviews = [];

$rentSql = "SELECT COUNT(*) as count FROM orders WHERE product_id = ? AND status = 'completed'";
$rentStmt = $conn->prepare($rentSql);
if ($rentStmt) {
    $rentStmt->bind_param('i', $productId);
    $rentStmt->execute();
    $rentResult = $rentStmt->get_result();
    if ($rentRow = $rentResult->fetch_assoc()) {
        $rentCount = (int)$rentRow['count'];
    }
    $rentStmt->close();
}

try {
    $check_column = $conn->query("SHOW COLUMNS FROM reviews LIKE 'response_text'");
    $has_response_text = ($check_column && $check_column->num_rows > 0);
    if ($check_column) $check_column->free();
    
    if (!$has_response_text) {
        $conn->query("ALTER TABLE reviews ADD COLUMN response_text TEXT DEFAULT NULL AFTER images");
    }
} catch (mysqli_sql_exception $e) {
}

// Lấy đánh giá từ reviews
$reviewsSql = "SELECT r.*, COALESCE(r.response_text, '') as response_text, u.fullname, u.avatar, o.product_name
                FROM reviews r
                INNER JOIN orders o ON r.order_id = o.id
                LEFT JOIN users u ON r.user_id = u.id
                WHERE o.product_id = ?
                ORDER BY r.created_at DESC
                LIMIT 50";
$reviewsStmt = $conn->prepare($reviewsSql);
if ($reviewsStmt) {
    $reviewsStmt->bind_param('i', $productId);
    $reviewsStmt->execute();
    $reviewsResult = $reviewsStmt->get_result();
    while ($row = $reviewsResult->fetch_assoc()) {
        $images = [];
        if (!empty($row['images'])) {
            $imgData = json_decode($row['images'], true);
            if (is_array($imgData)) {
                $images = $imgData;
            }
        }
        
        $reviews[] = [
            'user' => $row['fullname'] ?? 'Khách hàng',
            'avatar' => fix_image_path($row['avatar'] ?? '../uploads/default-avatar.png'),
            'text' => $row['content'] ?? '',
            'rating' => (int)($row['rating'] ?? 0),
            'images' => $images,
            'created_at' => $row['created_at'] ?? '',
            'response_text' => $row['response_text'] ?? ''
        ];
    }
    $reviewsStmt->close();
}

$reviewCount = count($reviews);

echo json_encode([
    'success' => true,
    'rent_count' => $rentCount,
    'review_count' => $reviewCount,
    'reviews' => $reviews
]);
?>


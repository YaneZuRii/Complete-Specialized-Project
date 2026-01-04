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

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
    exit;
}

$name = trim($input['name'] ?? '');
$category = trim($input['category'] ?? '');
$description = trim($input['description'] ?? '');
$test = isset($input['test']) ? floatval($input['test']) : null;
$fest = isset($input['fest']) ? floatval($input['fest']) : null;
$shoot = isset($input['shoot']) ? floatval($input['shoot']) : null;
$gtd = isset($input['gtd']) ? floatval($input['gtd']) : null;
$discount = isset($input['discount']) ? floatval($input['discount']) : 0;
$cover_image = trim($input['cover_image'] ?? '');
$images = isset($input['images']) && is_array($input['images']) ? $input['images'] : [];
$images_json = !empty($images) ? json_encode($images) : null;

if (empty($name) || empty($category)) {
    echo json_encode(['success' => false, 'message' => 'Tên sản phẩm và phân loại là bắt buộc.']);
    exit;
}

if ($discount < 0 || $discount > 100) {
    echo json_encode(['success' => false, 'message' => 'Giảm giá phải từ 0 đến 100%.']);
    exit;
}

$price = $fest ?? $test ?? $shoot ?? $gtd ?? 0;

try {
    $sql = "INSERT INTO products (name, category, description, test, fest, shoot, gtd, discount, price, cover_image, images) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param(
            'sssddddddss',
            $name,
            $category,
            $description,
            $test,
            $fest,
            $shoot,
            $gtd,
            $discount,
            $price,
            $cover_image,
            $images_json
        );
                if ($stmt->execute()) {
            $product_id = $conn->insert_id;
            
            if (function_exists('logActivity')) {
                logActivity($conn, $USER_ID, 'create_product', "Thêm sản phẩm: " . $name, $product_id, 'product');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Thêm sản phẩm thành công.',
                'product_id' => $product_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi thêm sản phẩm: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
}
?>


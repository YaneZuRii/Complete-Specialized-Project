<?php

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

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 4;

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid product_id']);
    exit;
}

$conn->set_charset('utf8mb4');

function fix_image_path_for_api($path) {
    if (empty($path)) return 'img/default.jpg';
    
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }
    
    if (strpos($path, '../') === 0) {
        return $path;
    }
    
    $cleanPath = str_replace('../', '', $path);
    
    // Kiểm tra file trong php/uploads/ (sản phẩm mới)
    if (file_exists(__DIR__ . '/' . $cleanPath)) {
        if (strpos($cleanPath, 'uploads/') === 0) {
            return $cleanPath; 
        } else if (strpos($cleanPath, 'img/') === 0) {
            return '../' . $cleanPath; 
        }
        return $cleanPath;
    }
    else if (file_exists(__DIR__ . '/../' . $cleanPath)) {
        if (strpos($cleanPath, 'img/') === 0 || strpos($cleanPath, 'uploads/') === 0) {
            return '../' . $cleanPath;
        }
        return '../' . $cleanPath;
    }
    else if (strpos($path, 'uploads/') === 0) {
        return $path;
    } else if (strpos($path, 'img/') === 0) {
        return '../' . $path;
    }
    
    return $path;
}

try {
    $current_sql = "SELECT category, name FROM products WHERE id = ? LIMIT 1";
    $current_stmt = $conn->prepare($current_sql);
    $current_stmt->bind_param('i', $product_id);
    $current_stmt->execute();
    $current_result = $current_stmt->get_result();
    $current_product = $current_result->fetch_assoc();
    $current_stmt->close();
    
    if (!$current_product) {
        echo json_encode(['success' => false, 'error' => 'Product not found']);
        exit;
    }
    
    $category = $current_product['category'];
    $product_name = $current_product['name'];
    
    // Gợi ý 1: Sản phẩm cùng category (ưu tiên)
    $suggestions = [];
    
    $same_cat_sql = "SELECT id, name, category, cover_image, test, fest, shoot, discount 
                     FROM products 
                     WHERE category = ? AND id != ? 
                     ORDER BY id DESC 
                     LIMIT ?";
    $same_cat_stmt = $conn->prepare($same_cat_sql);
    $same_cat_stmt->bind_param('sii', $category, $product_id, $limit);
    $same_cat_stmt->execute();
    $same_cat_result = $same_cat_stmt->get_result();
    
    while ($row = $same_cat_result->fetch_assoc()) {
        $coverImg = $row['cover_image'] ?? 'img/default.jpg';
        $suggestions[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'cover_image' => fix_image_path_for_api($coverImg),
            'test' => (float)$row['test'],
            'fest' => (float)$row['fest'],
            'shoot' => (float)$row['shoot'],
            'discount' => (int)$row['discount']
        ];
    }
    $same_cat_stmt->close();
    
    if (count($suggestions) < $limit) {
        $remaining = $limit - count($suggestions);
        $popular_sql = "SELECT p.id, p.name, p.category, p.cover_image, p.test, p.fest, p.shoot, p.discount,
                        COUNT(o.id) as order_count
                        FROM products p
                        LEFT JOIN orders o ON p.id = o.product_id AND o.status = 'completed'
                        WHERE p.id != ?
                        GROUP BY p.id
                        ORDER BY order_count DESC, p.id DESC
                        LIMIT ?";
        $popular_stmt = $conn->prepare($popular_sql);
        $popular_stmt->bind_param('ii', $product_id, $remaining);
        $popular_stmt->execute();
        $popular_result = $popular_stmt->get_result();
        
        $existing_ids = array_column($suggestions, 'id');
        while ($row = $popular_result->fetch_assoc() && count($suggestions) < $limit) {
            if (!in_array($row['id'], $existing_ids)) {
                $coverImg = $row['cover_image'] ?? 'img/default.jpg';
                $suggestions[] = [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'category' => $row['category'],
                    'cover_image' => fix_image_path_for_api($coverImg),
                    'test' => (float)$row['test'],
                    'fest' => (float)$row['fest'],
                    'shoot' => (float)$row['shoot'],
                    'discount' => (int)$row['discount']
                ];
                $existing_ids[] = $row['id'];
            }
        }
        $popular_stmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'suggestions' => $suggestions,
        'current_product' => [
            'id' => $product_id,
            'name' => $product_name,
            'category' => $category
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (mysqli_sql_exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}


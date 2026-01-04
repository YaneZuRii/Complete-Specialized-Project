<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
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

$USER_ID = 0;
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    $USER_ID = (int)$_SESSION['user_id'];
}

$knownCats = [
    'Genshin Impact','League of Legends','HSR','Valorant','Liên quân',
    'Nhật bình','Áo dài','Áo tất','Váy tiệc'
];

$jsonInput = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $jsonInput = json_decode($rawInput, true);
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? ($jsonInput['action'] ?? 'list');
$category = $_GET['category'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
$sections = isset($_GET['sections']) ? $_GET['sections'] : '';
$productId = isset($jsonInput['id']) ? (int)$jsonInput['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0));

if ($action === 'delete') {
    error_log("Delete request - action: $action, productId: $productId, USER_ID: $USER_ID, SESSION user_id: " . ($_SESSION['user_id'] ?? 'not set'));
    error_log("JSON input: " . json_encode($jsonInput));
}

if ($action === 'admin_list') {
    if (empty($USER_ID)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    
    // Check role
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
    
    $products = [];
    $sql = "SELECT id, name, price, image, cover_image, images, description, discount, fest, created_at FROM products ORDER BY id DESC LIMIT 500";
    $res = $conn->query($sql);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $products[] = $r;
        }
    } else {
        if ($conn->errno == 1146) {
            $create = "CREATE TABLE IF NOT EXISTS `products` (
                `id` int NOT NULL AUTO_INCREMENT,
                `name` varchar(255) NOT NULL,
                `price` decimal(10,2) NOT NULL DEFAULT '0.00',
                `image` varchar(255) DEFAULT NULL,
                `cover_image` varchar(255) DEFAULT NULL,
                `images` text DEFAULT NULL,
                `description` text,
                `discount` decimal(5,2) DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $conn->query($create);
            $res2 = $conn->query($sql);
            if ($res2) {
                while ($r = $res2->fetch_assoc()) {
                    $products[] = $r;
                }
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi truy vấn: ' . $conn->error
            ]);
            exit;
        }
    }
    
    echo json_encode([
        'success' => true,
        'products' => $products
    ]);
    exit;
}

if ($action === 'delete' && $productId > 0) {
    if (empty($_SESSION['user_id']) || empty($USER_ID)) {
        error_log("Delete unauthorized - SESSION user_id: " . ($_SESSION['user_id'] ?? 'not set') . ", USER_ID: $USER_ID");
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    
    error_log("Delete request - action: $action, productId: $productId, USER_ID: $USER_ID, SESSION user_id: " . $_SESSION['user_id']);
    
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
    
    $get_product_sql = "SELECT name, cover_image, images FROM products WHERE id = ? LIMIT 1";
    $get_product_stmt = $conn->prepare($get_product_sql);
    $product_name = '';
    if ($get_product_stmt) {
        $get_product_stmt->bind_param('i', $productId);
        $get_product_stmt->execute();
        $product_result = $get_product_stmt->get_result();
        if ($product_row = $product_result->fetch_assoc()) {
            $product_name = $product_row['name'] ?? 'Sản phẩm #' . $productId;
            
            if (!empty($product_row['cover_image']) && file_exists(__DIR__ . '/../' . $product_row['cover_image'])) {
                @unlink(__DIR__ . '/../' . $product_row['cover_image']);
            }
            if (!empty($product_row['images'])) {
                $arr = json_decode($product_row['images'], true);
                if (is_array($arr)) {
                    foreach ($arr as $f) {
                        if (!empty($f) && file_exists(__DIR__ . '/../' . $f)) {
                            @unlink(__DIR__ . '/../' . $f);
                        }
                    }
                }
            }
        }
        $get_product_stmt->close();
    }
    
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $productId);
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            
            if (function_exists('logActivity')) {
                logActivity($conn, $USER_ID, 'delete_product', "Xóa sản phẩm: " . $product_name, $productId, 'product');
            }
            
            if ($affected_rows > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Xóa sản phẩm thành công.',
                    'affected_rows' => $affected_rows
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy sản phẩm để xóa hoặc đã bị xóa trước đó.'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Xóa thất bại: ' . $stmt->error
            ]);
        }
        $stmt->close();
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi DB: ' . $conn->error
        ]);
    }
    exit;
}

if ($productId > 0) {
    $sql = "SELECT id, name, description, category, cover_image, images, test, fest, shoot, gtd, discount, price, created_at FROM products WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $product = $res->fetch_assoc();
            if (!empty($product['images'])) {
                if (is_string($product['images'])) {
                    $imgs = json_decode($product['images'], true);
                    if (is_array($imgs)) {
                        $product['images'] = $imgs;
                    } else {
                        $product['images'] = [];
                    }
                }
            } else {
                $product['images'] = [];
            }
            echo json_encode([
                'success' => true,
                'product' => $product
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ]);
        }
        $stmt->close();
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi truy vấn database'
        ]);
    }
    exit;
}

if ($action === 'delete_image' && $productId > 0) {
    if (empty($USER_ID)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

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

    $jsonInput = json_decode(file_get_contents('php://input'), true);
    $imagePath = trim($jsonInput['image_path'] ?? '');

    if (empty($imagePath)) {
        echo json_encode(['success' => false, 'message' => 'Không có đường dẫn ảnh.']);
        exit;
    }

    $get_sql = "SELECT images FROM products WHERE id = ? LIMIT 1";
    $get_stmt = $conn->prepare($get_sql);
    if (!$get_stmt) {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn.']);
        exit;
    }

    $get_stmt->bind_param('i', $productId);
    $get_stmt->execute();
    $result = $get_stmt->get_result();
    $product_row = $result->fetch_assoc();
    $get_stmt->close();

    if (!$product_row) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy sản phẩm.']);
        exit;
    }

    $images = [];
    if (!empty($product_row['images'])) {
        $decoded = json_decode($product_row['images'], true);
        if (is_array($decoded)) {
            $images = $decoded;
        }
    }

    $normalizedPath = str_replace('/api/', '', str_replace('/php/', '', $imagePath));
    $images = array_filter($images, function($img) use ($normalizedPath) {
        $normalizedImg = str_replace('/api/', '', str_replace('/php/', '', $img));
        return $normalizedImg !== $normalizedPath;
    });
    $images = array_values($images); 

    $filePath = __DIR__ . '/' . $normalizedPath;
    if (file_exists($filePath)) {
        @unlink($filePath);
    }

    $images_json = !empty($images) ? json_encode($images) : null;
    $update_sql = "UPDATE products SET images = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if ($update_stmt) {
        $update_stmt->bind_param('si', $images_json, $productId);
        if ($update_stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Xóa ảnh thành công.',
                'images' => $images
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật: ' . $update_stmt->error]);
        }
        $update_stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
    }
    exit;
}

if ($action === 'update' && $productId > 0) {
    if (empty($USER_ID)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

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

    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    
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
    $stock = isset($input['stock']) ? intval($input['stock']) : 0;
    $cover_image = trim($input['cover_image'] ?? '');
    $images = isset($input['images']) && is_array($input['images']) ? $input['images'] : [];

    if (empty($name) || empty($category)) {
        echo json_encode(['success' => false, 'message' => 'Tên sản phẩm và phân loại là bắt buộc.']);
        exit;
    }

    if ($discount < 0 || $discount > 100) {
        echo json_encode(['success' => false, 'message' => 'Giảm giá phải từ 0 đến 100%.']);
        exit;
    }

    $price = $fest ?? $test ?? $shoot ?? $gtd ?? 0;
    $images_json = !empty($images) ? json_encode($images) : null;

    try {
        $sql = "UPDATE products SET name = ?, category = ?, description = ?, test = ?, fest = ?, shoot = ?, gtd = ?, discount = ?, price = ?, cover_image = ?, images = ?, stock = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('sssddddddssii', $name, $category, $description, $test, $fest, $shoot, $gtd, $discount, $price, $cover_image, $images_json, $stock, $productId);
            if ($stmt->execute()) {
                $affectedRows = $stmt->affected_rows;
                
                if ($affectedRows === 0) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Không tìm thấy sản phẩm hoặc dữ liệu không thay đổi.'
                    ]);
                    $stmt->close();
                    exit;
                }
                
                if (function_exists('logActivity')) {
                    logActivity($conn, $USER_ID, 'update_product', "Cập nhật sản phẩm: " . $name, $productId, 'product');
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Cập nhật sản phẩm thành công.',
                    'affected_rows' => $affectedRows
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật sản phẩm: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'sections') {
    $sectionsData = json_decode($sections, true);
    if (!is_array($sectionsData)) {
        $sectionsData = [
            ['title'=>'Genshin Impact','cats'=>['Genshin Impact']],
            ['title'=>'League of Legends','cats'=>['League of Legends']],
            ['title'=>'HSR','cats'=>['HSR']],
            ['title'=>'Valorant','cats'=>['Valorant']],
            ['title'=>'Liên quân','cats'=>['Liên quân']],
            ['title'=>'Váy tiệc','cats'=>['Váy tiệc']],
            ['title'=>'Nhật bình','cats'=>['Nhật bình']],
            ['title'=>'Áo dài','cats'=>['Áo dài']],
            ['title'=>'Áo tất','cats'=>['Áo tất']],
        ];
    }
    
    $result = [];
    
    foreach ($sectionsData as $sec) {
        $cats = $sec['cats'] ?? [];
        $invert = !empty($sec['invert']);
        $all = !empty($sec['all']);
        $sectionLimit = isset($sec['limit']) ? (int)$sec['limit'] : 4;
        
        $products = [];
        
        if ($all) {
            $sql = "SELECT id, name, fest, discount, cover_image, images, image, category FROM products ORDER BY id DESC LIMIT ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $sectionLimit);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($res && $row = $res->fetch_assoc()) {
                    $products[] = $row;
                }
                $stmt->close();
            }
        } else if (!empty($cats)) {
            $placeholders = implode(',', array_fill(0, count($cats), '?'));
            $types = str_repeat('s', count($cats)) . 'i';
            $where = $invert ? "WHERE category NOT IN ($placeholders)" : "WHERE category IN ($placeholders)";
            $sql = "SELECT id, name, fest, discount, cover_image, images, image, category FROM products $where ORDER BY id DESC LIMIT ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $params = array_merge($cats, [$sectionLimit]);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($res && $row = $res->fetch_assoc()) {
                    $products[] = $row;
                }
                $stmt->close();
            }
        } else {
            $sql = "SELECT id, name, fest, discount, cover_image, images, image, category FROM products ORDER BY id DESC LIMIT ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $sectionLimit);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($res && $row = $res->fetch_assoc()) {
                    $products[] = $row;
                }
                $stmt->close();
            }
        }
        
        $result[$sec['title']] = $products;
    }
    
    echo json_encode([
        'success' => true,
        'products' => $result
    ]);
    
} else {
    $products = [];
    $catParam = trim($category);
    
    if ($catParam) {
        if (strtolower($catParam) === 'others') {
            $placeholders = implode(',', array_fill(0, count($knownCats), '?'));
            $types = str_repeat('s', count($knownCats)) . 'i';
            $sql = "SELECT id, name, fest, discount, cover_image, images, image, category FROM products WHERE category NOT IN ($placeholders) ORDER BY id DESC LIMIT ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $params = array_merge($knownCats, [$limit]);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($res && $row = $res->fetch_assoc()) {
                    $products[] = $row;
                }
                $stmt->close();
            }
        } else {
            $cats = array_filter(array_map('trim', explode(',', $catParam)));
            if (!empty($cats)) {
                $placeholders = implode(',', array_fill(0, count($cats), '?'));
                $types = str_repeat('s', count($cats)) . 'i';
                $sql = "SELECT id, name, fest, discount, cover_image, images, image, category FROM products WHERE category IN ($placeholders) ORDER BY id DESC LIMIT ?";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $params = array_merge($cats, [$limit]);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while ($res && $row = $res->fetch_assoc()) {
                        $products[] = $row;
                    }
                    $stmt->close();
                }
            }
        }
    }
    
    if (empty($products)) {
        $sql = "SELECT id, name, fest, discount, cover_image, images, image, category FROM products ORDER BY id DESC LIMIT ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('i', $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && $row = $res->fetch_assoc()) {
                $products[] = $row;
            }
            $stmt->close();
        }
    }
    
    echo json_encode([
        'success' => true,
        'products' => $products
    ]);
}
?>


<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/db.php';

function respond($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function normalizeImage(string $path = null): ?string {
    if (!$path) return null;
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) return $path;

    $clean = ltrim(str_replace('..', '', $path), '/');

    if (file_exists(__DIR__ . '/' . $clean)) {
        return $clean;
    }

    if (file_exists(__DIR__ . '/../' . $clean)) {
        return '../' . $clean;
    }

    return $path;
}

function mapProduct(array $row): array {
    $test  = isset($row['test'])  ? floatval($row['test'])  : null;
    $fest  = isset($row['fest'])  ? floatval($row['fest'])  : null;
    $shoot = isset($row['shoot']) ? floatval($row['shoot']) : null;
    $gtd   = isset($row['gtd'])   ? floatval($row['gtd'])   : null;

    $basePrice = floatval($gtd ?? $row['price'] ?? $fest ?? 0);
    $discount = isset($row['discount']) ? floatval($row['discount']) : 0;
    $finalPrice = $basePrice;
    if ($discount > 0 && $discount < 100) {
        $finalPrice = $basePrice * (1 - $discount / 100);
    }

    $images = [];
    if (!empty($row['images'])) {
        $decoded = json_decode($row['images'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $img) {
                $fixed = normalizeImage($img);
                if ($fixed) $images[] = $fixed;
            }
        }
    }

    $cover = null;
    if (!empty($row['cover_image'])) {
        $cover = normalizeImage($row['cover_image']);
    } elseif (!empty($row['image'])) {
        $cover = normalizeImage($row['image']);
    } elseif (!empty($images)) {
        $cover = $images[0];
    }

    return [
        'id' => intval($row['id'] ?? 0),
        'name' => $row['name'] ?? 'Sản phẩm',
        'category' => $row['category'] ?? null,
        'price' => $finalPrice,
        'original_price' => $basePrice,
        'discount' => $discount,
        'description' => $row['description'] ?? '',
        'cover_image' => $cover,
        'image' =>  $cover,
        'images' => $images,
        'test' => $test,
        'fest' => $fest,
        'shoot' => $shoot,
        'gtd' => $gtd,
        'stock' => isset($row['stock']) ? intval($row['stock']) : null,
        'is_active' => isset($row['is_active']) ? intval($row['is_active']) : null,
    ];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM products WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                respond(['success' => true, 'product' => mapProduct($row)]);
            }
        }
        $stmt->close();
    }
    respond(['success' => false, 'message' => 'Không tìm thấy sản phẩm'], 404);
}

if ($method === 'GET') {
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(100, intval($_GET['limit'] ?? 12)));
    $offset = ($page - 1) * $limit;
    $search = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');

    $params = [];
    $types = '';
    $wheres = [];

    if ($search !== '') {
        $wheres[] = "name LIKE ?";
        $params[] = '%' . $search . '%';
        $types .= 's';
    }
    //loc theo danh muc
    if ($category !== '') {
        $cats = array_filter(array_map('trim', explode(',', $category)));
        if (!empty($cats)) {
            $placeholders = implode(',', array_fill(0, count($cats), '?'));
            $wheres[] = "category IN ($placeholders)";
            foreach ($cats as $cat) {
                $params[] = $cat;
                $types .= 's';
            }
        }
    }

    $whereSql = '';
    if (!empty($wheres)) {
        $whereSql = 'WHERE ' . implode(' AND ', $wheres);
    }

    $sql = "SELECT * FROM products $whereSql ORDER BY id DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond(['success' => false, 'message' => 'Không chuẩn bị được truy vấn'], 500);
    }

    $types .= 'ii';
    $params[] = $limit;
    $params[] = $offset;
    $stmt->bind_param($types, ...$params);

    if (!$stmt->execute()) {
        $stmt->close();
        respond(['success' => false, 'message' => 'Không thể truy vấn dữ liệu'], 500);
    }

    $res = $stmt->get_result();
    $products = [];
    while ($row = $res->fetch_assoc()) {
        $products[] = mapProduct($row);
    }
    $stmt->close();

    respond([
        'success' => true,
        'products' => $products,
        'page' => $page,
        'limit' => $limit,
        'count' => count($products)
    ]);
}

respond(['success' => false, 'message' => 'Phương thức không hỗ trợ'], 405);

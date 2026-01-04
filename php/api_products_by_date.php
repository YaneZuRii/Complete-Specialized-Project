<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filter_date = isset($_GET['filter_date']) ? trim($_GET['filter_date']) : '';
    
    if (empty($filter_date)) {
        echo json_encode([
            'success' => true,
            'product_ids' => []
        ]);
        exit;
    }
    
    // Tính khoảng thời gian 5 ngày: từ (ngày filter - 2) đến (ngày filter + 2)
    // Ví dụ: filter ngày 27/12 thì kiểm tra từ 25/12 đến 29/12
    $selectedDate = new DateTime($filter_date);
    $startDate = clone $selectedDate;
    $startDate->modify('-2 days');
    $endDate = clone $selectedDate;
    $endDate->modify('+2 days');
    
    $startDateStr = $startDate->format('Y-m-d');
    $endDateStr = $endDate->format('Y-m-d');
    
    // Lấy danh sách product_id có đơn thuê với pickup_date trong khoảng 5 ngày này
    // Nếu có đơn thuê với pickup_date trong khoảng (filter_date - 2) đến (filter_date + 2)
    // thì sản phẩm đó không được chọn thuê trong khoảng này
    // Loại trừ các đơn hàng đã hoàn thành hoặc hủy 
    $sql = "SELECT DISTINCT product_id 
            FROM orders 
            WHERE status NOT IN ('cancelled', 'rejected', 'completed')
            AND product_id IS NOT NULL
            AND pickup_date >= ? 
            AND pickup_date <= ?";
    
    $stmt = $conn->prepare($sql);
    $product_ids = [];
    
    if ($stmt) {
        $stmt->bind_param('ss', $startDateStr, $endDateStr);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $product_ids[] = (int)$row['product_id'];
        }
        $stmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'product_ids' => $product_ids,
        'filter_date' => $filter_date,
        'date_range' => [
            'start' => $startDateStr,
            'end' => $endDateStr
        ]
    ]);
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}
?>


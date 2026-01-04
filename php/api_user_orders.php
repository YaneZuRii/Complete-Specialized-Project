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

        $sql = "SELECT 
                    o.id,
                    o.user_id,
                    o.product_id,
                    COALESCE(o.product_name, p.name) as product_name,
                    o.fullname,
                    o.phone,
                    o.email,
                    o.address,
                    o.pickup_date,
                    o.return_date,
                    o.pickup_time,
                    o.pickup_method,
                    o.rental_type,
                    o.payment_method,
                    COALESCE(o.deposit, 100000) as deposit,
                    COALESCE(o.rental_fee, 0) as rental_fee,
                    COALESCE(o.gtd, 0) as gtd,
                    COALESCE(o.total_amount, o.total, 0) as total_amount,
                    COALESCE(o.refund_amount, 0) as refund_amount,
                    COALESCE(o.current_payment, o.pay_now, 0) as current_payment,
                    o.status,
                    o.created_at,
                    u.city,
                    u.district,
                    u.ward,
                    CASE WHEN r.id IS NOT NULL THEN 1 ELSE 0 END as has_review
                FROM orders o 
                LEFT JOIN products p ON o.product_id = p.id 
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN reviews r ON r.order_id = o.id AND r.user_id = o.user_id
                WHERE o.user_id = ? AND o.product_id IS NOT NULL
                ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        if (empty($row['address']) && (!empty($row['ward']) || !empty($row['district']))) {
            $addressParts = [];
            if (!empty($row['ward'])) {
                $addressParts[] = $row['ward'];
            }
            if (!empty($row['district'])) {
                $addressParts[] = $row['district'];
            }
            $row['address'] = implode(', ', $addressParts);
        }
        
        $order = [
            'id' => (int)$row['id'],
            'product_id' => isset($row['product_id']) ? (int)$row['product_id'] : null,
            'product_name' => $row['product_name'] ?? '',
            'fullname' => $row['fullname'] ?? '',
            'phone' => $row['phone'] ?? '',
            'email' => $row['email'] ?? '',
            'address' => $row['address'] ?? '',
            'pickup_date' => $row['pickup_date'] ?? '',
            'return_date' => $row['return_date'] ?? '',
            'pickup_time' => $row['pickup_time'] ?? '',
            'pickup_method' => $row['pickup_method'] ?? '',
            'rental_type' => $row['rental_type'] ?? '',
            'payment_method' => $row['payment_method'] ?? '',
            'deposit' => floatval($row['deposit'] ?? 100000),
            'rental_fee' => floatval($row['rental_fee'] ?? 0),
            'gtd' => floatval($row['gtd'] ?? 0),
            'total_amount' => floatval($row['total_amount'] ?? 0),
            'refund_amount' => floatval($row['refund_amount'] ?? 0),
            'current_payment' => floatval($row['current_payment'] ?? 0),
            'status' => $row['status'] ?? 'pending',
            'created_at' => $row['created_at'] ?? '',
            'has_review' => (int)($row['has_review'] ?? 0) === 1
        ];
        $orders[] = $order;
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn database: ' . $conn->error]);
    exit;
}

echo json_encode([
    'success' => true,
    'orders' => $orders
]);
?>


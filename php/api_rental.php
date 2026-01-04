<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    $pickup_date = isset($_GET['pickup_date']) ? trim($_GET['pickup_date']) : '';
    $return_date = isset($_GET['return_date']) ? trim($_GET['return_date']) : '';
    
    if ($product_id <= 0 || empty($pickup_date) || empty($return_date)) {
        echo json_encode([
            'success' => false,
            'message' => 'Thông tin không hợp lệ.'
        ]);
        exit;
    }
    

    $check_sql = "SELECT COUNT(*) as conflict_count 
                  FROM orders 
                  WHERE product_id = ? 
                  AND status NOT IN ('cancelled', 'rejected', 'completed')
                  AND pickup_date <= ? 
                  AND return_date >= ?";
    
    $check_stmt = $conn->prepare($check_sql);
    $has_conflict = false;
    
    if ($check_stmt) {
        $check_stmt->bind_param('iss', 
            $product_id,
            $return_date,  
            $pickup_date  
        );
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_row = $check_result->fetch_assoc()) {
            $has_conflict = ((int)$check_row['conflict_count']) > 0;
        }
        $check_stmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'has_conflict' => $has_conflict
    ]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        error_log('API Rental POST: Invalid JSON input');
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }
    
    error_log('API Rental POST: Input data: ' . json_encode($input));
    
    $product_id = isset($input['product_id']) ? (int)$input['product_id'] : 0;
    $fullname = trim($input['fullname'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $email = trim($input['email'] ?? '');
    $address = trim($input['address'] ?? '');
    $pickup_date = trim($input['pickup_date'] ?? '');
    $return_date = trim($input['return_date'] ?? '');
    $pickup_time = trim($input['pickup_time'] ?? '');
    $pickup_method = trim($input['pickup_method'] ?? '');
    $rental_type = trim($input['rental_type'] ?? ''); // test, fest, shoot
    $payment_method = trim($input['payment_method'] ?? ''); // full hoặc deposit
    $deposit = isset($input['deposit']) ? floatval($input['deposit']) : 100000;
    $rental_fee = isset($input['rental_fee']) ? floatval($input['rental_fee']) : 0;
    $gtd = isset($input['gtd']) ? floatval($input['gtd']) : 0;
    $total_amount = isset($input['total_amount']) ? floatval($input['total_amount']) : 0;
    $refund_amount = isset($input['refund_amount']) ? floatval($input['refund_amount']) : 0;
    $current_payment = isset($input['current_payment']) ? floatval($input['current_payment']) : 0;
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Sản phẩm không hợp lệ.']);
        exit;
    }
    
    if (empty($fullname) || empty($phone) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin.']);
        exit;
    }
    
    if (empty($pickup_date) || empty($return_date)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng chọn ngày lấy và ngày trả.']);
        exit;
    }
    
    if (empty($rental_type)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng chọn loại thuê.']);
        exit;
    }
    
    // Lấy thông tin sản phẩm
    $product_sql = "SELECT name, test, fest, shoot, gtd FROM products WHERE id = ? LIMIT 1";
    $product_stmt = $conn->prepare($product_sql);
    $product_name = '';
    if ($product_stmt) {
        $product_stmt->bind_param('i', $product_id);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();
        if ($product_row = $product_result->fetch_assoc()) {
            $product_name = $product_row['name'] ?? '';
        }
        $product_stmt->close();
    }
    
    $conn->begin_transaction();
    
    try {
        // Kiểm tra số dư trước khi tạo đơn
        $balance_sql = "SELECT COALESCE(balance, 0) as balance FROM users WHERE id = ? LIMIT 1 FOR UPDATE";
        $balance_stmt = $conn->prepare($balance_sql);
        $current_balance = 0;
        if ($balance_stmt) {
            $balance_stmt->bind_param('i', $USER_ID);
            $balance_stmt->execute();
            $balance_result = $balance_stmt->get_result();
            if ($balance_row = $balance_result->fetch_assoc()) {
                $current_balance = floatval($balance_row['balance'] ?? 0);
            }
            $balance_stmt->close();
        }
        
        // Kiểm tra số dư có đủ không
        if ($current_balance < $current_payment) {
            $conn->rollback();
            echo json_encode([
                'success' => false,
                'message' => 'Số dư không đủ. Số dư hiện tại: ' . number_format($current_balance, 0, ',', '.') . 'đ. Cần: ' . number_format($current_payment, 0, ',', '.') . 'đ.'
            ]);
            exit;
        }
        
        // Tạo đơn hàng
        $order_sql = "INSERT INTO orders (
            user_id, product_id, product_name, fullname, phone, email, address,
            pickup_date, return_date, pickup_time, pickup_method,
            rental_type, payment_method, deposit, rental_fee, gtd,
            total_amount, refund_amount, current_payment, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
        
        $order_stmt = $conn->prepare($order_sql);
        if (!$order_stmt) {
            throw new Exception('Lỗi chuẩn bị truy vấn đơn hàng: ' . $conn->error);
        }
        
        $order_stmt->bind_param('iissssssssssddddddd', 
            $USER_ID, $product_id, $product_name, $fullname, $phone, $email, $address,
            $pickup_date, $return_date, $pickup_time, $pickup_method,
            $rental_type, $payment_method, $deposit, $rental_fee, $gtd,
            $total_amount, $refund_amount, $current_payment
        );
        
        if (!$order_stmt->execute()) {
            throw new Exception('Lỗi tạo đơn thuê: ' . $order_stmt->error);
        }
        
        $order_id = $conn->insert_id;
        $order_stmt->close();
        
        // Trừ tiền từ tài khoản
        $new_balance = $current_balance - $current_payment;
        $update_balance_sql = "UPDATE users SET balance = ? WHERE id = ?";
        $update_balance_stmt = $conn->prepare($update_balance_sql);
        if (!$update_balance_stmt) {
            throw new Exception('Lỗi chuẩn bị truy vấn cập nhật số dư: ' . $conn->error);
        }
        
        $update_balance_stmt->bind_param('di', $new_balance, $USER_ID);
        if (!$update_balance_stmt->execute()) {
            throw new Exception('Lỗi cập nhật số dư: ' . $update_balance_stmt->error);
        }
        $update_balance_stmt->close();
        
        // Ghi lịch sử giao dịch
        $transaction_note = "Thanh toán đơn thuê #$order_id - $product_name";
        $transaction_sql = "INSERT INTO account_transactions (user_id, type, amount, balance_after, note, created_at) VALUES (?, 'debit', ?, ?, ?, NOW())";
        $transaction_stmt = $conn->prepare($transaction_sql);
        if ($transaction_stmt) {
            $transaction_stmt->bind_param('idds', $USER_ID, $current_payment, $new_balance, $transaction_note);
            if (!$transaction_stmt->execute()) {
                error_log("Lỗi ghi transaction: " . $transaction_stmt->error);
            }
            $transaction_stmt->close();
        }
        
        // Ghi log hoạt động
        if (function_exists('logActivity')) {
            logActivity($conn, $USER_ID, 'create_order', "Tạo đơn thuê: $product_name", $order_id, 'order');
        }
        
        // Tạo notification cho khách hàng về biến động số dư (trừ tiền)
        try {
            $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
            $notification_stmt = $conn->prepare($notification_sql);
            if ($notification_stmt) {
                $notification_title = "Biến động số dư";
                $notification_message = "Đã trừ " . number_format($current_payment, 0, ',', '.') . "đ từ tài khoản để thanh toán đơn thuê \"$product_name\". Số dư còn lại: " . number_format($new_balance, 0, ',', '.') . "đ.";
                $notification_stmt->bind_param('issi', $USER_ID, $notification_title, $notification_message, $order_id);
                $notification_stmt->execute();
                $notification_stmt->close();
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Error creating notification: ' . $e->getMessage());
        }
        
        // Tạo notification cho tất cả nhân viên/admin về đơn hàng mới
        try {
            $staff_sql = "SELECT id FROM users WHERE role IN ('nhanvien', 'admin')";
            $staff_result = $conn->query($staff_sql);
            if ($staff_result) {
                while ($staff_row = $staff_result->fetch_assoc()) {
                    $staff_id = (int)$staff_row['id'];
                    $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                    $notification_stmt = $conn->prepare($notification_sql);
                    if ($notification_stmt) {
                        $notification_title = "Đơn hàng mới";
                        $notification_message = "Có đơn thuê mới cho sản phẩm \"$product_name\" từ khách hàng " . ($fullname ?? '') . ". Mã đơn: #$order_id";
                        $notification_stmt->bind_param('issi', $staff_id, $notification_title, $notification_message, $order_id);
                        $notification_stmt->execute();
                        $notification_stmt->close();
                    }
                }
                $staff_result->free();
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Error creating staff notifications: ' . $e->getMessage());
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Tạo đơn thuê thành công. Đã trừ ' . number_format($current_payment, 0, ',', '.') . 'đ từ tài khoản.',
            'order_id' => $order_id,
            'new_balance' => $new_balance
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        error_log('API Rental POST Exception: ' . $e->getMessage());
        error_log('API Rental POST Stack: ' . $e->getTraceAsString());
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
?>


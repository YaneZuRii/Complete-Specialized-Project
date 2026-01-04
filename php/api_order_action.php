<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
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

$input = json_decode(file_get_contents('php://input'), true);
$action = isset($input['action']) ? trim($input['action']) : ($_GET['action'] ?? '');
$order_id = isset($input['order_id']) ? (int)$input['order_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if (!$isAdmin && $action !== 'cancel') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden.']);
    exit;
}

function sendOrderConfirmationEmail($conn, $order_id, $customer_email, $customer_name, $order_data) {
    $shop_address = "337 phường 4 quận 8 Hồ Chí Minh";
    $shop_phone = "0346808138";
    $shop_email = "duowzuro@gmail.com";
    
    $order_sql = "SELECT o.*, u.fullname, u.phone, u.email, u.city, u.district, u.ward, p.name as product_name 
                  FROM orders o 
                  LEFT JOIN users u ON o.user_id = u.id 
                  LEFT JOIN products p ON o.product_id = p.id 
                  WHERE o.id = ? LIMIT 1";
    $order_stmt = $conn->prepare($order_sql);
    if (!$order_stmt) {
        error_log("Lỗi chuẩn bị query đơn hàng: " . $conn->error);
        return false;
    }
    
    $order_stmt->bind_param('i', $order_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    $order = $order_result->fetch_assoc();
    $order_stmt->close();
    
    if (!$order) {
        error_log("Không tìm thấy đơn hàng #" . $order_id);
        return false;
    }
    
    $is_ship = !empty($order['city']) || !empty($order['district']) || !empty($order['ward']);
    
    $subject = "Xác nhận đơn hàng #" . $order_id . " - ZuRii Shop";
    
    $message = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
        .info-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #667eea; border-radius: 5px; }
        .highlight { color: #667eea; font-weight: bold; }
        .footer { background: #333; color: white; padding: 15px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>Xác nhận đơn hàng #" . $order_id . "</h1>
            <p>ZuRii Shop</p>
        </div>
        <div class='content'>
            <p>Xin chào <strong>" . htmlspecialchars($customer_name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
            <p>Cảm ơn bạn đã đặt hàng tại ZuRii Shop. Đơn hàng của bạn đã được xác nhận!</p>
            
            <div class='info-box'>
                <h3>Thông tin đơn hàng:</h3>
                <p><strong>Sản phẩm:</strong> " . htmlspecialchars($order['product_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8') . "</p>
                <p><strong>Mã đơn hàng:</strong> #" . $order_id . "</p>
                <p><strong>Tổng tiền:</strong> " . number_format($order['total'], 0, ',', '.') . " đ</p>
            </div>";
    
    if ($is_ship) {
        $message .= "
            <div class='info-box'>
                <h3>📦 Thông tin giao hàng:</h3>
                <p><strong>Lịch thuê:</strong> " . date('d/m/Y', strtotime($order['created_at'])) . "</p>
                <p><strong>Lưu ý:</strong> Phí ship sẽ được tính khi giao hàng. Khách hàng sẽ thanh toán phí ship khi nhận hàng.</p>
            </div>
            
            <div class='info-box'>
                <h3>📍 Thông tin trả hàng:</h3>
                <p>Khi trả hàng, vui lòng gửi về địa chỉ:</p>
                <p><strong>Địa chỉ:</strong> " . htmlspecialchars($shop_address, ENT_QUOTES, 'UTF-8') . "</p>
                <p><strong>Số điện thoại:</strong> " . htmlspecialchars($shop_phone, ENT_QUOTES, 'UTF-8') . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($shop_email, ENT_QUOTES, 'UTF-8') . "</p>
            </div>";
    } else {
        $rent_date = date('d/m/Y', strtotime($order['created_at']));
        $pickup_date = date('d/m/Y', strtotime($order['created_at'] . ' +1 day'));
        $return_date = date('d/m/Y', strtotime($order['created_at'] . ' +3 days'));
        
        $message .= "
            <div class='info-box'>
                <h3>📅 Lịch thuê:</h3>
                <p><strong>Ngày thuê:</strong> " . $rent_date . "</p>
                <p><strong>Ngày lấy:</strong> " . $pickup_date . "</p>
                <p><strong>Ngày trả:</strong> " . $return_date . "</p>
            </div>
            
            <div class='info-box'>
                <h3>📍 Thông tin cửa hàng:</h3>
                <p><strong>Địa chỉ:</strong> " . htmlspecialchars($shop_address, ENT_QUOTES, 'UTF-8') . "</p>
                <p><strong>Số điện thoại:</strong> " . htmlspecialchars($shop_phone, ENT_QUOTES, 'UTF-8') . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($shop_email, ENT_QUOTES, 'UTF-8') . "</p>
                <p><strong style='color: #d9534f;'>⚠️ Lưu ý:</strong> Vui lòng gọi điện trước khi đến cửa hàng để đảm bảo có nhân viên hỗ trợ bạn.</p>
            </div>";
    }
    
    $message .= "
            <div class='info-box'>
                <p>Nếu có bất kỳ thắc mắc nào, vui lòng liên hệ với chúng tôi qua:</p>
                <p>📞 Hotline: " . htmlspecialchars($shop_phone, ENT_QUOTES, 'UTF-8') . "</p>
                <p>📧 Email: " . htmlspecialchars($shop_email, ENT_QUOTES, 'UTF-8') . "</p>
            </div>
            
            <p>Trân trọng,<br><strong>ZuRii Shop</strong></p>
        </div>
        <div class='footer'>
            <p>&copy; " . date('Y') . " ZuRii Shop. All rights reserved.</p>
        </div>
    </div>
</body>
</html>";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: ZuRii Shop <" . $shop_email . ">" . "\r\n";
    $headers .= "Reply-To: " . $shop_email . "\r\n";
    
    $mail_sent = @mail($customer_email, $subject, $message, $headers);
    
    if (!$mail_sent) {
        error_log("Không thể gửi email đến " . $customer_email);
    }
    
    return $mail_sent;
}

if (empty($action) || $order_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action or order ID.']);
    exit;
}

if ($action === 'confirm') {
    $get_order_sql = "SELECT o.*, u.fullname, u.email, u.phone, u.city, u.district, u.ward, p.name as product_name 
                      FROM orders o 
                      LEFT JOIN users u ON o.user_id = u.id 
                      LEFT JOIN products p ON o.product_id = p.id 
                      WHERE o.id = ? LIMIT 1";
    $get_order_stmt = $conn->prepare($get_order_sql);
    $order_name = '';
    $customer_email = '';
    $customer_name = '';
    $order_data = null;
    if ($get_order_stmt) {
        $get_order_stmt->bind_param('i', $order_id);
        $get_order_stmt->execute();
        $order_result = $get_order_stmt->get_result();
        if ($order_row = $order_result->fetch_assoc()) {
            $order_name = $order_row['product_name'] ?? 'Đơn hàng #' . $order_id;
            $customer_email = $order_row['email'] ?? '';
            $customer_name = $order_row['fullname'] ?? '';
            $order_data = $order_row;
        }
        $get_order_stmt->close();
    }
    
    $update_sql = "UPDATE orders SET status = 'confirmed', confirmed_by = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if ($update_stmt) {
        $update_stmt->bind_param('ii', $USER_ID, $order_id);
        if ($update_stmt->execute()) {
            $message = 'Đơn hàng đã được xác nhận.';
            if (function_exists('logActivity')) {
                logActivity($conn, $USER_ID, 'confirm_order', "Xác nhận đơn hàng: " . $order_name, $order_id, 'order');
            }
            
            $order_user_id = $order_data['user_id'] ?? 0;
            if ($order_user_id > 0) {
                try {
                    $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                    $notification_stmt = $conn->prepare($notification_sql);
                    if ($notification_stmt) {
                        $notification_title = "Đơn hàng đã được xác nhận";
                        $notification_message = "Đơn hàng \"" . $order_name . "\" của bạn đã được xác nhận. Vui lòng kiểm tra trong phần đơn thuê của tôi.";
                        $notification_stmt->bind_param('issi', $order_user_id, $notification_title, $notification_message, $order_id);
                        $notification_stmt->execute();
                        $notification_stmt->close();
                    }
                } catch (mysqli_sql_exception $e) {
                    error_log('Error creating notification: ' . $e->getMessage());
                }
            }
            
            if (!empty($customer_email) && $order_data) {
                $email_sent = sendOrderConfirmationEmail($conn, $order_id, $customer_email, $customer_name, $order_data);
                if ($email_sent) {
                    $message .= ' Email thông báo đã được gửi đến khách hàng.';
                } else {
                    $message .= ' (Không thể gửi email thông báo)';
                }
            } else {
                $message .= ' (Không tìm thấy email khách hàng để gửi thông báo)';
            }
            
            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi xác nhận đơn hàng: ' . $update_stmt->error]);
        }
        $update_stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
    }
} elseif ($action === 'cancel') {
    // Kiểm tra role của người thực hiện hành động (đã có $isAdmin từ đầu file)
    $isStaff = $isAdmin;
    
    // Nếu là khách hàng, kiểm tra xem có phải đơn hàng của họ không
    if (!$isStaff) {
        $check_order_sql = "SELECT user_id FROM orders WHERE id = ? LIMIT 1";
        $check_order_stmt = $conn->prepare($check_order_sql);
        if ($check_order_stmt) {
            $check_order_stmt->bind_param('i', $order_id);
            $check_order_stmt->execute();
            $check_order_result = $check_order_stmt->get_result();
            if ($check_order_row = $check_order_result->fetch_assoc()) {
                $order_owner_id = (int)$check_order_row['user_id'];
                if ($order_owner_id !== $USER_ID) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Bạn không có quyền hủy đơn hàng này.']);
                    exit;
                }
            }
            $check_order_stmt->close();
        }
    }
    
    // Lấy toàn bộ thông tin đơn hàng để tính toán hoàn tiền
    $get_order_sql = "SELECT user_id, total, total_amount, deposit, rental_fee, gtd, product_name FROM orders WHERE id = ? LIMIT 1";
    $get_order_stmt = $conn->prepare($get_order_sql);
    $order_name = '';
    $order_user_id = 0;
    $order_total = 0;
    $deposit = 0;
    $rental_fee = 0;
    $gtd = 0;
    if ($get_order_stmt) {
        $get_order_stmt->bind_param('i', $order_id);
        $get_order_stmt->execute();
        $order_result = $get_order_stmt->get_result();
        if ($order_row = $order_result->fetch_assoc()) {
            $order_name = $order_row['product_name'] ?? 'Đơn hàng #' . $order_id;
            $order_user_id = (int)$order_row['user_id'];
            $order_total = floatval($order_row['total'] ?? $order_row['total_amount'] ?? 0);
            $deposit = floatval($order_row['deposit'] ?? 100000);
            $rental_fee = floatval($order_row['rental_fee'] ?? 0);
            $gtd = floatval($order_row['gtd'] ?? 0);
        }
        $get_order_stmt->close();
    }
    
    // Tính số tiền hoàn lại:
    // - Nếu nhân viên hủy: hoàn lại toàn bộ (cọc + tiền thuê + GTD)
    // - Nếu khách hàng hủy: chỉ hoàn lại GTD + tiền thuê (trừ cọc)
    if ($isStaff) {
        $refund_amount = $deposit + $rental_fee + $gtd;
    } else {
        $refund_amount = $gtd + $rental_fee;
    }
    
    $conn->begin_transaction();
    
    try {
        $update_sql = "UPDATE orders SET status = 'cancelled' WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        if (!$update_stmt) {
            throw new Exception('Lỗi chuẩn bị cập nhật đơn hàng: ' . $conn->error);
        }
        $update_stmt->bind_param('i', $order_id);
        if (!$update_stmt->execute()) {
            throw new Exception('Lỗi hủy đơn hàng: ' . $update_stmt->error);
        }
        $update_stmt->close();
        
        // Cập nhật refund_amount vào đơn hàng
        $update_refund_sql = "UPDATE orders SET refund_amount = ? WHERE id = ?";
        $update_refund_stmt = $conn->prepare($update_refund_sql);
        if ($update_refund_stmt) {
            $update_refund_stmt->bind_param('di', $refund_amount, $order_id);
            $update_refund_stmt->execute();
            $update_refund_stmt->close();
        }
        
        // Hoàn tiền cho khách hàng: GTD + tiền thuê (không bao gồm cọc)
        if ($order_user_id > 0 && $refund_amount > 0) {
            $balance_sql = "SELECT COALESCE(balance, 0) as balance FROM users WHERE id = ?";
            $balance_stmt = $conn->prepare($balance_sql);
            if ($balance_stmt) {
                $balance_stmt->bind_param('i', $order_user_id);
                $balance_stmt->execute();
                $balance_result = $balance_stmt->get_result();
                $balance_row = $balance_result->fetch_assoc();
                $current_balance = floatval($balance_row['balance'] ?? 0);
                $balance_stmt->close();
                
                $new_balance = $current_balance + $refund_amount;
                $update_balance_sql = "UPDATE users SET balance = ? WHERE id = ?";
                $update_balance_stmt = $conn->prepare($update_balance_sql);
                if ($update_balance_stmt) {
                    $update_balance_stmt->bind_param('di', $new_balance, $order_user_id);
                    if (!$update_balance_stmt->execute()) {
                        throw new Exception('Lỗi cập nhật số dư: ' . $update_balance_stmt->error);
                    }
                    $update_balance_stmt->close();
                    
                    $transaction_sql = "INSERT INTO account_transactions (user_id, type, amount, balance_after, note, created_at) VALUES (?, 'credit', ?, ?, ?, NOW())";
                    $transaction_stmt = $conn->prepare($transaction_sql);
                    if ($transaction_stmt) {
                        if ($isStaff) {
                            $note = "Hoàn tiền đơn hàng #" . $order_id . " (Nhân viên hủy: hoàn lại toàn bộ cọc + tiền thuê + GTD)";
                        } else {
                            $note = "Hoàn tiền đơn hàng #" . $order_id . " (Hủy đơn: GTD + tiền thuê, trừ cọc " . number_format($deposit, 0, ',', '.') . "đ)";
                        }
                        $transaction_stmt->bind_param('idds', $order_user_id, $refund_amount, $new_balance, $note);
                        if (!$transaction_stmt->execute()) {
                            error_log("Lỗi ghi transaction hoàn tiền: " . $transaction_stmt->error);
                        }
                        $transaction_stmt->close();
                    } else {
                        error_log("Lỗi chuẩn bị transaction query: " . $conn->error);
                    }
                    
                    // Tạo notification cho khách hàng về biến động số dư (hoàn tiền)
                    if ($order_user_id > 0 && $refund_amount > 0) {
                        try {
                            $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                            $notification_stmt = $conn->prepare($notification_sql);
                            if ($notification_stmt) {
                                $notification_title = "Biến động số dư";
                                if ($isStaff) {
                                    $notification_message = "Đơn hàng \"$order_name\" đã được nhân viên hủy. Đã hoàn lại toàn bộ " . number_format($refund_amount, 0, ',', '.') . "đ (cọc + tiền thuê + GTD) vào tài khoản. Số dư hiện tại: " . number_format($new_balance, 0, ',', '.') . "đ.";
                                } else {
                                    $notification_message = "Đã hủy đơn hàng \"$order_name\". Đã hoàn lại " . number_format($refund_amount, 0, ',', '.') . "đ (GTD + tiền thuê). Trừ cọc " . number_format($deposit, 0, ',', '.') . "đ. Số dư hiện tại: " . number_format($new_balance, 0, ',', '.') . "đ.";
                                }
                                $notification_stmt->bind_param('issi', $order_user_id, $notification_title, $notification_message, $order_id);
                                $notification_stmt->execute();
                                $notification_stmt->close();
                            }
                        } catch (mysqli_sql_exception $e) {
                            error_log('Error creating notification: ' . $e->getMessage());
                        }
                    }
                }
            }
        }
        
        $conn->commit();
        if ($isStaff) {
            $message = 'Đơn hàng đã được hủy. ' . ($refund_amount > 0 ? 'Đã hoàn lại toàn bộ ' . number_format($refund_amount, 0, ',', '.') . 'đ (cọc + tiền thuê + GTD) vào tài khoản khách hàng.' : '');
        } else {
            $message = 'Đơn hàng đã được hủy. ' . ($refund_amount > 0 ? 'Đã hoàn lại ' . number_format($refund_amount, 0, ',', '.') . 'đ (GTD + tiền thuê) vào tài khoản. Trừ cọc ' . number_format($deposit, 0, ',', '.') . 'đ.' : '');
        }
        
        if (function_exists('logActivity')) {
            logActivity($conn, $USER_ID, 'cancel_order', "Hủy đơn hàng: " . $order_name . ($order_total > 0 ? " (Hoàn " . number_format($order_total, 0, ',', '.') . "đ)" : ""), $order_id, 'order');
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Lỗi hủy đơn hàng: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Lỗi hủy đơn hàng: ' . $e->getMessage()]);
    }
} elseif ($action === 'shipped') {
    $get_order_sql = "SELECT id, product_name FROM orders WHERE id = ? LIMIT 1";
    $get_order_stmt = $conn->prepare($get_order_sql);
    $order_name = '';
    if ($get_order_stmt) {
        $get_order_stmt->bind_param('i', $order_id);
        $get_order_stmt->execute();
        $order_result = $get_order_stmt->get_result();
        if ($order_row = $order_result->fetch_assoc()) {
            $order_name = $order_row['product_name'] ?? 'Đơn hàng #' . $order_id;
        }
        $get_order_stmt->close();
    }
    
    $get_user_sql = "SELECT user_id, product_name FROM orders WHERE id = ? LIMIT 1";
    $get_user_stmt = $conn->prepare($get_user_sql);
    $order_user_id = 0;
    if ($get_user_stmt) {
        $get_user_stmt->bind_param('i', $order_id);
        $get_user_stmt->execute();
        $user_result = $get_user_stmt->get_result();
        if ($user_row = $user_result->fetch_assoc()) {
            $order_user_id = (int)$user_row['user_id'];
            $order_name = $user_row['product_name'] ?? 'Đơn hàng #' . $order_id;
        }
        $get_user_stmt->close();
    }
    
    $update_sql = "UPDATE orders SET status = 'shipped' WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if ($update_stmt) {
        $update_stmt->bind_param('i', $order_id);
        if ($update_stmt->execute()) {
            if ($order_user_id > 0) {
                try {
                    $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                    $notification_stmt = $conn->prepare($notification_sql);
                    if ($notification_stmt) {
                        $notification_title = "Tiến trình đơn hàng";
                        $notification_message = "Đơn hàng \"$order_name\" của bạn đã được đánh dấu là đã giao hàng.";
                        $notification_stmt->bind_param('issi', $order_user_id, $notification_title, $notification_message, $order_id);
                        $notification_stmt->execute();
                        $notification_stmt->close();
                    }
                } catch (mysqli_sql_exception $e) {
                    error_log('Error creating notification: ' . $e->getMessage());
                }
            }
            
            if (function_exists('logActivity')) {
                logActivity($conn, $USER_ID, 'shipped_order', "Đánh dấu đã giao hàng: " . $order_name, $order_id, 'order');
            }
            echo json_encode(['success' => true, 'message' => 'Đơn hàng đã được đánh dấu là đã giao hàng.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật trạng thái: ' . $update_stmt->error]);
        }
        $update_stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
    }
} elseif ($action === 'completed') {
    $get_order_sql = "SELECT * FROM orders WHERE id = ? LIMIT 1";
    $get_order_stmt = $conn->prepare($get_order_sql);
    if ($get_order_stmt) {
        $get_order_stmt->bind_param('i', $order_id);
        $get_order_stmt->execute();
        $order_info = $get_order_stmt->get_result()->fetch_assoc();
        $get_order_stmt->close();
        
        if ($order_info) {
            $order_user_id = (int)$order_info['user_id'];
            $gtd = floatval($order_info['gtd'] ?? 0);
            $deposit = floatval($order_info['deposit'] ?? 100000);
            $refunded = (int)($order_info['refunded'] ?? 0);
            
            $refund_amount = $gtd + $deposit;
            
            $conn->begin_transaction();
            
            try {
                $update_sql = "UPDATE orders SET status = 'completed' WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                if (!$update_stmt) {
                    throw new Exception('Lỗi chuẩn bị cập nhật đơn hàng: ' . $conn->error);
                }
                $update_stmt->bind_param('i', $order_id);
                if (!$update_stmt->execute()) {
                    throw new Exception('Lỗi cập nhật đơn hàng: ' . $update_stmt->error);
                }
                $update_stmt->close();
                
                if ($refund_amount > 0 && $refunded == 0) {
                    $balance_sql = "SELECT COALESCE(balance, 0) as balance FROM users WHERE id = ?";
                    $balance_stmt = $conn->prepare($balance_sql);
                    if (!$balance_stmt) {
                        throw new Exception('Lỗi chuẩn bị lấy số dư: ' . $conn->error);
                    }
                    $balance_stmt->bind_param('i', $order_user_id);
                    $balance_stmt->execute();
                    $balance_result = $balance_stmt->get_result();
                    $balance_row = $balance_result->fetch_assoc();
                    $current_balance = floatval($balance_row['balance'] ?? 0);
                    $balance_stmt->close();
                    
                    $new_balance = $current_balance + $refund_amount;
                    $update_balance_sql = "UPDATE users SET balance = ? WHERE id = ?";
                    $update_balance_stmt = $conn->prepare($update_balance_sql);
                    if (!$update_balance_stmt) {
                        throw new Exception('Lỗi chuẩn bị cập nhật số dư: ' . $conn->error);
                    }
                    $update_balance_stmt->bind_param('di', $new_balance, $order_user_id);
                    if (!$update_balance_stmt->execute()) {
                        throw new Exception('Lỗi cập nhật số dư: ' . $update_balance_stmt->error);
                    }
                    $update_balance_stmt->close();
                    
                    $refund_sql = "UPDATE orders SET refunded = 1 WHERE id = ?";
                    $refund_stmt = $conn->prepare($refund_sql);
                    if ($refund_stmt) {
                        $refund_stmt->bind_param('i', $order_id);
                        $refund_stmt->execute();
                        $refund_stmt->close();
                    }
                    
                    $transaction_sql = "INSERT INTO account_transactions (user_id, type, amount, balance_after, note, created_at) VALUES (?, 'credit', ?, ?, ?, NOW())";
                    $transaction_stmt = $conn->prepare($transaction_sql);
                    if ($transaction_stmt) {
                        $note = "Hoàn tiền đơn hàng #" . $order_id . " (GTD + cọc slot)";
                        $transaction_stmt->bind_param('idds', $order_user_id, $refund_amount, $new_balance, $note);
                        if (!$transaction_stmt->execute()) {
                            error_log("Lỗi ghi transaction hoàn tiền: " . $transaction_stmt->error);
                        }
                        $transaction_stmt->close();
                    } else {
                        error_log("Lỗi chuẩn bị transaction query: " . $conn->error);
                        try {
                            $create_table = "CREATE TABLE IF NOT EXISTS `account_transactions` (
                                `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
                                `user_id` int UNSIGNED NOT NULL,
                                `type` enum('credit','debit') NOT NULL,
                                `amount` decimal(12,2) NOT NULL,
                                `balance_after` decimal(12,2) NOT NULL,
                                `note` varchar(255) DEFAULT NULL,
                                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                                PRIMARY KEY (`id`),
                                KEY `user_id` (`user_id`)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
                            $conn->query($create_table);
                            $transaction_stmt = $conn->prepare($transaction_sql);
                            if ($transaction_stmt) {
                                $transaction_stmt->bind_param('idds', $order_user_id, $refund_amount, $new_balance, $note);
                                $transaction_stmt->execute();
                                $transaction_stmt->close();
                            }
                        } catch (Exception $e) {
                            error_log("Lỗi tạo bảng account_transactions: " . $e->getMessage());
                        }
                    }
                    
                    $conn->commit();
                    
                    $get_order_name_sql = "SELECT product_name FROM orders WHERE id = ? LIMIT 1";
                    $get_order_name_stmt = $conn->prepare($get_order_name_sql);
                    $order_name = '';
                    if ($get_order_name_stmt) {
                        $get_order_name_stmt->bind_param('i', $order_id);
                        $get_order_name_stmt->execute();
                        $order_name_result = $get_order_name_stmt->get_result();
                        if ($order_name_row = $order_name_result->fetch_assoc()) {
                            $order_name = $order_name_row['product_name'] ?? 'Đơn hàng #' . $order_id;
                        }
                        $get_order_name_stmt->close();
                    }
                    
                    // Tạo notification cho khách hàng về tiến trình đơn hàng
                    if ($order_user_id > 0) {
                        try {
                            $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                            $notification_stmt = $conn->prepare($notification_sql);
                            if ($notification_stmt) {
                                $notification_title = "Tiến trình đơn hàng";
                                $notification_message = "Đơn hàng \"$order_name\" của bạn đã được hoàn thành.";
                                $notification_stmt->bind_param('issi', $order_user_id, $notification_title, $notification_message, $order_id);
                                $notification_stmt->execute();
                                $notification_stmt->close();
                            }
                        } catch (mysqli_sql_exception $e) {
                            error_log('Error creating notification: ' . $e->getMessage());
                        }
                    }
                    
                    // Tạo notification về biến động số dư (hoàn tiền) nếu có hoàn tiền
                    if ($order_user_id > 0 && $refund_amount > 0) {
                        try {
                            $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                            $notification_stmt = $conn->prepare($notification_sql);
                            if ($notification_stmt) {
                                $notification_title = "Biến động số dư";
                                $notification_message = "Đã hoàn lại " . number_format($refund_amount, 0, ',', '.') . "đ vào tài khoản do hoàn thành đơn hàng \"$order_name\" (GTD + cọc slot). Số dư hiện tại: " . number_format($new_balance, 0, ',', '.') . "đ.";
                                $notification_stmt->bind_param('issi', $order_user_id, $notification_title, $notification_message, $order_id);
                                $notification_stmt->execute();
                                $notification_stmt->close();
                            }
                        } catch (mysqli_sql_exception $e) {
                            error_log('Error creating notification: ' . $e->getMessage());
                        }
                    }
                    
                    // Tạo đơn thuê mới dựa trên đơn cũ
                    if ($order_info && isset($order_info['product_id']) && $order_info['product_id'] > 0) {
                        try {
                            // Tính toán ngày thuê mới (ngày trả của đơn cũ + 1 ngày)
                            $old_return_date = $order_info['return_date'] ?? null;
                            $new_pickup_date = null;
                            $new_return_date = null;
                            
                            if ($old_return_date) {
                                $return_date_obj = new DateTime($old_return_date);
                                $new_pickup_date_obj = clone $return_date_obj;
                                $new_pickup_date_obj->modify('+1 day');
                                $new_pickup_date = $new_pickup_date_obj->format('Y-m-d');
                                
                                $new_return_date_obj = clone $new_pickup_date_obj;
                                $new_return_date_obj->modify('+1 day');
                                $new_return_date = $new_return_date_obj->format('Y-m-d');
                            } else {
                                // Nếu không có ngày trả, dùng ngày hiện tại + 1 ngày
                                $new_pickup_date_obj = new DateTime();
                                $new_pickup_date_obj->modify('+1 day');
                                $new_pickup_date = $new_pickup_date_obj->format('Y-m-d');
                                
                                $new_return_date_obj = clone $new_pickup_date_obj;
                                $new_return_date_obj->modify('+1 day');
                                $new_return_date = $new_return_date_obj->format('Y-m-d');
                            }
                            
                            // Lấy thông tin sản phẩm để tính giá
                            $product_sql = "SELECT name, price FROM products WHERE id = ? LIMIT 1";
                            $product_stmt = $conn->prepare($product_sql);
                            $product_name = $order_info['product_name'] ?? '';
                            $product_price = 0;
                            if ($product_stmt) {
                                $product_stmt->bind_param('i', $order_info['product_id']);
                                $product_stmt->execute();
                                $product_result = $product_stmt->get_result();
                                if ($product_row = $product_result->fetch_assoc()) {
                                    $product_name = $product_row['name'] ?? $product_name;
                                    $product_price = floatval($product_row['price'] ?? 0);
                                }
                                $product_stmt->close();
                            }
                            
                            // Tính toán các khoản phí cho đơn mới
                            $new_deposit = floatval($order_info['deposit'] ?? 100000);
                            $new_rental_fee = $product_price; // Giá thuê 1 ngày
                            $new_gtd = 0;
                            $new_total_amount = $new_rental_fee;
                            $new_current_payment = $new_total_amount;
                            
                            // Kiểm tra số dư khách hàng
                            $balance_check_sql = "SELECT COALESCE(balance, 0) as balance FROM users WHERE id = ? LIMIT 1";
                            $balance_check_stmt = $conn->prepare($balance_check_sql);
                            $user_balance = 0;
                            if ($balance_check_stmt) {
                                $balance_check_stmt->bind_param('i', $order_user_id);
                                $balance_check_stmt->execute();
                                $balance_check_result = $balance_check_stmt->get_result();
                                if ($balance_check_row = $balance_check_result->fetch_assoc()) {
                                    $user_balance = floatval($balance_check_row['balance'] ?? 0);
                                }
                                $balance_check_stmt->close();
                            }
                            
                            // Nếu số dư đủ, trừ tiền; nếu không đủ, chỉ tạo đơn chờ thanh toán
                            $new_status = 'pending';
                            $new_user_balance = $user_balance;
                            
                            if ($user_balance >= $new_current_payment) {
                                $new_user_balance = $user_balance - $new_current_payment;
                                $new_status = 'confirmed';
                                
                                // Cập nhật số dư
                                $update_balance_sql = "UPDATE users SET balance = ? WHERE id = ?";
                                $update_balance_stmt = $conn->prepare($update_balance_sql);
                                if ($update_balance_stmt) {
                                    $update_balance_stmt->bind_param('di', $new_user_balance, $order_user_id);
                                    $update_balance_stmt->execute();
                                    $update_balance_stmt->close();
                                }
                                
                                $transaction_sql = "INSERT INTO account_transactions (user_id, type, amount, balance_after, note, created_at) VALUES (?, 'debit', ?, ?, ?, NOW())";
                                $transaction_stmt = $conn->prepare($transaction_sql);
                                if ($transaction_stmt) {
                                    $transaction_note = "Thanh toán đơn thuê mới #" . ($order_id + 1) . " - $product_name";
                                    $transaction_stmt->bind_param('idds', $order_user_id, $new_current_payment, $new_user_balance, $transaction_note);
                                    $transaction_stmt->execute();
                                    $transaction_stmt->close();
                                }
                            }
                            
                            // Tạo đơn thuê mới
                            $new_order_sql = "INSERT INTO orders (
                                user_id, product_id, product_name, fullname, phone, email, address,
                                pickup_date, return_date, pickup_time, pickup_method, rental_type, payment_method,
                                deposit, rental_fee, gtd, total_amount, refund_amount, current_payment, status, created_at
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                            
                            $new_order_stmt = $conn->prepare($new_order_sql);
                            if ($new_order_stmt) {
                                $new_order_stmt->bind_param('iissssssssssssddddds',
                                    $order_user_id,
                                    $order_info['product_id'],
                                    $product_name,
                                    $order_info['fullname'] ?? '',
                                    $order_info['phone'] ?? '',
                                    $order_info['email'] ?? '',
                                    $order_info['address'] ?? '',
                                    $new_pickup_date,
                                    $new_return_date,
                                    $order_info['pickup_time'] ?? '',
                                    $order_info['pickup_method'] ?? '',
                                    $order_info['rental_type'] ?? '',
                                    $order_info['payment_method'] ?? '',
                                    $new_deposit,
                                    $new_rental_fee,
                                    $new_gtd,
                                    $new_total_amount,
                                    0,
                                    $new_current_payment,
                                    $new_status
                                );
                                
                                if ($new_order_stmt->execute()) {
                                    $new_order_id = $conn->insert_id;
                                    $new_order_stmt->close();
                                    
                                    // Tạo notification cho khách hàng về đơn thuê mới
                                    if ($order_user_id > 0) {
                                        try {
                                            $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at) VALUES (?, 'order', ?, ?, ?, 0, NOW())";
                                            $notification_stmt = $conn->prepare($notification_sql);
                                            if ($notification_stmt) {
                                                $notification_title = "Đơn thuê mới đã được tạo";
                                                $notification_message = "Đơn thuê mới cho sản phẩm \"$product_name\" đã được tạo tự động từ đơn hàng #$order_id. Ngày thuê: " . date('d/m/Y', strtotime($new_pickup_date)) . ".";
                                                $notification_stmt->bind_param('issi', $order_user_id, $notification_title, $notification_message, $new_order_id);
                                                $notification_stmt->execute();
                                                $notification_stmt->close();
                                            }
                                        } catch (mysqli_sql_exception $e) {
                                            error_log('Error creating notification for new order: ' . $e->getMessage());
                                        }
                                    }
                                    
                                    // Ghi log hoạt động
                                    if (function_exists('logActivity')) {
                                        logActivity($conn, $USER_ID, 'create_order', "Tạo đơn thuê mới tự động từ đơn #$order_id: $product_name", $new_order_id, 'order');
                                    }
                                } else {
                                    error_log("Lỗi tạo đơn thuê mới: " . $new_order_stmt->error);
                                    $new_order_stmt->close();
                                }
                            } else {
                                error_log("Lỗi chuẩn bị query tạo đơn thuê mới: " . $conn->error);
                            }
                        } catch (Exception $e) {
                            error_log("Lỗi tạo đơn thuê mới: " . $e->getMessage());
                        }
                    }
                    
                    if (function_exists('logActivity')) {
                        logActivity($conn, $USER_ID, 'complete_order', "Hoàn thành đơn hàng: " . $order_name . " và hoàn lại " . number_format($refund_amount, 0, ',', '.') . "đ", $order_id, 'order');
                    }
                    
                    echo json_encode(['success' => true, 'message' => 'Đơn hàng đã được hoàn thành và đã hoàn lại ' . number_format($refund_amount, 0, ',', '.') . 'đ (GTD + cọc slot) vào tài khoản khách hàng.']);
                } else {
                    $conn->commit();
                    
                    $get_order_name_sql = "SELECT product_name FROM orders WHERE id = ? LIMIT 1";
                    $get_order_name_stmt = $conn->prepare($get_order_name_sql);
                    $order_name = '';
                    if ($get_order_name_stmt) {
                        $get_order_name_stmt->bind_param('i', $order_id);
                        $get_order_name_stmt->execute();
                        $order_name_result = $get_order_name_stmt->get_result();
                        if ($order_name_row = $order_name_result->fetch_assoc()) {
                            $order_name = $order_name_row['product_name'] ?? 'Đơn hàng #' . $order_id;
                        }
                        $get_order_name_stmt->close();
                    }
                    
                    if (function_exists('logActivity')) {
                        if ($refunded == 1) {
                            logActivity($conn, $USER_ID, 'complete_order', "Hoàn thành đơn hàng: " . $order_name . " (Đã hoàn tiền trước đó)", $order_id, 'order');
                        } else {
                            logActivity($conn, $USER_ID, 'complete_order', "Hoàn thành đơn hàng: " . $order_name, $order_id, 'order');
                        }
                    }
                    
                    if ($refunded == 1) {
                        echo json_encode(['success' => true, 'message' => 'Đơn hàng đã được hoàn thành. (Đã hoàn tiền trước đó)']);
                    } else {
                        echo json_encode(['success' => true, 'message' => 'Đơn hàng đã được hoàn thành.']);
                    }
                }
            } catch (Exception $e) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy đơn hàng.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị truy vấn: ' . $conn->error]);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>


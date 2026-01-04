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

$user_id = (int)$_SESSION['user_id'];

$transactions = [];
try {
    $trans_sql = "SELECT * FROM account_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 100";
    $trans_stmt = $conn->prepare($trans_sql);
    if ($trans_stmt) {
        $trans_stmt->bind_param('i', $user_id);
        $trans_stmt->execute();
        $trans_result = $trans_stmt->get_result();
        while ($row = $trans_result->fetch_assoc()) {
            $note = $row['note'] ?? '';
            if (preg_match('/#(\d+)/i', $note, $matches)) {
                $order_id = (int)$matches[1];
                $product_sql = "SELECT product_name FROM orders WHERE id = ? LIMIT 1";
                $product_stmt = $conn->prepare($product_sql);
                if ($product_stmt) {
                    $product_stmt->bind_param('i', $order_id);
                    $product_stmt->execute();
                    $product_result = $product_stmt->get_result();
                    if ($product_row = $product_result->fetch_assoc()) {
                        $product_name = $product_row['product_name'] ?? null;
                        if ($product_name) {
                            $row['note'] = preg_replace('/đơn hàng #' . $order_id . '/i', $product_name, $note);
                            if (strpos($row['note'], '#' . $order_id) !== false) {
                                $row['note'] = preg_replace('/#' . $order_id . '/i', $product_name, $row['note']);
                            }
                        }
                    }
                    $product_stmt->close();
                }
            }
            $transactions[] = $row;
        }
        $trans_stmt->close();
    }
} catch (mysqli_sql_exception $e) {
}

echo json_encode([
    'success' => true,
    'transactions' => $transactions
]);
?>


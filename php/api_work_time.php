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

$date = isset($_GET['date']) ? $_GET['date'] : '';

if (empty($date)) {
    echo json_encode(['success' => true, 'total_time' => '00 : 00 : 00']);
    exit;
}

// Tính tổng thời gian làm trong ngày
$total_time = '00 : 00 : 00';
$stmt_work = $conn->prepare("SELECT SUM(duration_seconds) as total_seconds FROM work_sessions WHERE user_id = ? AND end_time IS NOT NULL AND (date = ? OR DATE(start_time) = ?)");
if ($stmt_work) {
    $stmt_work->bind_param('iss', $USER_ID, $date, $date);
    $stmt_work->execute();
    $res_work = $stmt_work->get_result();
    if ($res_work && $res_work->num_rows > 0) {
        $row_work = $res_work->fetch_assoc();
        $totalSeconds = (int)($row_work['total_seconds'] ?? 0);
        $totalHours = floor($totalSeconds / 3600);
        $totalMinutes = floor(($totalSeconds % 3600) / 60);
        $totalSecondsRemain = $totalSeconds % 60;
        $total_time = sprintf('%02d : %02d : %02d', $totalHours, $totalMinutes, $totalSecondsRemain);
    }
    $stmt_work->close();
}

echo json_encode([
    'success' => true,
    'total_time' => $total_time
]);
?>


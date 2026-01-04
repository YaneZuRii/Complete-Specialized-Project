<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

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

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'active') {
        $stmt = $conn->prepare("SELECT id, start_time, end_time, date FROM work_sessions WHERE user_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $USER_ID);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {

                if ($row['start_time']) {
                    $dt = new DateTime($row['start_time']);
                    $dt->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
                    $row['start_time'] = $dt->format('Y-m-d H:i:s');
                }
                echo json_encode([
                    'success' => true,
                    'session' => $row
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'session' => null
                ]);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn.']);
        }
    } elseif ($action === 'history') {
        $stmt = $conn->prepare("SELECT id, start_time, end_time, duration_seconds, date FROM work_sessions WHERE user_id = ? ORDER BY start_time DESC LIMIT 20");
        if ($stmt) {
            $stmt->bind_param('i', $USER_ID);
            $stmt->execute();
            $result = $stmt->get_result();
            $sessions = [];
            while ($row = $result->fetch_assoc()) {
                $duration = $row['duration_seconds'] ?? 0;
                $hours = floor($duration / 3600);
                $minutes = floor(($duration % 3600) / 60);
                $seconds = $duration % 60;
                $row['duration'] = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
                
                if ($row['start_time']) {
                    $dt = new DateTime($row['start_time']);
                    $dt->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
                    $row['start_time'] = $dt->format('Y-m-d H:i:s');
                }
                if ($row['end_time']) {
                    $dt = new DateTime($row['end_time']);
                    $dt->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
                    $row['end_time'] = $dt->format('Y-m-d H:i:s');
                }
                
                $sessions[] = $row;
            }
            echo json_encode([
                'success' => true,
                'sessions' => $sessions
            ]);
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Action không hợp lệ.']);
    }
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    if ($action === 'start') {
        $check_stmt = $conn->prepare("SELECT id FROM work_sessions WHERE user_id = ? AND end_time IS NULL LIMIT 1");
        if ($check_stmt) {
            $check_stmt->bind_param('i', $USER_ID);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Bạn đang có ca làm việc chưa kết thúc.']);
                $check_stmt->close();
                exit;
            }
            $check_stmt->close();
        }
        
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO work_sessions (user_id, start_time, date) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('iss', $USER_ID, $now, $today);
            if ($stmt->execute()) {
                $session_id = $conn->insert_id;
                echo json_encode([
                    'success' => true,
                    'message' => 'Bắt đầu làm việc thành công.',
                    'session_id' => $session_id
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi bắt đầu làm việc.']);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn.']);
        }
    } elseif ($action === 'end') {
        $session_id = isset($input['session_id']) ? (int)$input['session_id'] : 0;
        
        if ($session_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Session ID không hợp lệ.']);
            exit;
        }
        
        $get_stmt = $conn->prepare("SELECT start_time FROM work_sessions WHERE id = ? AND user_id = ? AND end_time IS NULL LIMIT 1");
        if ($get_stmt) {
            $get_stmt->bind_param('ii', $session_id, $USER_ID);
            $get_stmt->execute();
            $get_result = $get_stmt->get_result();
            if ($get_row = $get_result->fetch_assoc()) {
                $start_time = strtotime($get_row['start_time']);
                $end_time = time();
                $duration_seconds = $end_time - $start_time;
                $end_datetime = date('Y-m-d H:i:s', $end_time);
                
                $update_stmt = $conn->prepare("UPDATE work_sessions SET end_time = ?, duration_seconds = ? WHERE id = ?");
                if ($update_stmt) {
                    $update_stmt->bind_param('sii', $end_datetime, $duration_seconds, $session_id);
                    if ($update_stmt->execute()) {
                        echo json_encode([
                            'success' => true,
                            'message' => 'Kết thúc làm việc thành công.',
                            'duration_seconds' => $duration_seconds
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Lỗi kết thúc làm việc.']);
                    }
                    $update_stmt->close();
                } else {
                    echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy session hoặc đã kết thúc.']);
            }
            $get_stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Action không hợp lệ.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
?>


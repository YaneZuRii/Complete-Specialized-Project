<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
    $activities = [];
    try {
        $activities_sql = "SELECT al.*, u.fullname as user_name, u.avatar as user_avatar
                          FROM activity_log al
                          LEFT JOIN users u ON al.user_id = u.id
                          WHERE al.user_id = ? 
                          ORDER BY al.created_at DESC
                          LIMIT 500";
        $activities_stmt = $conn->prepare($activities_sql);
        if ($activities_stmt) {
            $activities_stmt->bind_param('i', $USER_ID);
            $activities_stmt->execute();
            $activities_result = $activities_stmt->get_result();
            if ($activities_result) {
                while ($row = $activities_result->fetch_assoc()) {
                    $activities[] = $row;
                }
            }
            $activities_stmt->close();
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi truy vấn: ' . $e->getMessage()
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'activities' => $activities
    ]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }

    $action_type = trim($input['action_type'] ?? '');
    $action_description = trim($input['action_description'] ?? '');
    $related_id = isset($input['related_id']) ? (int)$input['related_id'] : null;
    $related_type = isset($input['related_type']) ? trim($input['related_type']) : null;

    if (empty($action_type) || empty($action_description)) {
        echo json_encode(['success' => false, 'message' => 'Loại hoạt động và mô tả là bắt buộc.']);
        exit;
    }

    try {
        $sql = "INSERT INTO activity_log (user_id, action_type, action_description, related_id, related_type, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('issis', $USER_ID, $action_type, $action_description, $related_id, $related_type);
            if ($stmt->execute()) {
                $activity_id = $conn->insert_id;
                $get_sql = "SELECT al.*, u.fullname as user_name, u.avatar as user_avatar
                           FROM activity_log al
                           LEFT JOIN users u ON al.user_id = u.id
                           WHERE al.id = ?";
                $get_stmt = $conn->prepare($get_sql);
                $get_stmt->bind_param('i', $activity_id);
                $get_stmt->execute();
                $result = $get_stmt->get_result();
                $activity = $result->fetch_assoc();
                $get_stmt->close();

                echo json_encode([
                    'success' => true,
                    'message' => 'Thêm hoạt động thành công.',
                    'activity' => $activity
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi thêm hoạt động: ' . $stmt->error]);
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

if ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }

    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $action_type = trim($input['action_type'] ?? '');
    $action_description = trim($input['action_description'] ?? '');
    $related_id = isset($input['related_id']) ? (int)$input['related_id'] : null;
    $related_type = isset($input['related_type']) ? trim($input['related_type']) : null;

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID không hợp lệ.']);
        exit;
    }

    // Kiểm tra quyền sở hữu
    $check_sql = "SELECT user_id FROM activity_log WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param('i', $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_row = $check_result->fetch_assoc()) {
        if ($check_row['user_id'] != $USER_ID) {
            echo json_encode(['success' => false, 'message' => 'Không có quyền cập nhật hoạt động này.']);
            $check_stmt->close();
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy hoạt động.']);
        $check_stmt->close();
        exit;
    }
    $check_stmt->close();

    try {
        $sql = "UPDATE activity_log 
                SET action_type = ?, action_description = ?, related_id = ?, related_type = ?
                WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ssisii', $action_type, $action_description, $related_id, $related_type, $id, $USER_ID);
            if ($stmt->execute()) {
                $get_sql = "SELECT al.*, u.fullname as user_name, u.avatar as user_avatar
                           FROM activity_log al
                           LEFT JOIN users u ON al.user_id = u.id
                           WHERE al.id = ?";
                $get_stmt = $conn->prepare($get_sql);
                $get_stmt->bind_param('i', $id);
                $get_stmt->execute();
                $result = $get_stmt->get_result();
                $activity = $result->fetch_assoc();
                $get_stmt->close();

                echo json_encode([
                    'success' => true,
                    'message' => 'Cập nhật hoạt động thành công.',
                    'activity' => $activity
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật hoạt động: ' . $stmt->error]);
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

if ($method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id']) ? (int)$input['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID không hợp lệ.']);
        exit;
    }

    $check_sql = "SELECT user_id FROM activity_log WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param('i', $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_row = $check_result->fetch_assoc()) {
        if ($check_row['user_id'] != $USER_ID) {
            echo json_encode(['success' => false, 'message' => 'Không có quyền xóa hoạt động này.']);
            $check_stmt->close();
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy hoạt động.']);
        $check_stmt->close();
        exit;
    }
    $check_stmt->close();

    try {
        $sql = "DELETE FROM activity_log WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ii', $id, $USER_ID);
            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Xóa hoạt động thành công.'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi xóa hoạt động: ' . $stmt->error]);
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

echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
?>

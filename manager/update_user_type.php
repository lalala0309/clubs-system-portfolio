<?php

// Cập nhật loại tài khoản (sinh viên hoặc cán bộ).

// api/update_user_type.php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_manager.php';

header('Content-Type: application/json');

$role = $_SESSION['role'] ?? null;
if ($role !== 'ADMIN' && $role !== 'MANAGER') {
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền thực hiện']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method không hợp lệ']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$targetUserID = intval($data['userID'] ?? 0);
$userType = $data['user_type'] ?? '';

if (!$targetUserID || !in_array($userType, ['STUDENT', 'STAFF'])) {
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

// Không cho phép tự đổi quyền của chính mình
if ($targetUserID === intval($_SESSION['userID'])) {
    echo json_encode(['status' => 'error', 'message' => 'Không thể thay đổi quyền của chính mình']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET user_type = ? WHERE userID = ?");
$stmt->bind_param("si", $userType, $targetUserID);
if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Cập nhật quyền thành công']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi cập nhật CSDL']);
}
$stmt->close();
<?php

// Xử lý yêu cầu xóa sân từ chức năng quản lý sơ đồ.

error_reporting(0); 
require_once '../config/database.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$groundIDs = $data['groundIDs'] ?? [];

if (empty($groundIDs)) {
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu trống']);
    exit;
}

// Chuyển mảng ID thành chuỗi số để dùng trong câu lệnh SQL IN
$ids = implode(',', array_map('intval', $groundIDs));

$sql = "UPDATE grounds SET active = 0 WHERE groundID IN ($ids)";

if ($conn->query($sql)) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error]);
}
$conn->close();
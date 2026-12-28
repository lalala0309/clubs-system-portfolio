<?php

// Cập nhật thông tin câu lạc bộ.

require_once '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$clubID = intval($body['clubID'] ?? 0);
$club_name = trim($body['club_name'] ?? '');
$monthly_fee = max(0, intval($body['monthly_fee'] ?? 0));

if (!$clubID || $club_name === '') {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin']);
    exit;
}

// Kiểm tra trùng tên (trừ chính nó)
$check = $conn->prepare("SELECT clubID FROM clubs WHERE club_name = ? AND clubID != ? LIMIT 1");
$check->bind_param("si", $club_name, $clubID);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Tên câu lạc bộ đã tồn tại']);
    exit;
}
$check->close();

$stmt = $conn->prepare("UPDATE clubs SET club_name = ?, monthly_fee = ? WHERE clubID = ?");
$stmt->bind_param("sii", $club_name, $monthly_fee, $clubID);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Cập nhật thành công']);
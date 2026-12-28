<?php

// Xử lý yêu cầu thêm sân từ màn hình quản lý đặt sân.

require_once '../config/database.php';
header('Content-Type: application/json');

$name = trim($_POST['name']);
$sportID = (int) $_POST['sportID'];

if (!$name || !$sportID) {
    echo json_encode(["status" => "error", "message" => "Thiếu dữ liệu"]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO grounds (name, status, sportID)
    VALUES (?, 1, ?)
");
$stmt->bind_param("si", $name, $sportID);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}

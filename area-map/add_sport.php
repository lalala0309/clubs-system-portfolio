<?php

// Thêm môn thể thao từ chức năng quản lý sơ đồ.

require_once '../config/database.php';

$name = $_POST['name'];
$code = strtoupper(trim($_POST['code']));
$type = $_POST['type'];

if (!$name || !$code) {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu']);
    exit;
}

$targetDir = __DIR__ . "/../assets/images/courts/";
$fileName = $code . ".png";
$targetFile = $targetDir . $fileName;

if (!move_uploaded_file($_FILES["icon"]["tmp_name"], $targetFile)) {
    echo json_encode(['success' => false, 'message' => 'Upload lỗi']);
    exit;
}

$image_url = "assets/images/courts/" . $fileName;

// insert DB
$stmt = $conn->prepare("INSERT INTO sports (sport_name, code, image_url, type) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $code, $image_url, $type);
$stmt->execute();

echo json_encode(['success' => true]);
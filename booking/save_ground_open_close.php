<?php

// Lưu thời gian mở cửa và đóng cửa của sân.

require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$open = $data['open_time'];
$close = $data['close_time'];
$grounds = $data['grounds'];

$stmt = $conn->prepare("
    UPDATE grounds
    SET open_time = ?, close_time = ?
    WHERE groundID = ?
");

foreach ($grounds as $gid) {
    $stmt->bind_param("ssi", $open, $close, $gid);
    $stmt->execute();
}

echo json_encode([
    "success" => true
]);
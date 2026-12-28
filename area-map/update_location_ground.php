<?php

// Lưu vị trí và thông số biến đổi hình học của sân trên sơ đồ.

require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$code = $data['code'];
$x = $data['x'];
$y = $data['y'];
$angle = $data['angle'];
$scale_x = $data['scale_x'];
$scale_y = $data['scale_y'];
$groundID = $data['groundID'];

$stmt = $conn->prepare("
    UPDATE grounds 
    SET pos_x=?, pos_y=?, angle=?, scale_x=?, scale_y=?
    WHERE groundID=?
");

$stmt->bind_param("dddddi", $x, $y, $angle, $scale_x, $scale_y, $groundID);
$stmt->execute();

echo json_encode(["success" => true]);
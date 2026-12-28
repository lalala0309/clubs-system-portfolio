<?php

// Lưu thứ tự lớp hiển thị của sân trên sơ đồ.

require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$groundID = $data['groundID'];
$z = $data['z_index'];

$stmt = $conn->prepare("UPDATE grounds SET z_index = ? WHERE groundID = ?");
$stmt->bind_param("ii", $z, $groundID);
$stmt->execute();

echo json_encode(["success" => true]);
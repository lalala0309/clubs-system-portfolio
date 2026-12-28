<?php

// Thêm sân thể thao và thông tin vị trí trên sơ đồ.

require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$name = $data['name'];
$sport_code = $data['type'];
$x = $data['x'];
$y = $data['y'];
$capacity = $data['capacity'] ?? 2;

// lấy sportID
$stmt = $conn->prepare("SELECT sportID FROM sports WHERE code = ?");
$stmt->bind_param("s", $sport_code);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$sportID = $result['sportID'];

// lấy z_index lớn nhất
$zResult = $conn->query("SELECT MAX(z_index) as maxZ FROM grounds");
$zRow = $zResult->fetch_assoc();
$z_index = ($zRow['maxZ'] ?? 0) + 1;

// insert
$stmt = $conn->prepare("
    INSERT INTO grounds (name, sportID, pos_x, pos_y, code, capacity, z_index)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param("siddsii", $name, $sportID, $x, $y, $sport_code, $capacity, $z_index);
$stmt->execute();

echo json_encode([
    "success" => true,
    "groundID" => $stmt->insert_id,
    "z_index" => $z_index
]);

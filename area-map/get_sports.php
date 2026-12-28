<?php

// Lấy danh sách môn thể thao để hiển thị trên sơ đồ.

require_once '../config/database.php';

$result = $conn->query("SELECT sportID, sport_name, code, image_url, type FROM sports");

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
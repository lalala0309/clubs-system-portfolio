<?php

// Đọc danh sách sân và các thuộc tính hiển thị trên sơ đồ.

require_once '../config/database.php';

$sql = "
SELECT g.*, s.code as sport_code, s.image_url 
FROM grounds g
JOIN sports s ON g.sportID = s.sportID
WHERE g.active = 1
";

$result = $conn->query($sql);

$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
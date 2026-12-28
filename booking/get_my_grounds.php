<?php

// Nạp danh sách sân dành cho giao diện đặt sân của thành viên.


if (!isset($conn)) {
    require_once '../config/database.php';
}

$sql = "
    SELECT
        g.groundID,
        g.name AS ground_name,
        s.sport_name
    FROM grounds g
    JOIN sports s ON g.sportID = s.sportID
    WHERE g.status = 1 AND g.active = 1
    ORDER BY s.sport_name, g.name
";

$stmt = $conn->prepare($sql);
$stmt->execute();

$result = $stmt->get_result();

$grounds = [];

while ($row = $result->fetch_assoc()) {
    $grounds[] = $row;
}
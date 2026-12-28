<?php

// Đọc giới hạn đặt sân theo môn thể thao.


require_once '../config/database.php';

$sportID = (int) $_GET['sportID'];

$stmt = $conn->prepare("
    SELECT 
        COALESCE(weekly_limit, 4) AS weekly_limit,
        COALESCE(staff_weekly_limit, 4) AS staff_weekly_limit,
        COALESCE(member_weekly_limit, 4) AS member_weekly_limit
    FROM sports
    WHERE sportID = ?
");

$stmt->bind_param("i", $sportID);

$stmt->execute();

echo json_encode(
    $stmt->get_result()->fetch_assoc()
);
?>
<?php

// Nạp danh sách môn cho màn hình đặt sân.

if (!isset($conn)) {
  require_once '../config/database.php';
}

$sql = "
    SELECT *
    FROM sports
    ORDER BY sport_name
";

$stmt = $conn->prepare($sql);
$stmt->execute();

$result = $stmt->get_result();

$sports = [];

while ($row = $result->fetch_assoc()) {
  $sports[] = $row;
}
?>
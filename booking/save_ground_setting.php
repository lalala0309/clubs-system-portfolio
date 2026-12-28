<?php

// Lưu thông số cấu hình sân từ giao diện quản lý.


require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$sportID = (int) $data['sportID'];

$weeklyLimit = (int) $data['weekly_limit'];
$staffLimit = (int) $data['staff_weekly_limit'];
$memberLimit = (int) $data['member_weekly_limit'];

if (
    $sportID <= 0 ||
    $weeklyLimit <= 0 ||
    $staffLimit <= 0 ||
    $memberLimit <= 0
) {
    echo json_encode(["success" => false]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE sports
    SET
        weekly_limit = ?,
        staff_weekly_limit = ?,
        member_weekly_limit = ?
    WHERE sportID = ?
");

$stmt->bind_param(
    "iiii",
    $weeklyLimit,
    $staffLimit,
    $memberLimit,
    $sportID
);

$stmt->execute();

echo json_encode(["success" => true]);
?>
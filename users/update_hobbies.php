<?php

// Cập nhật thông tin sở thích của tài khoản.

session_start();
require_once '../config/database.php';

if (!isset($_SESSION['userID'])) {
    exit;
}

$userID = $_SESSION['userID'];
// sdt-lop
$phone = $_POST['phone'] ?? null;
$className = $_POST['class_name'] ?? null;
$sportIDs = $_POST['sports'] ?? [];

if (!empty($sportIDs)) {

    $placeholders = implode(',', array_fill(0, count($sportIDs), '?'));
    $types = str_repeat('i', count($sportIDs));

    $stmt = $conn->prepare("SELECT sport_name FROM sports WHERE sportID IN ($placeholders)");
    $stmt->bind_param($types, ...$sportIDs);
    $stmt->execute();

    $result = $stmt->get_result();
    $names = [];

    while ($row = $result->fetch_assoc()) {
        $names[] = $row['sport_name'];
    }

    $hobbiesString = implode(', ', $names);

} else {
    $hobbiesString = null;
}

$stmt = $conn->prepare("UPDATE users SET hobbies = ?, phone = ?, class_name = ? WHERE userID = ?");
$stmt->bind_param("sssi", $hobbiesString, $phone, $className, $userID);
$stmt->execute();

echo "success";
exit;
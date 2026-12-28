<?php

// Trả về dữ liệu lịch sân cho giao diện lịch công khai.

header('Content-Type: application/json');
require_once '../config/database.php';

date_default_timezone_set('Asia/Ho_Chi_Minh');

$sportID = $_GET['sportID'] ?? null;

if (!$sportID) {
    echo json_encode([
        "grounds" => [],
        "slots" => [],
        "bookings" => []
    ]);
    exit;
}

/* ======================
   TẠO KHUNG GIỜ
====================== */

$now = new DateTime();
$minute = (int) $now->format('i');


$now->setTime((int) $now->format('H'), 0);

$timeSlots = [];

for ($i = 0; $i < 8; $i++) {

    $start = clone $now;
    $end = clone $now;
    $end->modify('+1 hour');

    // if ((int) $start->format('H') >= 22)
    //     break;

    $timeSlots[] = [
        'start' => $start->format('H:i:s'),
        'end' => $end->format('H:i:s'),
        'label' => $start->format('H:i') . '-' . $end->format('H:i')
    ];

    $now->modify('+1 hour');
}

/* ======================
   LẤY DANH SÁCH SÂN
====================== */

$stmt = $conn->prepare("
    SELECT groundID, name
    FROM grounds
    WHERE sportID = ?
    AND status = 1
");

$stmt->bind_param("i", $sportID);
$stmt->execute();

$result = $stmt->get_result();

$grounds = [];
while ($row = $result->fetch_assoc()) {
    $grounds[] = $row;
}

/* ======================
   LẤY BOOKING HÔM NAY
====================== */

$stmt = $conn->prepare("
    SELECT 
        b.groundID,
        b.start_time,
        u.full_name,
        u.email
    FROM bookings b
    JOIN users u ON b.userID = u.userID
    JOIN grounds g ON b.groundID = g.groundID
    WHERE g.sportID = ?
    AND b.booking_date = CURDATE()
    AND b.status = 'approved'
");

$stmt->bind_param("i", $sportID);
$stmt->execute();

$result = $stmt->get_result();

$bookings = [];
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}

echo json_encode([
    "grounds" => $grounds,
    "slots" => $timeSlots,
    "bookings" => $bookings
]);
<?php

// Xác định mức ưu tiên đặt sân của tài khoản hiện tại.


session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['userID'])) {
    echo json_encode([
        'priority' => 1
    ]);
    exit;
}

$userID = $_SESSION['userID'];
$sportID = (int) ($_GET['sportID'] ?? 0);

// STAFF
$sqlStaff = "
SELECT user_type
FROM users
WHERE userID = ?
";

$stmt = $conn->prepare($sqlStaff);
$stmt->bind_param("i", $userID);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if ($user && $user['user_type'] === 'STAFF') {

    echo json_encode([
        'priority' => 3
    ]);

    exit;
}

// Thành viên CLB
$sqlClub = "
SELECT 1
FROM club_members cm
JOIN club_sports cs ON cm.clubID = cs.clubID
WHERE cm.userID = ?
AND cm.status = 1
AND cs.sportID = ?
LIMIT 1
";

$stmt = $conn->prepare($sqlClub);
$stmt->bind_param("ii", $userID, $sportID);
$stmt->execute();

if ($stmt->get_result()->num_rows > 0) {

    echo json_encode([
        'priority' => 2
    ]);

    exit;
}

// Người ngoài CLB
echo json_encode([
    'priority' => 1
]);
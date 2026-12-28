<?php

// Đọc thông tin chi tiết câu lạc bộ.

require_once __DIR__ . '/../config/database.php';
session_start();

$userID = $_SESSION['userID'] ?? 0;
$clubID = $_GET['clubID'] ?? 0;

if (!$clubID) {
    echo json_encode(['error' => 'Missing clubID']);
    exit;
}

/* Thông tin CLB */
$stmt = $conn->prepare("
    SELECT club_name, founded_date, monthly_fee
    FROM clubs
    WHERE clubID = ?
");
$stmt->bind_param("i", $clubID);
$stmt->execute();
$result = $stmt->get_result();
$club = $result->fetch_assoc();

if (!$club) {
    echo json_encode(['error' => 'Club not found']);
    exit;
}

/* join_status */
$joinStatus = null;
if ($userID) {

    $stmt = $conn->prepare("
        SELECT status
        FROM club_members
        WHERE clubID = ? AND userID = ?
        LIMIT 1
    ");

    $stmt->bind_param("ii", $clubID, $userID);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $joinStatus = $row['status'] ?? null;
}

/* Thành viên */
$stmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM club_members
    WHERE clubID = ? AND status = 1
");
$stmt->bind_param("i", $clubID);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$members = $row['total'];

/* Môn thể thao */
$stmt = $conn->prepare("
    SELECT s.sport_name
    FROM club_sports cs
    JOIN sports s ON cs.sportID = s.sportID
    WHERE cs.clubID = ?
");
$stmt->bind_param("i", $clubID);
$stmt->execute();
$result = $stmt->get_result();

$sports = [];
while ($row = $result->fetch_assoc()) {
    $sports[] = $row['sport_name'];
}

/* Sân */
$stmt = $conn->prepare("
SELECT COUNT(DISTINCT g.groundID) as total
FROM grounds g
JOIN club_sports cs ON g.sportID = cs.sportID
WHERE cs.clubID = ? AND g.status = 1
");

$stmt->bind_param("i", $clubID);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$grounds = $row['total'];

echo json_encode([
    'name' => $club['club_name'],
    'founded' => $club['founded_date'],
    'monthly_fee' => $club['monthly_fee'],
    'members' => (int) $members,
    'sports' => implode(', ', $sports),
    'grounds' => (int) $grounds,
    'join_status' => $joinStatus === null ? null : (int) $joinStatus
]);

exit;
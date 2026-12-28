<?php

// Đọc lịch sử thao tác hội phí.

header('Content-Type: application/json');
require_once '../config/database.php';

$clubID = intval($_GET['clubID'] ?? 0);
if (!$clubID) {
    echo json_encode(['success' => false, 'message' => 'Thiếu clubID']);
    exit;
}

$stmt = $conn->prepare("
    SELECT
        fh.id,
        fh.action_type,
        fh.months,
        fh.days,
        fh.fee_expire_date,
        fh.created_at,
        u.full_name   AS member_name,
        u.email       AS member_email,
        a.full_name   AS action_by_name
    FROM fee_history fh
    JOIN users u ON u.userID = fh.userID
    JOIN users a ON a.userID = fh.action_by
    WHERE fh.clubID = ?
    ORDER BY fh.created_at DESC
    LIMIT 200
");
$stmt->bind_param("i", $clubID);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(['success' => true, 'history' => $rows]);
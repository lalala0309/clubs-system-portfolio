<?php

// Đọc lịch sử hội phí của một thành viên.

session_start();
require_once '../includes/get_user.php';
require_once '../config/database.php'; // hoặc đường dẫn kết nối DB của bạn

header('Content-Type: application/json');

$clubID = intval($_GET['clubID'] ?? 0);
$userID = intval($_GET['userID'] ?? 0);

if (!$clubID || !$userID) {
    echo json_encode(['success' => false, 'message' => 'Thiếu tham số']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT
            fh.id,
            fh.action_type,
            fh.months,
            fh.days,
            fh.fee_expire_date,
            fh.created_at,
            u_member.full_name  AS member_name,
            u_member.email      AS member_email,
            u_by.full_name      AS action_by_name
        FROM fee_history fh
        JOIN users u_member ON u_member.userID = fh.userID
        JOIN users u_by     ON u_by.userID     = fh.action_by
        WHERE fh.clubID = ? AND fh.userID = ?
        ORDER BY fh.created_at DESC
    ");
    $stmt->bind_param('ii', $clubID, $userID);
    $stmt->execute();
    $result = $stmt->get_result();

    $history = [];
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }

    echo json_encode(['success' => true, 'history' => $history]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn: ' . $e->getMessage()]);
}
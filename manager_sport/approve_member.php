<?php

// Duyệt một yêu cầu tham gia câu lạc bộ đang chờ.

require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$userID = $data['userID'] ?? null;
$clubID = $data['clubID'] ?? null;

if (!$userID || !$clubID) {
    echo json_encode(['success' => false, 'error' => 'Thiếu dữ liệu']);
    exit;
}

try {
    // duyệt
    $stmt = $conn->prepare("
        UPDATE club_members
        SET status = 1, join_date = NOW()
        WHERE userID = ? AND clubID = ? AND status = 0
    ");
    $stmt->bind_param("ii", $userID, $clubID);
    $stmt->execute();

    // lấy lại thông tin thành viên
    $stmt = $conn->prepare("
        SELECT u.userID, u.full_name, u.email, u.student_code, cm.join_date
        FROM club_members cm
        JOIN users u ON u.userID = cm.userID
        WHERE cm.userID = ? AND cm.clubID = ?
    ");
    $stmt->bind_param("ii", $userID, $clubID);
    $stmt->execute();

    $result = $stmt->get_result();
    $member = $result->fetch_assoc();

    echo json_encode([
        'success' => true,
        'member' => $member
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
<?php

// Duyệt nhiều yêu cầu tham gia câu lạc bộ.

require_once '../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$users = $data['users'] ?? [];   // mảng userID
$clubID = intval($data['clubID'] ?? 0);

if (empty($users) || !$clubID) {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu']);
    exit;
}

try {
    $members = [];

    foreach ($users as $userID) {
        $userID = intval($userID);

        // Duyệt từng thành viên
        $stmt = $conn->prepare("
            UPDATE club_members
            SET status = 1, join_date = NOW()
            WHERE userID = ? AND clubID = ? AND status = 0
        ");
        $stmt->bind_param("ii", $userID, $clubID);
        $stmt->execute();

        // Lấy thông tin thành viên vừa duyệt
        $stmt2 = $conn->prepare("
            SELECT u.userID, u.full_name, u.email, u.student_code, cm.join_date
            FROM club_members cm
            JOIN users u ON u.userID = cm.userID
            WHERE cm.userID = ? AND cm.clubID = ?
        ");
        $stmt2->bind_param("ii", $userID, $clubID);
        $stmt2->execute();

        $member = $stmt2->get_result()->fetch_assoc();
        if ($member) {
            $members[] = $member;
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Đã duyệt ' . count($members) . ' thành viên',
        'members' => $members   // ← trả về mảng
    ]);

} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
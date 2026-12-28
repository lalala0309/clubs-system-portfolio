<?php

// Xử lý yêu cầu gia hạn thời hạn hội phí của thành viên.

header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth_manager.php';

$data = json_decode(file_get_contents('php://input'), true);
$clubID = intval($data['clubID'] ?? 0);
$users = $data['users'] ?? [];
$days = intval($data['days'] ?? 0);
$actionBy = $_SESSION['userID'] ?? null;

if (!$clubID || empty($users) || $days < 1) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

$updated = [];

foreach ($users as $userID) {
    $userID = intval($userID);

    // Lấy ngày hết hạn hiện tại
    $stmt = $conn->prepare("SELECT fee_expire_date FROM club_members WHERE clubID = ? AND userID = ?");
    $stmt->bind_param("ii", $clubID, $userID);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    // Tính ngày mới: còn hạn thì cộng thêm, hết hạn thì tính từ hôm nay
    $base = ($row['fee_expire_date'] && strtotime($row['fee_expire_date']) > time())
        ? $row['fee_expire_date']
        : date('Y-m-d');

    $newExpire = date('Y-m-d', strtotime($base . ' +' . $days . ' days'));

    // Cập nhật club_members
    $upd = $conn->prepare("UPDATE club_members SET fee_expire_date = ? WHERE clubID = ? AND userID = ?");
    $upd->bind_param("sii", $newExpire, $clubID, $userID);
    $upd->execute();

    // Lưu lịch sử
    $hist = $conn->prepare("
        INSERT INTO fee_history (clubID, userID, action_by, action_type, days, fee_expire_date)
        VALUES (?, ?, ?, 'renew', ?, ?)
    ");
    $hist->bind_param("iiiss", $clubID, $userID, $actionBy, $days, $newExpire);
    $hist->execute();

    $updated[] = ['userID' => $userID, 'fee_expire_date' => $newExpire];
}

echo json_encode(['success' => true, 'members' => $updated]);
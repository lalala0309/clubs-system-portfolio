<?php

// Ghi nhận thao tác đóng hội phí của thành viên.

header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth_manager.php';

$data = json_decode(file_get_contents("php://input"), true);

$userID = $data['userID'] ?? null;
$clubID = $data['clubID'] ?? null;
$months = (int) ($data['months'] ?? 1); // JS đã gửi tổng (months + bonus)
$actionBy = $_SESSION['userID'] ?? null;

if (!$userID || !$clubID) {
    echo json_encode(["success" => false, "error" => "Thiếu dữ liệu"]);
    exit;
}

if ($months <= 0) {
    echo json_encode(["success" => false, "error" => "Số tháng không hợp lệ"]);
    exit;
}

try {
    $today = date('Y-m-d');

    // Kiểm tra hạn cũ
    $check = $conn->prepare("SELECT fee_expire_date FROM club_members WHERE userID = ? AND clubID = ?");
    $check->bind_param("ii", $userID, $clubID);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();

    if ($row && $row['fee_expire_date'] && strtotime($row['fee_expire_date']) > time()) {
        $baseDate = $row['fee_expire_date'];
    } else {
        $baseDate = $today;
    }

    $expire = date('Y-m-d', strtotime("+{$months} months", strtotime($baseDate)));

    // Cập nhật club_members
    $stmt = $conn->prepare("
        UPDATE club_members 
        SET fee_paid_date = ?, fee_expire_date = ? 
        WHERE userID = ? AND clubID = ?
    ");
    $stmt->bind_param("ssii", $today, $expire, $userID, $clubID);
    $stmt->execute();

    // Lưu lịch sử
    $hist = $conn->prepare("
        INSERT INTO fee_history (clubID, userID, action_by, action_type, months, fee_expire_date)
        VALUES (?, ?, ?, 'pay', ?, ?)
    ");
    $hist->bind_param("iiiss", $clubID, $userID, $actionBy, $months, $expire);
    $hist->execute();

    echo json_encode([
        "success" => true,
        "fee_paid_date" => $today,
        "fee_expire_date" => $expire,
        "months" => $months,
    ]);

} catch (Throwable $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
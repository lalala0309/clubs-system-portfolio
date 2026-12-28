<?php

// Tổng hợp lượt sử dụng sân trong tuần của thành viên.

session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['userID'])) {
    echo json_encode(['status' => 'error']);
    exit;
}

// Lấy dữ liệu đầu vào
$userID = $_SESSION['userID'];
$groundID = intval($_GET['groundID']);
$date = $_GET['date'];

// Lấy limit của môn thể thao
$sqlLimit = "
SELECT 
    s.sportID,
    s.weekly_limit,
    s.staff_weekly_limit,
    s.member_weekly_limit,
    u.user_type
FROM grounds g
JOIN sports s ON g.sportID = s.sportID
JOIN users u ON u.userID = ?
WHERE g.groundID = ?
";

$stmt = $conn->prepare($sqlLimit);
$stmt->bind_param("ii", $userID, $groundID);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

$sportID = (int) $data['sportID'];
$userType = $data['user_type'];

// Mặc định dùng limit thường
$limit = (int) $data['weekly_limit'];

// Nếu STAFF
if ($userType === 'STAFF' && (int) $data['staff_weekly_limit'] > 0) {

    $limit = (int) $data['staff_weekly_limit'];

} else {

    // Kiểm tra có là thành viên CLB của môn này không
    $sqlCheckMember = "
        SELECT 1
        FROM club_members cm
        JOIN club_sports cs ON cm.clubID = cs.clubID
        WHERE cm.userID = ?
        AND cs.sportID = ?
        AND cm.status = 1
        AND cm.fee_expire_date >= CURDATE()
        LIMIT 1
    ";

    $stmtMember = $conn->prepare($sqlCheckMember);
    $stmtMember->bind_param("ii", $userID, $sportID);
    $stmtMember->execute();

    $isClubMember = $stmtMember->get_result()->num_rows > 0;

    // Nếu là thành viên CLB
    if ($isClubMember && (int) $data['member_weekly_limit'] > 0) {
        $limit = (int) $data['member_weekly_limit'];
    }
}

// Tính tuần của ngày user chọn
$weekDate = new DateTime($date);
$monday = clone $weekDate;
$monday->modify('monday this week');
$startWeek = $monday->format('Y-m-d');

$sunday = clone $monday;
$sunday->modify('+6 day');
$endWeek = $sunday->format('Y-m-d');

// Đếm số lượt user đã đặt trong một tuần
$sqlCount = "
            SELECT COUNT(*) AS total
            FROM bookings b
            JOIN grounds g ON b.groundID = g.groundID
            WHERE b.userID = ?
            AND g.sportID = (
                SELECT sportID FROM grounds WHERE groundID = ?
            )
            AND b.booking_date BETWEEN ? AND ?
AND b.status = 'approved'
            ";

$stmt = $conn->prepare($sqlCount);
$stmt->bind_param("iiss", $userID, $groundID, $startWeek, $endWeek);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];

$responseUserType = 'guest';
$feeExpireDate = null;

if ($userType === 'STAFF') {

    $responseUserType = 'staff';

} else if ($isClubMember) {

    $responseUserType = 'member';

    // Lấy ngày hết hạn
    $sqlExpire = "
        SELECT cm.fee_expire_date
        FROM club_members cm
        JOIN club_sports cs ON cm.clubID = cs.clubID
        WHERE cm.userID = ?
        AND cs.sportID = ?
        AND cm.status = 1
        AND cm.fee_expire_date >= CURDATE()
        LIMIT 1
    ";

    $stmtExpire = $conn->prepare($sqlExpire);
    $stmtExpire->bind_param("ii", $userID, $sportID);
    $stmtExpire->execute();

    $expireData = $stmtExpire->get_result()->fetch_assoc();

    if ($expireData) {
        $feeExpireDate = $expireData['fee_expire_date'];
    }
}

echo json_encode([
    'limit' => (int) $limit,
    'used' => (int) $total,
    'remain' => max(0, $limit - $total),
    'user_type' => $responseUserType,
    'fee_expire' => $feeExpireDate
]);
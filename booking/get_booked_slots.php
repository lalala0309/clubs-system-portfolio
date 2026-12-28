<?php

// Đọc các khung giờ đã được đặt để hiển thị lịch sân.

require_once __DIR__ . '/../config/database.php';

$groundID = intval($_GET['groundID']);
$week_offset = isset($_GET['week_offset']) ? (int) $_GET['week_offset'] : 0;

$monday = new DateTime();
$monday->modify('monday this week');
if ($week_offset !== 0) {
    $monday->modify(($week_offset > 0 ? '+' : '') . $week_offset . ' week');
}

$sunday = clone $monday;
$sunday->modify('+6 day');

$startDate = $monday->format('Y-m-d');
$endDate = $sunday->format('Y-m-d');

// ── Lấy sport_type từ sports và capacity từ grounds ──────────────
// Lưu ý: sports không có cột capacity → dùng grounds.capacity
$metaStmt = $conn->prepare("
    SELECT s.type     AS sport_type,
           g.capacity AS sport_capacity
    FROM grounds g
    JOIN sports  s ON g.sportID = s.sportID
    WHERE g.groundID = ?
");
$metaStmt->bind_param("i", $groundID);
$metaStmt->execute();
$meta = $metaStmt->get_result()->fetch_assoc();

$sportType = $meta['sport_type'] ?? 'team';
$sportCapacity = (int) ($meta['sport_capacity'] ?? 2);

// ── Nếu là team: trả về array thẳng (backward-compatible) ────────
if ($sportType === 'team') {
    $sql = "
        SELECT 
            b.id,
            b.id        AS bookingID,
            b.userID,
            b.priority,
            DATE_FORMAT(b.booking_date, '%d/%m') AS booking_date,
            DATE_FORMAT(b.start_time,   '%H:%i') AS start_time,
            DATE_FORMAT(b.end_time,     '%H:%i') AS end_time,
            u.full_name,
            u.email
        FROM bookings b
        JOIN users u ON b.userID = u.userID
        WHERE b.groundID = ?
          AND b.booking_date BETWEEN ? AND ?
          AND b.status = 'approved'
        ORDER BY b.booking_date, b.start_time
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $groundID, $startDate, $endDate);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Trả về array thuần → JS nhận Array.isArray() = true → logic cũ
    echo json_encode($rows);
    exit;
}

// ── Nếu là individual: trả về object có sport_type + sport_capacity ──
$sql = "
    SELECT 
        b.id,
        b.id        AS bookingID,
        b.userID,
        b.priority,
        DATE_FORMAT(b.booking_date, '%d/%m') AS booking_date,
        DATE_FORMAT(b.start_time,   '%H:%i') AS start_time,
        DATE_FORMAT(b.end_time,     '%H:%i') AS end_time,
        u.full_name,
        u.email
    FROM bookings b
    JOIN users u ON b.userID = u.userID
    WHERE b.groundID = ?
      AND b.booking_date BETWEEN ? AND ?
      AND b.status = 'approved'
    ORDER BY b.booking_date, b.start_time
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $groundID, $startDate, $endDate);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'sport_type' => $sportType,       // 'individual'
    'sport_capacity' => $sportCapacity,   // lấy từ grounds.capacity
    'bookings' => $rows
]);
<?php

// Tiếp nhận yêu cầu đặt sân và áp dụng các quy tắc đặt sân hiện có.

session_start();

require_once '../config/database.php';
require_once '../config/mail.php';

header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL);

if (!isset($_SESSION['userID'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Bạn chưa đăng nhập'
    ]);
    exit;
}

try {

    function getUserPriority($conn, $userID, $sportID)
    {
        $stmt = $conn->prepare("
            SELECT user_type
            FROM users
            WHERE userID = ?
        ");

        $stmt->bind_param("i", $userID);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            return 1;
        }

        if ($user['user_type'] === 'STAFF') {
            return 3;
        }

        $stmt = $conn->prepare("
            SELECT 1
            FROM club_members cm
            JOIN club_sports cs ON cm.clubID = cs.clubID
            WHERE cm.userID = ?
            AND cm.status = 1
            AND cs.sportID = ?
            LIMIT 1
        ");

        $stmt->bind_param("ii", $userID, $sportID);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return 2;
        }

        return 1;
    }

    function getUserInfo($conn, $userID)
    {
        $stmt = $conn->prepare("
            SELECT full_name, email
            FROM users
            WHERE userID = ?
        ");

        $stmt->bind_param("i", $userID);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    $userID = $_SESSION['userID'];

    $groundID = $_POST['groundID'] ?? null;
    $booking_date = $_POST['booking_date'] ?? null;
    $start_time = $_POST['start_time'] ?? null;
    $end_time = $_POST['end_time'] ?? null;

    if (
        !$groundID ||
        !$booking_date ||
        !$start_time ||
        !$end_time
    ) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Thiếu dữ liệu đặt sân'
        ]);
        exit;
    }

    // =========================
    // FORMAT DATE
    // =========================

    $dateObj = DateTime::createFromFormat('d/m', $booking_date);

    if (!$dateObj) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Sai định dạng ngày'
        ]);
        exit;
    }

    $dateObj->setDate(
        date('Y'),
        $dateObj->format('m'),
        $dateObj->format('d')
    );

    $booking_date = $dateObj->format('Y-m-d');

    // =========================
    // GROUND INFO
    // =========================

    $stmtGround = $conn->prepare("
        SELECT
            g.name AS ground_name,
            g.capacity,
            s.sportID,
            s.sport_name,
            s.type AS sport_type
        FROM grounds g
        JOIN sports s ON g.sportID = s.sportID
        WHERE g.groundID = ?
    ");

    $stmtGround->bind_param("i", $groundID);
    $stmtGround->execute();

    $ground = $stmtGround->get_result()->fetch_assoc();

    if (!$ground) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Không tìm thấy sân'
        ]);
        exit;
    }

    $sportID = $ground['sportID'];
    $sportName = $ground['sport_name'];
    $groundName = $ground['ground_name'];
    $sportType = $ground['sport_type'];
    $capacity = (int) $ground['capacity'];

    // =========================
    // CHECK EXISTING BOOKINGS
    // =========================

    $stmtCheck = $conn->prepare("
        SELECT id, userID
        FROM bookings
        WHERE groundID = ?
        AND booking_date = ?
        AND start_time < ?
        AND end_time > ?
        AND status = 'approved'
    ");

    $stmtCheck->bind_param(
        "isss",
        $groundID,
        $booking_date,
        $end_time,
        $start_time
    );

    $stmtCheck->execute();

    $existingBookings = $stmtCheck
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);

    // =========================
    // INDIVIDUAL
    // =========================

    if ($sportType === 'individual') {

        foreach ($existingBookings as $booking) {

            if ($booking['userID'] == $userID) {

                echo json_encode([
                    'status' => 'error',
                    'message' => 'Bạn đã đặt khung giờ này rồi'
                ]);

                exit;
            }
        }

        if (count($existingBookings) >= $capacity) {

            echo json_encode([
                'status' => 'error',
                'message' => 'Khung giờ này đã kín chỗ'
            ]);

            exit;
        }
    }

    // =========================
    // TEAM OVERRIDE
    // =========================

    if (
        $sportType === 'team' &&
        count($existingBookings) > 0
    ) {

        $existing = $existingBookings[0];

        $oldBookingID = $existing['id'];
        $oldUserID = $existing['userID'];

        $oldPriority = getUserPriority(
            $conn,
            $oldUserID,
            $sportID
        );

        $newPriority = getUserPriority(
            $conn,
            $userID,
            $sportID
        );

        if ($newPriority <= $oldPriority) {

            echo json_encode([
                'status' => 'error',
                'message' => 'Người này có độ ưu tiên bằng hoặc cao hơn bạn'
            ]);

            exit;
        }

        $conn->begin_transaction();

        try {

            // DELETE OLD BOOKING

            $stmtDelete = $conn->prepare("
                DELETE FROM bookings
                WHERE id = ?
            ");

            $stmtDelete->bind_param(
                "i",
                $oldBookingID
            );

            $stmtDelete->execute();

            // INSERT NEW BOOKING

            $stmtInsert = $conn->prepare("
                INSERT INTO bookings
                (
                    userID,
                    groundID,
                    booking_date,
                    start_time,
                    end_time,
                    status,
                    priority
                )
                VALUES
                (
                    ?, ?, ?, ?, ?, 'approved', ?
                )
            ");

            $stmtInsert->bind_param(
                "iisssi",
                $userID,
                $groundID,
                $booking_date,
                $start_time,
                $end_time,
                $newPriority
            );

            $stmtInsert->execute();

            $conn->commit();

            // =====================
            // SEND MAIL TO OLD USER
            // =====================

            $oldUser = getUserInfo($conn, $oldUserID);

            if ($oldUser && !empty($oldUser['email'])) {

                sendBookingMail(
                    $oldUser['email'],
                    'Lịch đặt sân đã bị ghi đè',
                    "
                    <h2>Lịch đặt sân đã bị ghi đè</h2>

                    <p>Xin chào <b>{$oldUser['full_name']}</b>,</p>

                    <p>
                        Lịch đặt sân của bạn đã bị ghi đè bởi người có độ ưu tiên cao hơn.
                    </p>

                    <ul>
                        <li><b>Loại sân:</b> {$sportName}</li>
                        <li><b>Mã sân:</b> {$groundName}</li>
                        <li><b>Ngày:</b> {$booking_date}</li>
                        <li><b>Giờ:</b> {$start_time} - {$end_time}</li>
                    </ul>
                    "
                );
            }

            // =====================
            // SEND MAIL TO NEW USER
            // =====================

            $newUser = getUserInfo($conn, $userID);

            if ($newUser && !empty($newUser['email'])) {

                sendBookingMail(
                    $newUser['email'],
                    'Đặt sân thành công',
                    "
                    <h2>Đặt sân thành công</h2>

                    <p>Xin chào <b>{$newUser['full_name']}</b>,</p>

                    <p>Bạn đã ghi đè và đặt sân thành công.</p>

                    <ul>
                        <li><b>Loại sân:</b> {$sportName}</li>
                        <li><b>Mã sân:</b> {$groundName}</li>
                        <li><b>Ngày:</b> {$booking_date}</li>
                        <li><b>Giờ:</b> {$start_time} - {$end_time}</li>
                    </ul>
                    "
                );
            }

            echo json_encode([
                'status' => 'success'
            ]);

            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);

            exit;
        }
    }

    // =========================
    // WEEK LIMIT
    // =========================

    $monday = (clone new DateTime($booking_date))
        ->modify('monday this week');

    $startWeek = $monday->format('Y-m-d');

    $endWeek = (clone $monday)
        ->modify('+6 days')
        ->format('Y-m-d');

    $stmtCount = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM bookings b
        JOIN grounds g ON b.groundID = g.groundID
        WHERE b.userID = ?
        AND g.sportID = ?
        AND b.booking_date BETWEEN ? AND ?
        AND b.status = 'approved'
    ");

    $stmtCount->bind_param(
        "iiss",
        $userID,
        $sportID,
        $startWeek,
        $endWeek
    );

    $stmtCount->execute();

    $total = $stmtCount
        ->get_result()
        ->fetch_assoc()['total'];

    $priority = getUserPriority(
        $conn,
        $userID,
        $sportID
    );

    if ($priority == 3) {

        $sql = "
            SELECT
            CASE
                WHEN staff_weekly_limit > 0
                THEN staff_weekly_limit
                ELSE weekly_limit
            END AS user_limit
            FROM sports
            WHERE sportID = ?
        ";

    } elseif ($priority == 2) {

        $sql = "
            SELECT
            CASE
                WHEN member_weekly_limit > 0
                THEN member_weekly_limit
                ELSE weekly_limit
            END AS user_limit
            FROM sports
            WHERE sportID = ?
        ";

    } else {

        $sql = "
            SELECT weekly_limit AS user_limit
            FROM sports
            WHERE sportID = ?
        ";
    }

    $stmtLimit = $conn->prepare($sql);

    $stmtLimit->bind_param("i", $sportID);

    $stmtLimit->execute();

    $limit = (int) $stmtLimit
        ->get_result()
        ->fetch_assoc()['user_limit'];

    if ($total >= $limit) {

        echo json_encode([
            'status' => 'error',
            'message' => "Bạn đã dùng hết {$limit} lượt đặt trong tuần này"
        ]);

        exit;
    }

    // =========================
    // INSERT BOOKING
    // =========================

    $stmtInsert = $conn->prepare("
        INSERT INTO bookings
        (
            userID,
            groundID,
            booking_date,
            start_time,
            end_time,
            status,
            priority
        )
        VALUES
        (
            ?, ?, ?, ?, ?, 'approved', ?
        )
    ");

    $stmtInsert->bind_param(
        "iisssi",
        $userID,
        $groundID,
        $booking_date,
        $start_time,
        $end_time,
        $priority
    );

    if (!$stmtInsert->execute()) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Không thể lưu đặt sân'
        ]);

        exit;
    }

    // =========================
    // SEND MAIL SUCCESS
    // =========================

    $user = getUserInfo($conn, $userID);

    if ($user && !empty($user['email'])) {

        sendBookingMail(
            $user['email'],
            'Đặt sân thành công',
            "
            <h2>Đặt sân thành công</h2>

            <p>Xin chào <b>{$user['full_name']}</b>,</p>

            <p>Bạn đã đặt sân thành công.</p>

            <ul>
                <li><b>Loại sân:</b> {$sportName}</li>
                <li><b>Mã sân:</b> {$groundName}</li>
                <li><b>Ngày:</b> {$booking_date}</li>
                <li><b>Giờ:</b> {$start_time} - {$end_time}</li>
            </ul>
            "
        );
    }

    echo json_encode([
        'status' => 'success'
    ]);

} catch (Throwable $e) {

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
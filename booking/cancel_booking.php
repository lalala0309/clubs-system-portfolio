<?php

// Xử lý yêu cầu hủy lịch đặt sân.


session_start();

require_once '../config/database.php';
require_once '../config/mail.php';

header('Content-Type: application/json');

if (!isset($_SESSION['userID'])) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Chưa đăng nhập'
    ]);

    exit;
}

try {

    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

    $bookingID = $data['bookingID'] ?? null;

    $userID = $_SESSION['userID'];

    if (!$bookingID) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Thiếu bookingID'
        ]);

        exit;
    }

    // =========================
    // LẤY THÔNG TIN BOOKING
    // =========================

    $stmtInfo = $conn->prepare("
        SELECT
            b.id,
            b.booking_date,
            b.start_time,
            b.end_time,

            u.full_name,
            u.email,

            g.name AS ground_name,

            s.sport_name

        FROM bookings b

        JOIN users u
            ON b.userID = u.userID

        JOIN grounds g
            ON b.groundID = g.groundID

        JOIN sports s
            ON g.sportID = s.sportID

        WHERE b.id = ?
        AND b.userID = ?
        AND b.status = 'approved'

        LIMIT 1
    ");

    $stmtInfo->bind_param(
        "ii",
        $bookingID,
        $userID
    );

    $stmtInfo->execute();

    $booking = $stmtInfo
        ->get_result()
        ->fetch_assoc();

    if (!$booking) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Không tìm thấy lịch đặt'
        ]);

        exit;
    }

    // =========================
    // XOÁ BOOKING
    // =========================

    $stmtDelete = $conn->prepare("
        DELETE FROM bookings
        WHERE id = ?
        AND userID = ?
        AND status = 'approved'
    ");

    $stmtDelete->bind_param(
        "ii",
        $bookingID,
        $userID
    );

    $stmtDelete->execute();

    if ($stmtDelete->affected_rows <= 0) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Không thể huỷ lịch này'
        ]);

        exit;
    }

    // =========================
    // GỬI MAIL
    // =========================

    if (!empty($booking['email'])) {

        sendBookingMail(
            $booking['email'],
            'Huỷ đặt sân thành công',
            "
            <h2>Huỷ đặt sân thành công</h2>

            <p>
                Xin chào
                <b>{$booking['full_name']}</b>,
            </p>

            <p>
                Bạn đã huỷ lịch đặt sân thành công.
            </p>

            <ul>
                <li>
                    <b>Loại sân:</b>
                    {$booking['sport_name']}
                </li>

                <li>
                    <b>Mã sân:</b>
                    {$booking['ground_name']}
                </li>

                <li>
                    <b>Ngày:</b>
                    {$booking['booking_date']}
                </li>

                <li>
                    <b>Giờ:</b>
                    {$booking['start_time']}
                    -
                    {$booking['end_time']}
                </li>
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
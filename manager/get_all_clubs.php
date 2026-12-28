<?php

// Lấy danh sách câu lạc bộ dành cho màn hình quản lý.

require_once '../includes/get_user.php';
require_once '../config/database.php';

function getClubMembers($conn, $clubID)
{
    $sql = "
        SELECT 
            u.userID,
            u.full_name,
            u.email,
            u.student_code,
            cm.join_date,
            cm.fee_paid_date,
            cm.fee_expire_date
        FROM club_members cm
        JOIN users u ON cm.userID = u.userID
        WHERE cm.clubID = ?
        AND cm.status = 1
        ORDER BY cm.join_date ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $clubID);
    $stmt->execute();

    $result = $stmt->get_result();

    $members = [];
    while ($row = $result->fetch_assoc()) {
        $members[] = $row;
    }

    return $members;
}

function getClubs($conn)
{
    $sql = "
        SELECT clubID, club_name, founded_date, monthly_fee
        FROM clubs
        ORDER BY clubID ASC
    ";

    $result = $conn->query($sql);

    $clubs = [];
    while ($row = $result->fetch_assoc()) {
        $clubs[] = $row;
    }

    return $clubs;
}
?>
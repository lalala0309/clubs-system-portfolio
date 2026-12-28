<?php

// Hàm lấy các yêu cầu tham gia đang chờ xét duyệt.

function getPendingRequests($conn, $clubID)
{
    $sql = "
        SELECT 
            u.userID,
            u.full_name,
            u.email,
            cm.request_date
        FROM club_members cm
        JOIN users u ON cm.userID = u.userID
        WHERE cm.clubID = ?
        AND cm.status = 0
        ORDER BY cm.request_date ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $clubID);
    $stmt->execute();

    $result = $stmt->get_result();

    $requests = [];
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }

    return $requests;
}
<?php

// Nạp danh sách câu lạc bộ phục vụ giao diện đăng ký.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

function getAllClubs($conn)
{
    $userID = $_SESSION['userID'] ?? 0;
    if (!$userID) {
        return [];
    }

    $sql = "
        SELECT 
            c.clubID AS id,
            c.club_name AS name,
             s.sport_name,
            cm.status AS join_status
        FROM clubs c
        LEFT JOIN club_members cm 
            ON c.clubID = cm.clubID 
            AND cm.userID = ?
        LEFT JOIN club_sports cs ON c.clubID = cs.clubID
        LEFT JOIN sports s ON cs.sportID = s.sportID
        WHERE cm.status IS NULL OR cm.status <> 1
        GROUP BY c.clubID, name, s.sport_name, join_status
        ORDER BY c.club_name
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();
    $clubs = [];

    $bgList = [

        'bg-blue-100',
    ];

    $i = 0;
    while ($row = $result->fetch_assoc()) {
        if ((int) $row['join_status'] === 1) {
            continue;
        }

        $clubs[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'desc' => $row['sport_name'] ?: 'Chưa có môn',
            'bg' => $bgList[$i % count($bgList)]
        ];
        $i++;
    }

    return $clubs;
}
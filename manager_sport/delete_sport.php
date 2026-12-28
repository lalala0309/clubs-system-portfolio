<?php

// Xử lý yêu cầu xóa môn thể thao.

require_once '../config/database.php';
header('Content-Type: application/json');

// 1. Kiểm tra đầu vào
if (!isset($_POST['sportID']) || empty($_POST['sportID'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID môn thể thao']);
    exit;
}

$sportID = intval($_POST['sportID']);

try {
    // Kiểm tra xem còn sân nào đang hoạt động (active = 1) không
    $checkGrounds = $conn->prepare("SELECT COUNT(*) FROM grounds WHERE sportID = ? AND active = 1");
    $checkGrounds->bind_param("i", $sportID);
    $checkGrounds->execute();
    $totalActiveGrounds = $checkGrounds->get_result()->fetch_row()[0];
    $checkGrounds->close();

    if ($totalActiveGrounds > 0) {
        echo json_encode([
            'success' => false,
            'message' => "Không thể xóa! Môn thể thao này đang có $totalActiveGrounds sân đang hoạt động."
        ]);
        exit;
    }

    // 2. KIỂM TRA CLB 
    $checkSql = "SELECT COUNT(*) as total FROM club_sports WHERE sportID = ?";
    $stmtCheck = $conn->prepare($checkSql);
    $stmtCheck->bind_param("i", $sportID);
    $stmtCheck->execute();
    $result = $stmtCheck->get_result();
    $row = $result->fetch_assoc();
    $totalClubs = $row['total'];
    $stmtCheck->close();

    if ($totalClubs > 0) {
        echo json_encode([
            'success' => false,
            'message' => "Không thể xóa! Môn thể thao này đang có $totalClubs câu lạc bộ tham gia."
        ]);
        exit;
    }

    // 3. THỰC HIỆN XÓA (Sử dụng Transaction để dọn dẹp dữ liệu rác trước khi xóa cứng)
    $conn->begin_transaction();

    // Dọn dẹp các sân đã bị xóa mềm (active = 0) của môn này để tránh lỗi Foreign Key
    $cleanGrounds = $conn->prepare("DELETE FROM grounds WHERE sportID = ? AND active = 0");
    $cleanGrounds->bind_param("i", $sportID);
    $cleanGrounds->execute();
    $cleanGrounds->close();

    // Dọn dẹp liên kết CLB (nếu có bản ghi thừa chưa dọn)
    $cleanLinks = $conn->prepare("DELETE FROM club_sports WHERE sportID = ?");
    $cleanLinks->bind_param("i", $sportID);
    $cleanLinks->execute();
    $cleanLinks->close();

    // Lệnh xóa chính 
    $deleteSql = "DELETE FROM sports WHERE sportID = ?";
    $stmtDelete = $conn->prepare($deleteSql);
    $stmtDelete->bind_param("i", $sportID);
    $stmtDelete->execute();

    if ($stmtDelete->affected_rows > 0) {
        $conn->commit(); 
        echo json_encode([
            'success' => true,
            'message' => 'Xóa môn thể thao thành công'
        ]);
    } else {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'message' => 'Môn thể thao không tồn tại để xóa'
        ]);
    }
    $stmtDelete->close();

} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi hệ thống khi xóa: ' . $conn->error
    ]);
}

$conn->close();
?>
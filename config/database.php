<?php

/**
 * Tạo kết nối MySQL từ cấu hình môi trường.
 * Giữ biến $conn và định dạng lỗi JSON để tương thích các file hiện có.
 */

require_once __DIR__ . '/environment.php';

$host = clubsEnv('DB_HOST', 'localhost');
$port = filter_var(clubsEnv('DB_PORT', '3306'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);
$database = clubsEnv('DB_NAME', 'clubs-system');
$username = clubsEnv('DB_USER');
$password = clubsEnv('DB_PASSWORD', '');

try {
    if ($host === '' || $database === '' || $username === null || $username === '' || $port === false) {
        throw new RuntimeException('Invalid database configuration');
    }

    $conn = new mysqli($host, $username, $password, $database, $port);

    if ($conn->connect_error || !$conn->set_charset('utf8mb4')) {
        throw new RuntimeException('Database connection failed');
    }
} catch (Throwable $exception) {
    // Không gửi chi tiết kết nối hoặc thông tin xác thực về client.
    error_log('Clubs System: database connection failed.');
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed',
    ]);
    exit;
}

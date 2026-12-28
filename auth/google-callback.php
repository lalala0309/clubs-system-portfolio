<?php

// Xử lý phản hồi Google OAuth, xác định tài khoản và tạo phiên đăng nhập.

session_start();

require_once '../vendor/autoload.php';
require_once '../config/database.php';

$config = require '../config/google.php';

// ===============================
// Cấu hình Google Client
// ===============================
$client = new Google_Client();
$client->setClientId($config['client_id']);
$client->setClientSecret($config['client_secret']);
$client->setRedirectUri($config['redirect_uri']);
$client->addScope('email');
$client->addScope('profile');
$client->setPrompt('select_account');

// Nếu không có code trả về
if (!isset($_GET['code'])) {
    header("Location: ../public/login.php");
    exit;
}

// ===============================
// Lấy Access Token
// ===============================
$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

if (isset($token['error'])) {
    die("Google authentication failed...");
}

$client->setAccessToken($token);

// ===============================
// Lấy thông tin user từ Google
// ===============================
$oauth = new Google_Service_Oauth2($client);
$userInfo = $oauth->userinfo->get();

$_SESSION['google_json'] = $userInfo->toSimpleObject();

$email = $userInfo->email;
$given_name = $userInfo->givenName;
$family_name = $userInfo->familyName;
$full_name = trim($family_name . ' ' . $given_name);
$google_id = $userInfo->id;
$avatar = !empty($userInfo->picture) ? $userInfo->picture . '?sz=200' : null;

// ===============================
// Kiểm tra domain hợp lệ
// ===============================
$allowedDomains = [
    'gmail.com',
    'student.ctu.edu.vn',
    'ctump.edu.vn',
    'student.ctump.edu.vn'
];

$emailDomain = substr(strrchr($email, "@"), 1);

if (!in_array($emailDomain, $allowedDomains)) {
    die("Email không được phép đăng nhập hệ thống");
}

// ===============================
// Kiểm tra user tồn tại
// ===============================
$stmt = $conn->prepare("
    SELECT u.userID, u.status, r.role_name
    FROM users u
    JOIN roles r ON u.roleID = r.roleID
    WHERE u.email = ?
    LIMIT 1
");

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

// ===============================
// User chưa tồn tại sẽ tạo mới
// ===============================
if ($result->num_rows === 0) {

    $roleID = 3; // MEMBER
    $role = 'MEMBER';

    // Phân loại user theo domain
    if ($emailDomain === 'student.ctu.edu.vn') {
        $user_type = 'STAFF';
        $student_code = null;
    } else {
        $user_type = 'STUDENT';
        $student_code = strstr($email, '@', true);
    }

    $insert = $conn->prepare("
        INSERT INTO users (
            email,
            full_name,
            google_id,
            roleID,
            avatar_url,
            student_code,
            user_type
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $insert->bind_param(
        "sssisss",
        $email,
        $full_name,
        $google_id,
        $roleID,
        $avatar,
        $student_code,
        $user_type
    );

    $insert->execute();

    $userID = $conn->insert_id;
}

// ===============================
// User đã tồn tại
// ===============================
else {

    $user = $result->fetch_assoc();

    if ($user['status'] == 0) {
        die("Tài khoản đã bị khóa");
    }

    $userID = $user['userID'];
    $role = $user['role_name'];

    // Chỉ update thông tin Google
    $update = $conn->prepare("
        UPDATE users
        SET avatar_url = ?, full_name = ?, google_id = ?
        WHERE userID = ?
    ");

    $update->bind_param(
        "sssi",
        $avatar,
        $full_name,
        $google_id,
        $userID
    );

    $update->execute();
}

// ===============================
// Lưu session
// ===============================
$_SESSION['userID'] = $userID;
$_SESSION['email'] = $email;
$_SESSION['role'] = $role;
$_SESSION['avatar'] = $avatar;
$_SESSION['full_name'] = $full_name;

// ===============================
// Redirect
// ===============================
if ($role === 'ADMIN' || $role === 'MANAGER') {
    header("Location: ../manager/home.php");
} else {
    header("Location: ../member/home.php");
}

exit;
?>
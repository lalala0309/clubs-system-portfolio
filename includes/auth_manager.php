<?php

// Kiểm tra phiên đăng nhập và vai trò quản lý hoặc quản trị.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['userID'])) {
    header("Location: ../public/login.php");
    exit;
}

/* ==============================
 Chỉ admin và manager mới được vào
================================= */
$role = $_SESSION['role'] ?? null;

if ($role !== 'ADMIN' && $role !== 'MANAGER') {
    header("Location: ../member/home.php");
    exit;
}
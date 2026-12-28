<?php

/**
 * Nạp cấu hình môi trường chung cho database, email và Google OAuth.
 * Tệp .env là cấu hình riêng của máy hoặc server, không lưu trong Git.
 */

require_once __DIR__ . '/../vendor/autoload.php';

// safeLoad() cho phép môi trường triển khai truyền biến trực tiếp, không cần file .env.
\Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

/**
 * Đọc biến đã nạp hoặc biến được cung cấp trực tiếp bởi môi trường chạy.
 */
function clubsEnv(string $name, ?string $default = null): ?string
{
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

    return $value === false || $value === null ? $default : (string) $value;
}

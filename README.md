# Clubs System

Hệ thống quản lý câu lạc bộ và đặt sân thể thao, phát triển trong quá trình thực tập tại Trường Đại học Y Dược Cần Thơ.

## Chức năng

- Đăng nhập bằng Google, phân quyền quản trị viên, quản lý và thành viên.
- Quản lý câu lạc bộ, môn thể thao, thành viên và yêu cầu tham gia.
- Theo dõi đóng, gia hạn và lịch sử hội phí câu lạc bộ.
- Quản lý sân thể thao, sơ đồ sân, thời gian hoạt động và khung giờ bị khóa.
- Đặt sân, hủy đặt sân, xử lý ưu tiên và xem lịch sân công khai.
- Gửi thông báo qua email trong các luồng đã tích hợp SMTP.

## Công nghệ

PHP, MySQL (MySQLi), HTML, CSS, JavaScript, Tailwind CSS, Bootstrap Icons, Chart.js, Composer, Google OAuth và PHPMailer.

## Cài đặt nhanh

1. Đặt thư mục `clubs-system` trong document root của Apache/PHP.
2. Chạy `composer install`.
3. Sao chép `.env.example` thành `.env` và điền cấu hình riêng.
4. Sao chép `config/google.example.php` thành `config/google.php`, nếu chưa có.
5. Tạo cơ sở dữ liệu trống và import `clubs-system.sql`.
6. Truy cập `http://localhost/clubs-system/`.

Xem [hướng dẫn cài đặt đầy đủ](docs/INSTALLATION.md) trước khi chạy. **Không import SQL cài đặt mới vào database đang sử dụng.** Nếu cập nhật từ bản trước, xem [hướng dẫn cập nhật](docs/CLEANUP.md).

## Tài liệu

| Tài liệu | Nội dung |
| --- | --- |
| [INSTALLATION.md](docs/INSTALLATION.md) | Yêu cầu môi trường, MySQL, Google OAuth, SMTP và kiểm tra cài đặt |
| [SYSTEM_DESCRIPTION.md](docs/SYSTEM_DESCRIPTION.md) | Tổng quan hệ thống và các nhóm chức năng |
| [DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md) | Cấu trúc 10 bảng và các quan hệ |
| [USER_GUIDE.md](docs/USER_GUIDE.md) | Hướng dẫn sử dụng theo vai trò |
| [SOURCE_STRUCTURE.md](docs/SOURCE_STRUCTURE.md) | Cấu trúc mã nguồn và quy ước bảo trì |
| [CLEANUP.md](docs/CLEANUP.md) | Nội dung dọn dẹp, lưu ý bảo mật và cập nhật bản cũ |

## Lưu ý

Bản mã nguồn này phục vụ phát triển và giới thiệu dự án. Không chứa dữ liệu thật trong SQL cài đặt, không chứa tệp cấu hình môi trường thật. Cần rà soát đầy đủ phân quyền, dữ liệu công khai và cấu hình bảo mật trước khi triển khai công khai. Xem [LICENSE](LICENSE) về quyền sử dụng.

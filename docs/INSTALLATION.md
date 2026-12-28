# Hướng dẫn cài đặt

## 1. Môi trường

- Apache 2.4 và PHP từ 8.1 trở lên (chọn phiên bản tương thích với dependency trong Composer lock).
- MySQL 8.x hoặc hệ quản trị tương thích cú pháp SQL của dự án.
- Composer 2, có các PHP extension cần thiết, bao gồm mysqli, openssl, curl, mbstring, json và fileinfo; Composer sẽ báo các extension còn thiếu.
- Node.js/npm chỉ cần khi làm việc với dependency frontend. Các asset CSS/JS dùng trực tiếp hiện đã có trong mã nguồn, một số thư viện được tải từ CDN.

Ví dụ với XAMPP trên Windows: đặt project ở `C:\xampp\htdocs\clubs-system`, khởi động Apache và MySQL. Giữ tên thư mục URL `clubs-system` vì một số đường dẫn trong source hiện sử dụng tiền tố này.

## 2. Cài thư viện PHP

Mở terminal tại thư mục dự án:

```powershell
composer install
composer check-platform-reqs
```

Không commit thư mục `vendor/`. Nếu cần cài dependency frontend để phát triển, chạy `npm ci`. Dự án hiện không định nghĩa script build/test npm; không bắt buộc chạy npm để sử dụng các asset đã lưu.

## 3. Cấu hình biến môi trường

Trên PowerShell:

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path config/google.php)) {
    Copy-Item config/google.example.php config/google.php
}
```

Trên Linux/macOS, nếu các file tương ứng chưa tồn tại:

```bash
[ -f .env ] || cp .env.example .env
[ -f config/google.php ] || cp config/google.example.php config/google.php
```

Chỉnh sửa `.env` trên máy của bạn, không đưa file thật lên GitHub.

| Biến | Ý nghĩa |
| --- | --- |
| DB_HOST, DB_PORT | Máy chủ và cổng MySQL (mặc định localhost, 3306) |
| DB_NAME | Tên cơ sở dữ liệu |
| DB_USER, DB_PASSWORD | Tài khoản có quyền phù hợp trên cơ sở dữ liệu |
| GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET | Thông tin OAuth do Google cung cấp |
| GOOGLE_REDIRECT_URI | URL callback khớp chính xác với Google Cloud Console |
| MAIL_HOST, MAIL_PORT | Máy chủ SMTP và cổng STARTTLS |
| MAIL_USERNAME, MAIL_PASSWORD | Tài khoản và mật khẩu ứng dụng hoặc thông tin xác thực SMTP |
| MAIL_FROM_NAME | Tên người gửi hiển thị |

Không sử dụng tài khoản quản trị MySQL trên server công khai. Không ghi bí mật vào code, tài liệu, ảnh chụp hoặc commit. Nếu mật khẩu có ký tự đặc biệt, đặt giá trị trong dấu nháy theo cú pháp dotenv.

## 4. Cơ sở dữ liệu

Chỉ áp dụng bước này khi cài đặt mới. Tạo database trống bằng MySQL Workbench/phpMyAdmin hoặc SQL:

```sql
CREATE DATABASE `clubs-system`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

Chọn database mới rồi import file `clubs-system.sql`. File chỉ chứa schema và ba vai trò; không có tài khoản, lịch đặt sân hay dữ liệu sinh viên thật.

Kiểm tra 10 bảng và ba vai trò:

```sql
SHOW TABLES;
SELECT roleID, role_name FROM roles ORDER BY roleID;
SHOW COLUMNS FROM grounds LIKE 'active';
```

Nếu đã có database đang vận hành, bỏ qua bước import. Sao lưu riêng và đối chiếu schema trước khi thay đổi cấu trúc. Không xóa hoặc thay thế database thực tế.

## 5. Google OAuth

- Tạo thông tin OAuth client loại Web application trong Google Cloud Console theo chính sách của tổ chức.
- Thêm authorized redirect URI phù hợp với môi trường, ví dụ `http://localhost/clubs-system/auth/google-callback.php`.
- Điền cùng URI, client ID và client secret vào `.env`.
- Bản mẫu `config/google.example.php` đọc các biến này; file `config/google.php` thật được Git ignore.
- Luồng callback hiện có kiểm tra tên miền email được cho phép; dùng tài khoản thử nghiệm thuộc danh sách phù hợp trong `auth/google-callback.php`. Danh sách và cách phân loại tài khoản không thay đổi trong đợt dọn dẹp này.
- Nếu môi trường hiện có đã có `config/google.php`, giữ nguyên file đó; chỉ chuyển sang mẫu mới khi đã chuẩn bị đủ biến OAuth.

Tài khoản mới mặc định là MEMBER. Với **database thử nghiệm mới và quyền quản trị hợp lệ**, sau khi đăng nhập thành công, người quản trị DB có thể cấp quyền ADMIN cho đúng tài khoản thử nghiệm:

```sql
UPDATE users
SET roleID = 1
WHERE email = 'your-test-admin@example.com';
```

Thay địa chỉ minh họa bằng tài khoản thử nghiệm của bạn. Đăng xuất và đăng nhập lại để làm mới session. Không dùng thao tác này để cấp quyền trên hệ thống đang vận hành nếu không được phép.

## 6. SMTP

Nhập thông tin máy chủ và tài khoản SMTP của bạn. Dự án dùng PHPMailer với STARTTLS; mặc định cổng 587. Nếu nhà cung cấp yêu cầu app password, tạo app password riêng và lưu vào `MAIL_PASSWORD`. Không dùng lại mật khẩu từng xuất hiện trong source công khai.

## 7. Chạy và kiểm tra

1. Truy cập `http://localhost/clubs-system/`: trang lịch công khai.
2. Mở `http://localhost/clubs-system/public/login.php`: trang đăng nhập.
3. Thử đăng nhập tài khoản hợp lệ rồi đăng xuất.
4. Trên database thử nghiệm: tạo môn, câu lạc bộ và sân; kiểm tra duyệt thành viên, đặt/hủy sân, khóa/mở lịch và gửi email nếu đã cấu hình.
5. Kiểm tra log Apache/PHP khi gặp lỗi. Không bật hiển thị lỗi chi tiết trên production.

Tệp `.htaccess` đi kèm dành cho Apache 2.4. Cần Apache cho phép override tương ứng và nên bật mod_rewrite. Kiểm tra trực tiếp rằng các URL `/.env`, `/clubs-system.sql` và `/.git/config` bên dưới đường dẫn dự án **không truy cập được qua HTTP** (403/404); nếu chưa bị chặn, dừng triển khai và sửa cấu hình máy chủ. Nginx và PHP built-in server không thực thi `.htaccess`: cần quy tắc bảo vệ riêng, không mở code chứa cấu hình bí mật ra Internet. Ưu tiên cấp biến môi trường từ server và không đặt bí mật trong vùng truy cập công khai.

Các bước kiểm tra chức năng là checklist để người cài đặt thực hiện; bản dọn dẹp chưa chạy tích hợp PHP/MySQL.

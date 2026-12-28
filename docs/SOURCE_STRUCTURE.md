# Cấu trúc mã nguồn

```text
clubs-system/
├── admin/          # Quản trị tài khoản
├── area-map/       # Sơ đồ và vị trí sân
├── assets/         # CSS, JS, font, hình ảnh dùng trong giao diện
├── auth/           # Google OAuth và đăng xuất
├── booking/        # Lịch, đặt sân, cấu hình sân
├── clubs/          # Tra cứu và đăng ký câu lạc bộ
├── config/         # Kết nối DB, môi trường, OAuth, mail
├── includes/       # Thành phần dùng chung, phiên và quyền
├── manager/        # Trang quản lý, hội phí, tài khoản
├── manager_sport/  # Thao tác CLB, môn và thành viên
├── member/         # Khu vực thành viên
├── public/         # Lịch công khai và đăng nhập
├── users/          # Hồ sơ người dùng
├── docs/           # Tài liệu dự án
├── .env.example    # Biến cấu hình mẫu
├── .gitignore      # Loại trừ bí mật, dependency, file tạm
├── .editorconfig   # Quy ước định dạng khi chỉnh sửa
├── .htaccess       # Quy tắc hạn chế tải file riêng trên Apache
├── clubs-system.sql
├── composer.json / composer.lock
├── package.json / package-lock.json
└── index.php
```

## Quy ước bảo trì

- Sử dụng UTF-8, 4 dấu cách cho PHP/JS/CSS, 2 dấu cách cho JSON/lock; không tự động format thư viện vendor hoặc CSS đã biên dịch.
- Chú thích đầu file PHP mô tả trách nhiệm của file. Chú thích nghiệp vụ cần giải thích quy tắc hoặc lý do, không lặp lại từng câu lệnh.
- Giữ tên file, endpoint và đường dẫn hiện tại để tránh ảnh hưởng giao diện.
- Dùng `config/environment.php` để đọc biến cấu hình. Không nhúng credential mới vào code hoặc comment.
- Giữ Composer/npm lockfile để tái lập dependency.
- Không lưu log, bản sao database thật, file nén của asset đã có hoặc cấu hình máy cá nhân trong Git.
- Thay đổi từng phần, kiểm tra chức năng liên quan trước khi commit.

Trong đợt này không áp dụng formatter hàng loạt cho file PHP/HTML trộn lẫn, không sửa thư viện bên thứ ba, không đổi quy tắc nghiệp vụ.

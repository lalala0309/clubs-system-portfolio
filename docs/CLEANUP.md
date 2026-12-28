# Bản dọn dẹp repository

Nguồn tham chiếu: nhánh main của lalala0309/clubs-system, commit 7b8ed3f5cfbae4fe73e45bfc6b373e4c1bcf1c62.

## Thay đổi

- Thêm README và 6 tài liệu về cài đặt, chức năng, database, sử dụng, cấu trúc, cập nhật.
- Thêm .env.example, .editorconfig, .htaccess; cập nhật .gitignore.
- Chuyển thông tin kết nối MySQL sang biến môi trường và dùng chung loader dotenv cho mail; cung cấp Google OAuth config mẫu. Không thay đổi các file OAuth sử dụng config/google.php.
- Xóa hai đoạn SMTP cũ đã comment có chứa thông tin xác thực, bỏ một dòng console.log debug ở sơ đồ.
- Dùng SQL schema-only và seed ba role thay cho dump chứa dữ liệu thật; bổ sung cột grounds.active cho cài đặt mới.
- Thêm chú thích mục đích ở đầu 76 file PHP, giữ nguyên câu lệnh thực thi trong các file đó ngoại trừ hai file có đoạn SMTP comment bị xóa. Không đổi giao diện hay kiến trúc.
- Làm sạch metadata npm mặc định (entry point không tồn tại, script test giả); đặt package private và license UNLICENSED phù hợp với LICENSE hiện có, giữ các phiên bản dependency.
- Xóa 6 file không dùng hoặc trùng lặp:
  - clubs-system (5).sql
  - clubs-system (6).sql
  - assets/images/courts.rar
  - assets/css/header.css
  - assets/css/style.css
  - assets/js/app.js

Giữ CSS đã biên dịch, Chart.js và các font/hình ảnh đang được dùng. Không xóa lịch sử Git, không đụng database đang vận hành.

## Cập nhật project đã có

1. Sao lưu project và database riêng tư. Giữ nguyên thư mục .git, .env, config/google.php và dữ liệu đang vận hành.
2. Kiểm tra trạng thái working tree; lưu hoặc commit thay đổi đang làm. Tạo nhánh riêng tại repo:

```powershell
git status
git switch -c cleanup/portfolio
```

3. Giải nén bản cleaned source vào thư mục tạm. So sánh rồi chép nội dung vào thư mục repo đang có, bao gồm dotfiles mới; tuyệt đối không xóa .git hay cấu hình riêng. Xóa thủ công đúng 6 file cũ liệt kê ở trên sau khi đã sao lưu; chép đè không tự xóa file cũ.
4. Bổ sung DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD vào .env bằng cấu hình máy hiện tại. Không ghi đè các khóa mail hoặc OAuth đang dùng. Nếu chưa có .env, sao chép từ mẫu. Không thay thế config/google.php thật nếu đã cấu hình.
5. Chạy composer install và kiểm tra các chức năng trên môi trường thử nghiệm. **Không import clubs-system.sql vào database cũ**. File SQL mới phục vụ người cài đặt mới.
6. Rà soát file thay đổi và file sẽ được commit:

```powershell
git status
git diff --stat
git diff --check
git check-ignore .env config/google.php
git add -A
git diff --cached --stat
git status
```

7. Chỉ khi đã review và test, commit và push nhánh mới:

```powershell
git commit -m "docs: clean up repository and environment configuration"
git push -u origin cleanup/portfolio
```

Không sử dụng force push. Merge sau khi đã tự xác nhận các thay đổi.

## Bảo mật và giới hạn

- Việc lấy credential và dữ liệu thật ra khỏi phiên bản mới không xóa chúng khỏi commit cũ, bản fork hoặc bản sao đã tải. Hãy thu hồi/đổi ngay mật khẩu SMTP từng xuất hiện trong source, kiểm tra các bí mật liên quan, và xử lý lịch sử Git riêng nếu được phép. Không công khai dữ liệu cá nhân hoặc file backup.
- Gitignore chỉ ngăn theo dõi file chưa được track; không tự bỏ theo dõi file đã commit. Dùng git ls-files để xác nhận .env và config/google.php không được track.
- Trước khi public server thật, xác minh .htaccess/quy tắc web server bảo vệ file cấu hình và SQL. Rà soát phân quyền từng endpoint, CSRF, dữ liệu định danh xuất hiện trong lịch công khai và các tình huống request không hợp lệ; chưa xử lý các phần này vì ngoài phạm vi dọn repository.
- Kiểm thử tĩnh được thực hiện; chưa chạy PHP lint, chưa cài Composer, chưa import MySQL và chưa test OAuth/SMTP hoặc luồng chức năng thực tế trong môi trường hiện tại.

# Tổng quan hệ thống

Clubs System hỗ trợ quản lý hoạt động câu lạc bộ và cơ sở vật chất thể thao.

## Vai trò

| Vai trò | Nhóm chức năng |
| --- | --- |
| ADMIN | Quản lý tài khoản, thay đổi vai trò và sử dụng các màn hình quản lý |
| MANAGER | Quản lý câu lạc bộ/môn thể thao, thành viên, hội phí và sân |
| MEMBER | Xem, đăng ký câu lạc bộ, sử dụng chức năng đặt sân và hồ sơ |
| Khách | Xem lịch sân công khai, mở trang đăng nhập |

Bảng mô tả chức năng dự kiến của các màn hình, không phải chứng nhận tất cả API đã được kiểm tra phân quyền.

## Luồng chức năng

1. **Đăng nhập**: Google OAuth → nhận thông tin tài khoản → xác định vai trò → tạo session → điều hướng.
2. **Câu lạc bộ**: người dùng gửi yêu cầu tham gia → quản lý duyệt hoặc từ chối → cập nhật thành viên.
3. **Hội phí**: quản lý ghi nhận đóng phí/gia hạn → lưu thời hạn và lịch sử thao tác.
4. **Đặt sân**: thành viên chọn môn, sân và khung giờ → xử lý theo giới hạn, trạng thái và ưu tiên hiện có → lưu lịch.
5. **Quản lý sân**: cập nhật sân, sơ đồ, thời gian hoạt động, khóa/mở khung giờ và xử lý lịch đặt.
6. **Lịch công khai**: giao diện tra cứu lịch theo dữ liệu lịch sân hiện có.

## Cách tổ chức

Ứng dụng PHP có các trang render HTML và các endpoint PHP riêng theo chức năng. JavaScript gọi endpoint để đọc, cập nhật dữ liệu. MySQLi kết nối MySQL; phiên PHP lưu trạng thái đăng nhập. Các thư viện Composer hỗ trợ OAuth, đọc môi trường và SMTP.

Đợt làm sạch chỉ cải thiện repository, tài liệu, cấu hình và dữ liệu khởi tạo; không chuyển sang framework khác, không tách lại lớp, không viết lại giao diện hoặc nghiệp vụ.

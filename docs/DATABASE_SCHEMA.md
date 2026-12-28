# Cấu trúc cơ sở dữ liệu

Nguồn schema cài đặt mới: [clubs-system.sql](../clubs-system.sql).

## Các bảng

| Bảng | Dữ liệu |
| --- | --- |
| roles | Vai trò tài khoản |
| users | Hồ sơ tài khoản, email, Google ID, loại người dùng |
| clubs | Tên, ngày thành lập và hội phí câu lạc bộ |
| sports | Môn thể thao, loại môn, giới hạn đặt sân |
| club_members | Quan hệ thành viên–câu lạc bộ, trạng thái duyệt, ngày hội phí |
| club_sports | Quan hệ câu lạc bộ–môn thể thao |
| grounds | Sân, môn thể thao, vị trí sơ đồ, công suất, giờ hoạt động |
| bookings | Lịch đặt sân, khung giờ, trạng thái và ưu tiên |
| ground_locks | Khung giờ sân bị khóa |
| fee_history | Lịch sử ghi nhận đóng phí hoặc gia hạn |

## Các quan hệ

- `roles.roleID` ← `users.roleID`.
- `users.userID` và `clubs.clubID` ← `club_members`.
- `clubs.clubID` và `sports.sportID` ← `club_sports`.
- `sports.sportID` ← `grounds.sportID`.
- `grounds.groundID` và `users.userID` ← `bookings`.
- `fee_history` liên kết câu lạc bộ, thành viên và người thực hiện.
- `ground_locks.groundID` tham chiếu sân về mặt nghiệp vụ; schema gốc không khai báo foreign key cho quan hệ này.

## Dữ liệu khởi tạo

- 1 = ADMIN
- 2 = MANAGER
- 3 = MEMBER

ID cố định vì mã nguồn đăng nhập đang sử dụng trực tiếp các giá trị này. Không thay đổi ba ID tùy ý. Trong `club_members`, 0 là đang chờ, 1 là đã duyệt; lịch `bookings` có trạng thái approved hoặc cancelled.

## Lưu ý về bản SQL đã làm sạch

Schema giữ nguyên các định nghĩa, khóa và chỉ mục của bản dump chính, trừ việc bổ sung `grounds.active` kiểu tinyint, mặc định 1, để tương ứng các truy vấn hiện có. Schema không sao chép bản ghi vận hành và không tạo người dùng mẫu. Đối chiếu với database thực tế trước khi cập nhật; không coi file này là migration cho dữ liệu cũ.

Sau khi import vào database trống, tạo dữ liệu thử nghiệm bằng giao diện. Không dùng dữ liệu sinh viên hoặc thông tin cá nhân thật làm dữ liệu demo công khai.

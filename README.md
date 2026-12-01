# Ngon Mỗi Ngày — Website đặt đồ ăn online

Đồ án Phần mềm Web, lớp TH29.13. Website xây dựng bằng PHP, MySQL/MariaDB, Bootstrap và JavaScript. Khách có thể xem thực đơn, đặt món và theo dõi đơn. Trang quản trị hỗ trợ quản lý món ăn, đơn hàng, voucher, banner và thống kê.

## Chức năng chính

- Xem trang chủ, tìm món, mở chi tiết món và lọc danh mục theo **Còn hàng** hoặc **Đang giảm giá**.
- Chọn số lượng trên trang chi tiết, xem giá bán và tạm tính, thêm món vào giỏ.
- Kiểm tra lại giá, tình trạng còn hàng và mã giảm giá trước khi chốt đơn. Nếu giỏ thay đổi, khách cần xem lại và xác nhận.
- Đặt hàng theo phương thức COD hoặc chuyển khoản. Xem lịch sử và thời điểm ghi nhận từng bước xử lý.
- Dùng **Đặt lại các món còn bán** trên trang chi tiết đơn cũ. Giỏ dùng giá hiện tại và báo những món đã ngừng bán.
- Quản trị món, đơn hàng, mã giảm giá, banner và thống kê.

## Chạy trên XAMPP

1. Clone repo vào thư mục `htdocs/food_order`. Tên thư mục cần là `food_order` vì các đường dẫn trong giao diện dùng tiền tố này.
2. Bật Apache và MySQL trong XAMPP. Tạo một cơ sở dữ liệu mới tên `food_order_db` và import `database/food_order_db.sql` vào cơ sở dữ liệu vừa tạo.
3. Nếu cấu hình MySQL trên máy khác mặc định XAMPP, sửa thông tin kết nối trong `config/ketnoi.php`.
4. Mở [http://localhost/food_order/](http://localhost/food_order/). Đăng ký tài khoản để thử giỏ hàng, đặt món và xem lịch sử.

## Cấu trúc

| Thư mục | Nội dung |
| --- | --- |
| `admin/` | Quản lý món, đơn hàng, voucher, banner và thống kê |
| `auth/` | Đăng ký, đăng nhập và đăng xuất |
| `donhang/` | Giỏ hàng, xác nhận đơn, lịch sử và đặt lại |
| `assets/` | Ảnh, CSS và tài nguyên giao diện |
| `database/` | Tệp SQL phục vụ cài đặt trên máy |

## Gợi ý trình diễn

1. Mở danh mục và bật **Đang giảm giá**. Chọn một món rồi tăng số lượng để xem tạm tính.
2. Thêm món vào giỏ. Trong môi trường thử nghiệm, sửa giá từ trang quản trị rồi tải lại giỏ để xem thông báo cập nhật.
3. Đặt một đơn COD. Cập nhật các trạng thái trong tài khoản quản trị để xem tiến độ và thời điểm ghi nhận.
4. Mở chi tiết đơn đã đặt và bấm **Đặt lại các món còn bán**. Xem giá hiện tại và các món bị bỏ qua trong giỏ.

# AutoFleet — Hệ thống thuê xe tự hành

Website PHP chạy trực tiếp trên XAMPP, không cần cài thư viện bên ngoài. Mã nguồn được chia thành phần xử lý, giao diện theo trang, CSS và JavaScript. MySQL trong cơ sở dữ liệu `thue-xe-db` là nguồn lưu dữ liệu chính; các bảng tài khoản, khách hàng, xe, đơn thuê và chi tiết thuê được đọc/ghi bằng PDO.

## Cấu trúc dự án

```text
thue-xe/
├── index.php                  # Điểm vào ứng dụng
├── app/
│   ├── bootstrap.php          # Xử lý đăng nhập, đặt xe và truy vấn MySQL
│   └── .htaccess              # Chặn truy cập trực tiếp
├── db.php                     # Kết nối PDO tới MySQL
├── scripts/
│   ├── migrate-json-to-mysql.php # Chuyển dữ liệu cũ sang MySQL một lần
│   └── migrate-rental-features.php # Tạo bảng thanh toán, đánh giá và bảo trì
├── views/
│   ├── auth.php               # Màn hình đăng nhập và đăng ký
│   ├── layout.php             # Khung giao diện sau đăng nhập
│   ├── pages/                 # Trang tổng quan, xe, đơn thuê, bảo trì, khách hàng, thống kê
│   └── partials/              # Menu, thanh đầu trang, thông báo, form đặt xe
├── assets/
│   ├── css/style.css          # Giao diện và responsive
│   └── js/app.js              # Tương tác phía trình duyệt
└── data/
    ├── store.json             # Dữ liệu nguồn cũ để chuyển đổi (nếu có)
    └── .htaccess              # Chặn truy cập trực tiếp
```

## Chạy trên XAMPP

1. Đặt thư mục dự án trong `xampp/htdocs/thue-xe`.
2. Khởi động Apache và MySQL trong XAMPP Control Panel.
3. Tạo cơ sở dữ liệu `thue-xe-db` và các bảng theo cấu trúc hiện tại: `nguoi_dung`, `khach_hang`, `xe`, `don_thue`, `chi_tiet_thue`, `lich_su_trang_thai_xe`.
4. Cấu hình host, database, username và password trong `db.php` hoặc biến môi trường `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
5. Chạy `php scripts/migrate-json-to-mysql.php` tại thư mục dự án để nhập dữ liệu mẫu trong `data/store.json` vào MySQL. Lệnh có thể chạy lại an toàn; xe đã tồn tại được nhận diện bằng biển số nên không bị thêm trùng.
6. Chạy `php scripts/migrate-rental-features.php` để tạo bảng thanh toán, đánh giá và bảo trì; các đơn thuê cũ được thêm trạng thái chưa thanh toán mà không ghi đè dữ liệu hiện có.
7. Mở `http://localhost/thue-xe/` và đăng nhập bằng tài khoản quản trị đã chuyển. Khách hàng mới có thể tự đăng ký.

Website cần PHP có extension `pdo_mysql`. Đăng ký tài khoản mới tạo bản ghi trong cả `nguoi_dung` và `khach_hang`; đặt xe tạo bản ghi trong `don_thue` và `chi_tiet_thue` trong cùng một transaction. Lỗi MySQL được ghi vào PHP error log và website hiển thị thông báo lỗi thay vì báo thành công giả.

## Chức năng

- Đăng ký, đăng nhập và đăng xuất; mật khẩu được băm trước khi lưu.
- Tìm kiếm, lọc và xem thông tin xe; khách hàng có thể gửi yêu cầu đặt xe theo ngày.
- Quản trị viên thêm, sửa, xóa xe; cập nhật tình trạng xe và xem hồ sơ khách hàng.
- Quản lý đơn thuê: xác nhận, từ chối và xác nhận trả xe.
- Khách chọn tiền mặt hoặc chuyển khoản ngân hàng khi đặt xe, có thể đổi khi đơn chưa thanh toán; nhân viên hoặc quản lý xác nhận đã thu tiền.
- Sau khi đặt xe hoặc đổi phương thức thanh toán, khách được chuyển đến trang hướng dẫn tiền mặt hoặc chuyển khoản tương ứng; việc thanh toán chỉ được ghi nhận sau khi nhân viên xác nhận.
- Khách hàng đánh giá một lần cho mỗi đơn đã trả; nhân viên và quản lý xem đánh giá trong lịch sử thuê.
- Nhân viên và quản lý tạo hồ sơ bảo trì, ghi nhận chi phí và hoàn tất bảo trì; trạng thái xe và nhật ký trạng thái được cập nhật tự động.
- Khách hàng xem lịch sử thuê và trạng thái đơn của mình.
- Bảng tổng quan và thống kê số xe, lượt thuê, đơn chờ và doanh thu từ đơn đã trả.

Mã giao diện danh sách và form xe nằm ở `views/pages/vehicles.php`; xử lý đọc, thêm, sửa và lọc xe nằm ở `app/bootstrap.php`. Dữ liệu xe thực tế của website được lưu trong bảng MySQL `xe`; `data/store.json` là bộ dữ liệu mẫu để nhập. Mã xe hiển thị trên thẻ là ID của bản ghi trong bảng `xe`.

Đây là ứng dụng mẫu phục vụ chạy thử/local. Trước khi triển khai công khai, cần bổ sung cấu hình HTTPS, chính sách sao lưu, đổi thông tin quản trị mặc định và lựa chọn cơ sở dữ liệu phù hợp.


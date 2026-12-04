# AutoFleet – Hệ thống thuê xe tự hành và quản lý đội xe thông minh

 Thông tin liên hệ

- Sinh viên thực hiện: Phan Thanh Phúc
- Mã số sinh viên: 110123160
- Lớp: DA23TTD
- Trường: Đại học Trà Vinh
- Email: thanhphucphan54@gmail.com
- Điện thoại: 0702993182

 Cấu trúc repository

- `setup/`: Tài liệu cài đặt, cơ sở dữ liệu và dữ liệu mẫu.
- `src/`: Mã nguồn website AutoFleet và dữ liệu thử nghiệm.
- `progress-report/`: Các báo cáo tiến độ thực hiện đồ án hằng tuần.
- `thesis/`: Tài liệu báo cáo đồ án.
  - `doc/`: Báo cáo dạng Word.
  - `pdf/`: Báo cáo dạng PDF.
  - `html/`: Tài liệu dạng web.
  - `abs/`: Slide và tài liệu trình bày đồ án.
  - `refs/`: Tài liệu tham khảo.
- `soft/`: Phần mềm liên quan (nếu có).
- `docker/`: Tập tin triển khai Docker (nếu có).

**1. Giới thiệu**

AutoFleet là website hỗ trợ hoạt động thuê xe và quản lý đội xe, được xây dựng nhằm hỗ trợ khách hàng tìm kiếm, lựa chọn và đặt thuê phương tiện trực tuyến. Đồng thời, hệ thống cung cấp các chức năng quản lý phương tiện, khách hàng, đơn thuê, thanh toán và theo dõi lịch sử hoạt động.

Đồ án được thực hiện nhằm vận dụng kiến thức về lập trình web, cơ sở dữ liệu, thiết kế giao diện và xây dựng các chức năng quản lý trong thực tế.

**2. Mục tiêu**

- Xây dựng website hỗ trợ thuê xe trực tuyến.
- Hỗ trợ quản lý thông tin phương tiện và khách hàng.
- Quản lý quy trình đặt thuê, xác nhận và trả xe.
- Theo dõi trạng thái phương tiện và lịch sử thuê.
- Tích hợp chức năng thanh toán trực tuyến.
- Phân quyền sử dụng theo từng nhóm người dùng.

 **3. Công nghệ sử dụng**
- PHP: Xử lý nghiệp vụ phía máy chủ
- HTML: Xây dựng cấu trúc giao diện 
- CSS: Thiết kế và định dạng giao diện
- JavaScript: Xử lý tương tác người dùng
- XAMPP: Môi trường chạy website cục bộ
- phpMyAdmin: Quản lý cơ sở dữ liệu
- Visual Studio Code: Công cụ viết và chỉnh sửa mã nguồn

 **4. Các chức năng chính**
 
 **Khách hàng**
- Đăng ký và đăng nhập tài khoản.
- Xem thông tin và tìm kiếm phương tiện.
- Lọc xe theo các tiêu chí.
- Đặt thuê xe trực tuyến.
- Theo dõi trạng thái đơn thuê.
- Thực hiện thanh toán trực tuyến.
- Theo dõi lịch sử thuê và đánh giá sau chuyến đi.

 **Nhân viên**
- Xem thông tin tổng quan hoạt động.
- Xem danh sách phương tiện.
- Tiếp nhận và xử lý đơn thuê.
- Xác nhận hoặc từ chối yêu cầu thuê.
- Theo dõi và xử lý nghiệp vụ trả xe.
- Tra cứu thông tin khách hàng.
- Theo dõi lịch sử thuê và thông tin bảo trì xe.

 **Quản trị viên**
- Quản lý tổng quan hệ thống.
- Thêm, sửa và xóa thông tin phương tiện.
- Quản lý khách hàng.
- Quản lý và xử lý đơn thuê.
- Theo dõi lịch sử thuê xe.
- Quản lý thông tin bảo trì phương tiện.
- Theo dõi thống kê và doanh thu.
- Quản lý hoạt động của hệ thống theo quyền được cấp.

 **5. Trạng thái nghiệp vụ**

**Trạng thái phương tiện**
- Sẵn sàng.
- Đang thuê.
- Bảo trì.

**Trạng thái đơn thuê**
- Chờ xác nhận.
- Đã xác nhận.
- Đang thuê.
- Đã trả xe.
- Đã từ chối.

 **6. Cấu trúc cơ sở dữ liệu**
Cơ sở dữ liệu được sử dụng để lưu trữ và liên kết thông tin phục vụ các nghiệp vụ của hệ thống.

Một số bảng dữ liệu chính:
- `nguoi_dung`: Lưu thông tin tài khoản và người dùng 
- `khach_hang`: Lưu thông tin khách hàng 
- `xe` : Lưu thông tin phương tiện 
- `don_thue`: Lưu thông tin đơn thuê 
- `chi_tiet_thue`: Lưu thông tin chi tiết thuê xe 
- `lich_su_trang_thai_xe`: Theo dõi lịch sử trạng thái phương tiện 

Các bảng bổ sung về bảo trì, đánh giá và thanh toán được sử dụng theo cấu trúc cơ sở dữ liệu thực tế của phiên bản hệ thống.

 **7. Hướng dẫn cài đặt và chạy chương trình**

 **Bước 1. Chuẩn bị môi trường**

Cài đặt các công cụ:
- XAMPP.
- Visual Studio Code.
- Trình duyệt Google Chrome hoặc trình duyệt tương đương.

  **Bước 2. Tải mã nguồn**

Clone repository về máy tính:

```bash
git clone <URL_REPOSITORY>
```

Di chuyển thư mục dự án vào:

```text
C:\xampp\htdocs\
```

  **Bước 3. Khởi động XAMPP**

Mở XAMPP Control Panel và khởi động các dịch vụ cần thiết:
- Apache.
- MySQL.

  **Bước 4. Tạo cơ sở dữ liệu**

1. Truy cập `http://localhost/phpmyadmin`.
2. Tạo cơ sở dữ liệu theo tên được cấu hình trong mã nguồn.
3. Import tập tin SQL của dự án (nếu repository có cung cấp).
4. Kiểm tra lại thông tin kết nối cơ sở dữ liệu trong tập tin cấu hình PHP.

  **Bước 5. Chạy website**

Mở trình duyệt và truy cập:

```text
http://localhost/ten-thu-muc-du-an/
```

Thay `ten-thu-muc-du-an` bằng tên thư mục thực tế trong `htdocs`.

 **8. Giao diện hệ thống**

Website được xây dựng với giao diện riêng cho từng nhóm người dùng, giúp phân chia chức năng và hỗ trợ thao tác thuận tiện.

Các giao diện chính:
- Giao diện đăng ký và đăng nhập.
- Giao diện tổng quan khách hàng.
- Giao diện danh sách và tìm kiếm xe.
- Giao diện đặt thuê xe.
- Giao diện xử lý đơn thuê.
- Giao diện quản lý khách hàng.- Giao diện lịch sử thuê.
- Giao diện quản lý bảo trì xe.
- Giao diện quản trị hệ thống.

 **9. Phạm vi và hướng phát triển**

Hệ thống tập trung vào các nghiệp vụ thuê xe và quản lý đội xe trên nền tảng website. Các công nghệ điều khiển xe tự động, định vị GPS theo thời gian thực và thiết bị IoT trên phương tiện chưa nằm trong phạm vi triển khai hiện tại.

Trong tương lai, hệ thống có thể được phát triển thêm:
- Tích hợp GPS để theo dõi vị trí phương tiện.
- Kết nối thiết bị IoT để giám sát tình trạng xe.
- Nghiên cứu công nghệ điều khiển phương tiện tự động.
- Mở rộng chức năng thống kê và báo cáo.
- Nâng cao khả năng bảo mật và hiệu năng hệ thống.

 **10. Tác giả**

Đồ án tốt nghiệp: Hệ thống thuê xe tự hành và quản lý đội xe thông minh  
Tên hệ thống: AutoFleet  
Sinh viên thực hiện: Phan Thanh Phúc  
Lớp: DA23TTD  
Trường: Đại học Trà Vinh

*AutoFleet – Hệ thống hỗ trợ thuê xe và quản lý đội xe thông minh.*

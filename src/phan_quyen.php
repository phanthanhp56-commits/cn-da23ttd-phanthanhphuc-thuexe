
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra người dùng đã đăng nhập
function kiemTraDangNhap() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Kiểm tra vai trò người dùng
function kiemTraQuyen($vaiTroChoPhep) {
    kiemTraDangNhap();

    if (!in_array($_SESSION['vai_tro'], (array)$vaiTroChoPhep)) {
        http_response_code(403);
        exit("Bạn không có quyền truy cập chức năng này!");
    }
}

// Kiểm tra có phải quản lý không
function laQuanLy() {
    return isset($_SESSION['vai_tro'])
        && $_SESSION['vai_tro'] === 'quan_ly';
}

// Kiểm tra có phải nhân viên không
function laNhanVien() {
    return isset($_SESSION['vai_tro'])
        && $_SESSION['vai_tro'] === 'nhan_vien';
}

// Kiểm tra có phải khách hàng không
function laKhachHang() {
    return isset($_SESSION['vai_tro'])
        && $_SESSION['vai_tro'] === 'khach_hang';
}
?>

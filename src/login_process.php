
<?php
// Giả sử $user là tài khoản đã lấy từ MySQL
// và mật khẩu đã được kiểm tra bằng password_verify()

session_start();

session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['ho_ten'] = $user['ho_ten'];
$_SESSION['vai_tro'] = $user['vai_tro'];

// Chuyển trang theo vai trò
switch ($user['vai_tro']) {
    case 'quan_ly':
        header("Location: admin/index.php");
        break;

    case 'nhan_vien':
        header("Location: nhanvien/index.php");
        break;

    case 'khach_hang':
        header("Location: index.php");
        break;

    default:
        session_destroy();
        exit("Tài khoản chưa được phân quyền!");
}
exit;
?>

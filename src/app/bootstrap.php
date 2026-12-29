<?php
declare(strict_types=1);

session_start();

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function vehicleFuelType(string $vehicleType): string
{
    if (preg_match('/điện/iu', $vehicleType) === 1) {
        return 'electric';
    }
    if (preg_match('/xăng/iu', $vehicleType) === 1) {
        return 'gasoline';
    }
    return 'other';
}

function redirectTo(string $page = 'dashboard'): never
{
    header('Location: index.php?page=' . rawurlencode($page));
    exit;
}

function redirectToPayment(string $rentalId): never
{
    header('Location: index.php?page=payment&rental_id=' . rawurlencode($rentalId));
    exit;
}

function uploadVehicleImage(): ?string
{
    if (!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['image'];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Không thể tải ảnh xe lên.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Ảnh xe không được vượt quá 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mimeType])) {
        throw new RuntimeException('Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.');
    }

    $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'vehicles';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh xe.');
    }

    $filename = 'vehicle-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mimeType];
    $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Không thể lưu ảnh xe.');
    }

    return 'assets/uploads/vehicles/' . $filename;
}

function deleteVehicleImage(?string $imagePath): void
{
    if ($imagePath === null || $imagePath === '') {
        return;
    }
    $prefix = 'assets/uploads/vehicles/';
    if (str_starts_with($imagePath, $prefix)) {
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}

function setFlash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function loadStore(PDO $conn): array
{
    $users = [];
    foreach ($conn->query('SELECT id, ho_ten, email, so_dien_thoai, mat_khau, vai_tro, ngay_tao FROM nguoi_dung') as $row) {
        $users[] = [
            'id' => (string) $row['id'],
            'name' => $row['ho_ten'],
            'email' => $row['email'],
            'phone' => $row['so_dien_thoai'] ?? '',
            'password' => $row['mat_khau'],
            'role' => match ($row['vai_tro']) {
                    'khach_hang' => 'customer',
                    'nhan_vien'  => 'staff',
                    'quan_ly'    => 'admin',
                    default      => 'unknown',
            },
            'created_at' => $row['ngay_tao'],
        ];
    }

    $vehicles = [];
    foreach ($conn->query('SELECT id, ten_xe, hang_xe, loai_xe, bien_so, so_cho, gia_thue, trang_thai, mo_ta, hinh_anh FROM xe') as $row) {
        $vehicles[] = [
            'id' => (string) $row['id'],
            'name' => $row['ten_xe'],
            'brand' => $row['hang_xe'] ?? '',
            'type' => $row['loai_xe'],
            'plate' => $row['bien_so'],
            'seats' => (int) $row['so_cho'],
            'price' => (int) $row['gia_thue'],
            'status' => ['san_sang' => 'available', 'dang_thue' => 'rented', 'bao_tri' => 'maintenance'][$row['trang_thai']] ?? 'maintenance',
            'description' => $row['mo_ta'] ?? '',
            'image' => $row['hinh_anh'] ?? '',
        ];
    }

    $rentalStatusMap = [
        'cho_xac_nhan' => 'pending',
        'da_xac_nhan' => 'confirmed',
        'dang_thue' => 'confirmed',
        'da_tra' => 'returned',
        'da_huy' => 'rejected',
    ];
    $rentals = [];
    $rentalStatement = $conn->query(
        'SELECT d.id, d.ma_don, c.nguoi_dung_id AS user_id, ct.xe_id AS vehicle_id,
                d.ngay_thue, d.ngay_tra_du_kien, d.ngay_tra_thuc_te, d.tong_tien,
                d.trang_thai, d.ngay_dat, ct.so_ngay
         FROM don_thue d
         INNER JOIN khach_hang c ON c.id = d.khach_hang_id
         INNER JOIN chi_tiet_thue ct ON ct.don_thue_id = d.id
         ORDER BY d.id'
    );
    foreach ($rentalStatement as $row) {
        $rentals[] = [
            'id' => (string) $row['id'],
            'code' => $row['ma_don'],
            'user_id' => (string) $row['user_id'],
            'vehicle_id' => (string) $row['vehicle_id'],
            'start_date' => substr($row['ngay_thue'], 0, 10),
            'end_date' => substr($row['ngay_tra_du_kien'], 0, 10),
            'days' => (int) $row['so_ngay'],
            'total' => (int) $row['tong_tien'],
            'status' => $rentalStatusMap[$row['trang_thai']] ?? 'pending',
            'created_at' => $row['ngay_dat'],
            'completed_at' => $row['ngay_tra_thuc_te'],
        ];
    }

    return ['users' => $users, 'vehicles' => $vehicles, 'rentals' => $rentals];
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function currentUser(array $store): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    foreach ($store['users'] as $user) {
        if ($user['id'] === $userId) {
            return $user;
        }
    }
    return null;
}

function requireAdmin(?array $user): void
{
    if (!$user || $user['role'] !== 'admin') {
        setFlash('Bạn không có quyền thực hiện chức năng này.', 'error');
        redirectTo('dashboard');
    }
}

function rentalOverlaps(array $store, string $vehicleId, string $start, string $end, ?string $ignoreId = null): bool
{
    foreach ($store['rentals'] as $rental) {
        if ($rental['vehicle_id'] !== $vehicleId || $rental['id'] === $ignoreId || in_array($rental['status'], ['rejected', 'returned'], true)) {
            continue;
        }
        if ($start <= $rental['end_date'] && $end >= $rental['start_date']) {
            return true;
        }
    }
    return false;
}

$store = loadStore($conn);
$user = currentUser($store);
$page = (string) ($_GET['page'] ?? 'dashboard');
$allowedPages = ['dashboard', 'vehicles', 'rentals', 'customers', 'history', 'payment', 'stats', 'maintenance'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], $submittedToken)) {
        setFlash('Phiên làm việc không hợp lệ. Vui lòng thử lại.', 'error');
        redirectTo($page);
    }

    $action = (string) ($_POST['action'] ?? '');
    $returnPage = (string) ($_POST['return_page'] ?? 'dashboard');
    if (!in_array($returnPage, $allowedPages, true)) {
        $returnPage = 'dashboard';
    }

    switch ($action) {
        case 'register':
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $emailExists = false;
            foreach ($store['users'] as $account) {
                if (strcasecmp($account['email'], $email) === 0) {
                    $emailExists = true;
                    break;
                }
            }
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $emailExists) {
                setFlash($emailExists ? 'Email này đã được sử dụng.' : 'Vui lòng nhập thông tin hợp lệ và mật khẩu có ít nhất 6 ký tự.', 'error');
                redirectTo('dashboard');
            }
            try {
                $conn->beginTransaction();
                $insertUser = $conn->prepare(
                    'INSERT INTO nguoi_dung (ho_ten, email, so_dien_thoai, mat_khau, vai_tro)
                     VALUES (:name, :email, :phone, :password, :role)'
                );
                $insertUser->execute([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => 'khach_hang',
                ]);
                $userId = (string) $conn->lastInsertId();
                $insertCustomer = $conn->prepare(
                    'INSERT INTO khach_hang (nguoi_dung_id, ho_ten, so_dien_thoai, email)
                     VALUES (:user_id, :name, :phone, :email)'
                );
                $insertCustomer->execute([
                    'user_id' => $userId,
                    'name' => $name,
                    'phone' => $phone !== '' ? $phone : null,
                    'email' => $email,
                ]);
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet customer registration failed: ' . $exception->getMessage());
                setFlash('Không thể lưu tài khoản vào MySQL. Email có thể đã được sử dụng.', 'error');
                redirectTo('dashboard');
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            setFlash('Tạo tài khoản thành công. Chào mừng bạn đến với AutoFleet!');
            redirectTo('vehicles');

        case 'login':
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $loginRole = (string) ($_POST['login_role'] ?? '');
          if (!in_array($loginRole, ['customer', 'staff', 'admin'], true)) {
                setFlash('Vui lòng chọn đúng khu vực đăng nhập.', 'error');
                redirectTo('dashboard');
            }
            $matchedUser = null;
            foreach ($store['users'] as $account) {
                if ($account['email'] === $email && $account['role'] === $loginRole && password_verify($password, $account['password'])) {
                    $matchedUser = $account;
                    break;
                }
            }
            if (!$matchedUser) {
                setFlash('Email, mật khẩu hoặc loại tài khoản chưa chính xác.', 'error');
                redirectTo('dashboard');
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = $matchedUser['id'];
            setFlash('Đăng nhập thành công. Xin chào ' . $matchedUser['name'] . '!');
            redirectTo('dashboard');

        case 'logout':
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            setFlash('Bạn đã đăng xuất.');
            redirectTo('dashboard');

        case 'book':
            if (!$user || $user['role'] !== 'customer') {
                setFlash('Vui lòng đăng nhập bằng tài khoản khách hàng để đặt xe.', 'error');
                redirectTo('dashboard');
            }
            $vehicleId = (string) ($_POST['vehicle_id'] ?? '');
            $paymentMethod = (string) ($_POST['payment_method'] ?? 'tien_mat');
            $start = (string) ($_POST['start_date'] ?? '');
            $end = (string) ($_POST['end_date'] ?? '');
            if (!in_array($paymentMethod, ['tien_mat', 'chuyen_khoan'], true)) {
                setFlash('Phương thức thanh toán không hợp lệ.', 'error');
                redirectTo('vehicles');
            }
            $vehicleIndex = null;
            foreach ($store['vehicles'] as $index => $vehicle) {
                if ($vehicle['id'] === $vehicleId) {
                    $vehicleIndex = $index;
                    break;
                }
            }
            $startDate = DateTime::createFromFormat('Y-m-d', $start);
            $endDate = DateTime::createFromFormat('Y-m-d', $end);
            if ($vehicleIndex === null || !ctype_digit($vehicleId) || !$startDate || !$endDate || $startDate->format('Y-m-d') !== $start || $endDate->format('Y-m-d') !== $end || $start < date('Y-m-d') || $end < $start) {
                setFlash('Thông tin xe hoặc ngày thuê không hợp lệ.', 'error');
                redirectTo($returnPage);
            }
            $vehicle = $store['vehicles'][$vehicleIndex];
            if ($vehicle['status'] !== 'available') {
                setFlash('Xe không khả dụng trong khoảng thời gian này. Vui lòng chọn xe hoặc ngày khác.', 'error');
                redirectTo($returnPage);
            }
            $days = (int) $startDate->diff($endDate)->days + 1;
            try {
                $conn->beginTransaction();
                $lockVehicle = $conn->prepare('SELECT trang_thai FROM xe WHERE id = :vehicle_id FOR UPDATE');
                $lockVehicle->execute(['vehicle_id' => $vehicleId]);
                $vehicleStatus = $lockVehicle->fetchColumn();
                if ($vehicleStatus !== 'san_sang') {
                    $conn->rollBack();
                    setFlash('Xe hiện không sẵn sàng để đặt.', 'error');
                    redirectTo($returnPage);
                }

                $overlapStatement = $conn->prepare(
                    "SELECT COUNT(*)
                     FROM don_thue d
                     INNER JOIN chi_tiet_thue ct ON ct.don_thue_id = d.id
                     WHERE ct.xe_id = :vehicle_id
                       AND d.trang_thai IN ('cho_xac_nhan', 'da_xac_nhan', 'dang_thue')
                       AND d.ngay_thue <= :end_date
                       AND d.ngay_tra_du_kien >= :start_date"
                );
                $overlapStatement->execute([
                    'vehicle_id' => $vehicleId,
                    'end_date' => $end . ' 23:59:59',
                    'start_date' => $start . ' 00:00:00',
                ]);
                if ((int) $overlapStatement->fetchColumn() > 0) {
                    $conn->rollBack();
                    setFlash('Xe đã có đơn thuê trong khoảng thời gian này. Vui lòng chọn ngày khác.', 'error');
                    redirectTo($returnPage);
                }

                $customerStatement = $conn->prepare('SELECT id FROM khach_hang WHERE nguoi_dung_id = :user_id');
                $customerStatement->execute(['user_id' => $user['id']]);
                $customerId = $customerStatement->fetchColumn();
                if ($customerId === false) {
                    throw new RuntimeException('Không tìm thấy hồ sơ khách hàng cho tài khoản đang đăng nhập.');
                }

                $total = $days * (int) $vehicle['price'];
                $insertRental = $conn->prepare(
                    "INSERT INTO don_thue (ma_don, khach_hang_id, ngay_thue, ngay_tra_du_kien, tong_tien, trang_thai)
                     VALUES (:code, :customer_id, :start_date, :end_date, :total, 'cho_xac_nhan')"
                );
                $insertRental->execute([
                    'code' => 'THUE-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2))),
                    'customer_id' => $customerId,
                    'start_date' => $start . ' 00:00:00',
                    'end_date' => $end . ' 23:59:59',
                    'total' => $total,
                ]);
                $rentalId = (string) $conn->lastInsertId();
                $insertPayment = $conn->prepare(
                    "INSERT INTO thanh_toan (don_thue_id, phuong_thuc, trang_thai, so_tien)
                     VALUES (:rental_id, :method, 'chua_thanh_toan', :amount)"
                );
                $insertPayment->execute([
                    'rental_id' => $rentalId,
                    'method' => $paymentMethod,
                    'amount' => $total,
                ]);
                $insertDetail = $conn->prepare(
                    'INSERT INTO chi_tiet_thue (don_thue_id, xe_id, gia_thue, so_ngay, thanh_tien)
                     VALUES (:rental_id, :vehicle_id, :daily_price, :days, :total)'
                );
                $insertDetail->execute([
                    'rental_id' => $rentalId,
                    'vehicle_id' => $vehicleId,
                    'daily_price' => $vehicle['price'],
                    'days' => $days,
                    'total' => $total,
                ]);
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet rental booking failed: ' . $exception->getMessage());
                setFlash('Không thể lưu đơn thuê vào MySQL. Vui lòng thử lại hoặc báo quản trị viên.', 'error');
                redirectTo($returnPage);
            } catch (RuntimeException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet rental booking failed: ' . $exception->getMessage());
                setFlash('Tài khoản chưa có hồ sơ khách hàng hợp lệ để đặt xe.', 'error');
                redirectTo($returnPage);
            }
            setFlash('Đặt xe thành công! Đơn thuê đang chờ xác nhận và thanh toán sau khi được duyệt.');
            redirectToPayment($rentalId);

        case 'rental_status':
            $rentalId = (string) ($_POST['rental_id'] ?? '');
            $newStatus = (string) ($_POST['status'] ?? '');
            if (!ctype_digit($rentalId)) {
                setFlash('Không tìm thấy đơn thuê.', 'error');
                redirectTo($returnPage);
            }
            try {
                $conn->beginTransaction();
                $rentalStatement = $conn->prepare(
                    'SELECT d.id, d.trang_thai, c.nguoi_dung_id, ct.xe_id, x.trang_thai AS xe_trang_thai
                     FROM don_thue d
                     INNER JOIN khach_hang c ON c.id = d.khach_hang_id
                     INNER JOIN chi_tiet_thue ct ON ct.don_thue_id = d.id
                     INNER JOIN xe x ON x.id = ct.xe_id
                     WHERE d.id = :rental_id
                     FOR UPDATE'
                );
                $rentalStatement->execute(['rental_id' => $rentalId]);
                $rental = $rentalStatement->fetch();
                if (!$rental) {
                    $conn->rollBack();
                    setFlash('Không tìm thấy đơn thuê.', 'error');
                    redirectTo($returnPage);
                }

                $databaseStatusMap = [
                    'cho_xac_nhan' => 'pending',
                    'da_xac_nhan' => 'confirmed',
                    'dang_thue' => 'confirmed',
                    'da_tra' => 'returned',
                    'da_huy' => 'rejected',
                ];
                $currentStatus = $databaseStatusMap[$rental['trang_thai']] ?? 'pending';
                $isAdmin = $user && $user['role'] === 'admin';
                $isStaff = $user && $user['role'] === 'staff';
                $isOwner = $user && (string) $rental['nguoi_dung_id'] === (string) $user['id'];

                $canManageRentals = $isAdmin || $isStaff;

                if ($canManageRentals && $newStatus === 'confirmed' && $currentStatus === 'pending') {
                    $databaseStatus = 'da_xac_nhan';
                } elseif ($canManageRentals && $newStatus === 'rejected' && $currentStatus === 'pending') {
                    $databaseStatus = 'da_huy';
                } elseif ($newStatus === 'returned' && $currentStatus === 'confirmed' && ($canManageRentals || $isOwner)) {
                    $databaseStatus = 'da_tra';
                } else {
                    $conn->rollBack();
                    setFlash('Bạn không có quyền cập nhật trạng thái đơn thuê này.', 'error');
                    redirectTo($returnPage);
                }
                if ($databaseStatus === 'da_tra') {
                    $updateRental = $conn->prepare('UPDATE don_thue SET trang_thai = :status, ngay_tra_thuc_te = NOW() WHERE id = :id');
                } else {
                    $updateRental = $conn->prepare('UPDATE don_thue SET trang_thai = :status WHERE id = :id');
                }
                $updateRental->execute(['status' => $databaseStatus, 'id' => $rentalId]);

                if ($databaseStatus === 'da_xac_nhan' || $databaseStatus === 'da_tra') {
                    $oldVehicleStatus = $rental['xe_trang_thai'];
                    $newVehicleStatus = $databaseStatus === 'da_xac_nhan' ? 'dang_thue' : 'san_sang';
                    $updateVehicle = $conn->prepare('UPDATE xe SET trang_thai = :status WHERE id = :id');
                    $updateVehicle->execute(['status' => $newVehicleStatus, 'id' => $rental['xe_id']]);

                    $insertHistory = $conn->prepare(
                        'INSERT INTO lich_su_trang_thai_xe (xe_id, don_thue_id, trang_thai_cu, trang_thai_moi, ghi_chu)
                         VALUES (:vehicle_id, :rental_id, :old_status, :new_status, :note)'
                    );
                    $insertHistory->execute([
                        'vehicle_id' => $rental['xe_id'],
                        'rental_id' => $rentalId,
                        'old_status' => $oldVehicleStatus,
                        'new_status' => $newVehicleStatus,
                        'note' => $databaseStatus === 'da_xac_nhan' ? 'Xác nhận đơn thuê xe' : 'Xác nhận khách trả xe',
                    ]);
                }
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet rental status update failed: ' . $exception->getMessage());
                setFlash('Không thể cập nhật đơn thuê trong MySQL. Vui lòng thử lại.', 'error');
                redirectTo($returnPage);
            }
            setFlash('Đã cập nhật trạng thái đơn thuê.');
            redirectTo($returnPage);

        case 'payment_method_update':
            if (!$user || $user['role'] !== 'customer') {
                setFlash('Chỉ khách hàng mới có thể chọn phương thức thanh toán.', 'error');
                redirectTo('dashboard');
            }
            $rentalId = (string) ($_POST['rental_id'] ?? '');
            $paymentMethod = (string) ($_POST['payment_method'] ?? '');
            if (!ctype_digit($rentalId) || !in_array($paymentMethod, ['tien_mat', 'chuyen_khoan'], true)) {
                setFlash('Đơn thuê hoặc phương thức thanh toán không hợp lệ.', 'error');
                redirectTo('history');
            }
            try {
                $conn->beginTransaction();
                $paymentStatement = $conn->prepare(
                    'SELECT p.trang_thai AS payment_status, d.trang_thai AS rental_status,
                            c.nguoi_dung_id AS customer_user_id
                     FROM thanh_toan p
                     INNER JOIN don_thue d ON d.id = p.don_thue_id
                     INNER JOIN khach_hang c ON c.id = d.khach_hang_id
                     WHERE p.don_thue_id = :rental_id
                     FOR UPDATE'
                );
                $paymentStatement->execute(['rental_id' => $rentalId]);
                $payment = $paymentStatement->fetch();
                if (!$payment || (string) $payment['customer_user_id'] !== (string) $user['id']
                    || $payment['payment_status'] !== 'chua_thanh_toan' || $payment['rental_status'] === 'da_huy') {
                    $conn->rollBack();
                    setFlash('Không thể thay đổi phương thức cho đơn này.', 'error');
                    redirectTo('history');
                }
                $updatePayment = $conn->prepare(
                    'UPDATE thanh_toan SET phuong_thuc = :method WHERE don_thue_id = :rental_id'
                );
                $updatePayment->execute(['method' => $paymentMethod, 'rental_id' => $rentalId]);
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet payment method update failed: ' . $exception->getMessage());
                setFlash('Không thể cập nhật phương thức thanh toán.', 'error');
                redirectTo('history');
            }
            setFlash('Đã cập nhật phương thức thanh toán.');
            redirectToPayment($rentalId);

        case 'payment_received':
            if (!$user || !in_array($user['role'], ['admin', 'staff'], true)) {
                setFlash('Bạn không có quyền xác nhận thanh toán.', 'error');
                redirectTo('dashboard');
            }
            $rentalId = (string) ($_POST['rental_id'] ?? '');
            if (!ctype_digit($rentalId)) {
                setFlash('Mã đơn thuê không hợp lệ.', 'error');
                redirectTo($returnPage);
            }
            try {
                $conn->beginTransaction();
                $paymentStatement = $conn->prepare(
                    'SELECT p.trang_thai AS payment_status, d.trang_thai AS rental_status
                     FROM thanh_toan p
                     INNER JOIN don_thue d ON d.id = p.don_thue_id
                     WHERE p.don_thue_id = :rental_id
                     FOR UPDATE'
                );
                $paymentStatement->execute(['rental_id' => $rentalId]);
                $payment = $paymentStatement->fetch();
                if (!$payment || $payment['payment_status'] !== 'chua_thanh_toan' || $payment['rental_status'] === 'da_huy') {
                    $conn->rollBack();
                    setFlash('Khoản thanh toán không tồn tại hoặc không thể cập nhật.', 'error');
                    redirectTo($returnPage);
                }
                $updatePayment = $conn->prepare(
                    "UPDATE thanh_toan
                     SET trang_thai = 'da_thanh_toan', thoi_gian_thanh_toan = NOW()
                     WHERE don_thue_id = :rental_id"
                );
                $updatePayment->execute(['rental_id' => $rentalId]);
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet payment update failed: ' . $exception->getMessage());
                setFlash('Không thể cập nhật thanh toán trong MySQL.', 'error');
                redirectTo($returnPage);
            }
            setFlash('Đã xác nhận thanh toán.');
            redirectTo($returnPage);

        case 'submit_review':
            if (!$user || $user['role'] !== 'customer') {
                setFlash('Chỉ khách hàng mới có thể gửi đánh giá.', 'error');
                redirectTo('dashboard');
            }
            $rentalId = (string) ($_POST['rental_id'] ?? '');
            $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
            $reviewText = trim((string) ($_POST['review_text'] ?? ''));
            if (!ctype_digit($rentalId) || $rating === false || $rating < 1 || $rating > 5 || mb_strlen($reviewText, 'UTF-8') > 2000) {
                setFlash('Vui lòng chọn số sao hợp lệ và nhập nhận xét tối đa 2.000 ký tự.', 'error');
                redirectTo('history');
            }
            try {
                $eligibleRental = $conn->prepare(
                    "SELECT d.id
                     FROM don_thue d
                     INNER JOIN khach_hang c ON c.id = d.khach_hang_id
                     WHERE d.id = :rental_id
                       AND c.nguoi_dung_id = :user_id
                       AND d.trang_thai = 'da_tra'"
                );
                $eligibleRental->execute(['rental_id' => $rentalId, 'user_id' => $user['id']]);
                if ($eligibleRental->fetchColumn() === false) {
                    setFlash('Chỉ có thể đánh giá đơn thuê đã trả xe của bạn.', 'error');
                    redirectTo('history');
                }
                $insertReview = $conn->prepare(
                    'INSERT INTO danh_gia (don_thue_id, nguoi_dung_id, diem, noi_dung)
                     VALUES (:rental_id, :user_id, :rating, :review)'
                );
                $insertReview->execute([
                    'rental_id' => $rentalId,
                    'user_id' => $user['id'],
                    'rating' => $rating,
                    'review' => $reviewText !== '' ? $reviewText : null,
                ]);
            } catch (PDOException $exception) {
                error_log('AutoFleet review submission failed: ' . $exception->getMessage());
                setFlash('Đơn này đã được đánh giá hoặc không thể lưu đánh giá.', 'error');
                redirectTo('history');
            }
            setFlash('Cảm ơn bạn đã gửi đánh giá.');
            redirectTo('history');

        case 'maintenance_start':
            if (!$user || !in_array($user['role'], ['admin', 'staff'], true)) {
                setFlash('Bạn không có quyền quản lý bảo trì.', 'error');
                redirectTo('dashboard');
            }
            $vehicleId = (string) ($_POST['vehicle_id'] ?? '');
            $description = trim((string) ($_POST['description'] ?? ''));
            $maintenanceCost = (string) ($_POST['maintenance_cost'] ?? '0');
            $startDateValue = (string) ($_POST['start_date'] ?? '');
            $startDate = DateTime::createFromFormat('!Y-m-d', $startDateValue);
            if (!ctype_digit($vehicleId) || $description === '' || mb_strlen($description, 'UTF-8') > 2000
                || !is_numeric($maintenanceCost) || (float) $maintenanceCost < 0
                || !$startDate || $startDate->format('Y-m-d') !== $startDateValue || $startDateValue > date('Y-m-d')) {
                setFlash('Vui lòng nhập xe, mô tả, chi phí và ngày bắt đầu bảo trì hợp lệ.', 'error');
                redirectTo('maintenance');
            }
            try {
                $conn->beginTransaction();
                $vehicleStatement = $conn->prepare('SELECT trang_thai FROM xe WHERE id = :id FOR UPDATE');
                $vehicleStatement->execute(['id' => $vehicleId]);
                $oldVehicleStatus = $vehicleStatement->fetchColumn();
                if ($oldVehicleStatus === false || $oldVehicleStatus === 'dang_thue') {
                    $conn->rollBack();
                    setFlash('Không tìm thấy xe hoặc xe đang được thuê.', 'error');
                    redirectTo('maintenance');
                }
                $activeMaintenance = $conn->prepare(
                    "SELECT id FROM bao_tri_xe WHERE xe_id = :vehicle_id AND trang_thai = 'dang_bao_tri' LIMIT 1"
                );
                $activeMaintenance->execute(['vehicle_id' => $vehicleId]);
                if ($activeMaintenance->fetchColumn() !== false) {
                    $conn->rollBack();
                    setFlash('Xe này đang có đợt bảo trì chưa hoàn tất.', 'error');
                    redirectTo('maintenance');
                }
                $insertMaintenance = $conn->prepare(
                    "INSERT INTO bao_tri_xe (xe_id, nguoi_dung_id, mo_ta, chi_phi, ngay_bat_dau, trang_thai)
                     VALUES (:vehicle_id, :user_id, :description, :cost, :start_date, 'dang_bao_tri')"
                );
                $insertMaintenance->execute([
                    'vehicle_id' => $vehicleId,
                    'user_id' => $user['id'],
                    'description' => $description,
                    'cost' => $maintenanceCost,
                    'start_date' => $startDateValue,
                ]);
                $updateVehicle = $conn->prepare("UPDATE xe SET trang_thai = 'bao_tri' WHERE id = :id");
                $updateVehicle->execute(['id' => $vehicleId]);
                if ($oldVehicleStatus !== 'bao_tri') {
                    $insertHistory = $conn->prepare(
                        'INSERT INTO lich_su_trang_thai_xe (xe_id, trang_thai_cu, trang_thai_moi, ghi_chu)
                         VALUES (:vehicle_id, :old_status, :new_status, :note)'
                    );
                    $insertHistory->execute([
                        'vehicle_id' => $vehicleId,
                        'old_status' => $oldVehicleStatus,
                        'new_status' => 'bao_tri',
                        'note' => 'Bắt đầu bảo trì: ' . mb_substr($description, 0, 180, 'UTF-8'),
                    ]);
                }
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet maintenance start failed: ' . $exception->getMessage());
                setFlash('Không thể tạo hồ sơ bảo trì trong MySQL.', 'error');
                redirectTo('maintenance');
            }
            setFlash('Đã tạo hồ sơ bảo trì và chuyển xe sang trạng thái bảo dưỡng.');
            redirectTo('maintenance');

        case 'maintenance_complete':
            if (!$user || !in_array($user['role'], ['admin', 'staff'], true)) {
                setFlash('Bạn không có quyền quản lý bảo trì.', 'error');
                redirectTo('dashboard');
            }
            $maintenanceId = (string) ($_POST['maintenance_id'] ?? '');
            if (!ctype_digit($maintenanceId)) {
                setFlash('Mã hồ sơ bảo trì không hợp lệ.', 'error');
                redirectTo('maintenance');
            }
            try {
                $conn->beginTransaction();
                $maintenanceStatement = $conn->prepare(
                    'SELECT b.xe_id, x.trang_thai AS vehicle_status
                     FROM bao_tri_xe b
                     INNER JOIN xe x ON x.id = b.xe_id
                     WHERE b.id = :id AND b.trang_thai = :status
                     FOR UPDATE'
                );
                $maintenanceStatement->execute(['id' => $maintenanceId, 'status' => 'dang_bao_tri']);
                $maintenance = $maintenanceStatement->fetch();
                if (!$maintenance) {
                    $conn->rollBack();
                    setFlash('Không tìm thấy hồ sơ bảo trì đang mở.', 'error');
                    redirectTo('maintenance');
                }
                $completeMaintenance = $conn->prepare(
                    "UPDATE bao_tri_xe
                     SET trang_thai = 'hoan_tat', ngay_hoan_tat = CURRENT_DATE
                     WHERE id = :id"
                );
                $completeMaintenance->execute(['id' => $maintenanceId]);
                $updateVehicle = $conn->prepare("UPDATE xe SET trang_thai = 'san_sang' WHERE id = :id");
                $updateVehicle->execute(['id' => $maintenance['xe_id']]);
                if ($maintenance['vehicle_status'] !== 'san_sang') {
                    $insertHistory = $conn->prepare(
                        'INSERT INTO lich_su_trang_thai_xe (xe_id, trang_thai_cu, trang_thai_moi, ghi_chu)
                         VALUES (:vehicle_id, :old_status, :new_status, :note)'
                    );
                    $insertHistory->execute([
                        'vehicle_id' => $maintenance['xe_id'],
                        'old_status' => $maintenance['vehicle_status'],
                        'new_status' => 'san_sang',
                        'note' => 'Hoàn tất bảo trì',
                    ]);
                }
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('AutoFleet maintenance completion failed: ' . $exception->getMessage());
                setFlash('Không thể hoàn tất hồ sơ bảo trì trong MySQL.', 'error');
                redirectTo('maintenance');
            }
            setFlash('Đã hoàn tất bảo trì và đưa xe về trạng thái sẵn sàng.');
            redirectTo('maintenance');

        case 'save_vehicle':
            requireAdmin($user);
            $vehicleId = trim((string) ($_POST['vehicle_id'] ?? ''));
            $uploadedImage = null;
            try {
                $uploadedImage = uploadVehicleImage();
            } catch (RuntimeException $exception) {
                setFlash($exception->getMessage(), 'error');
                redirectTo('vehicles');
            }
            $vehicle = [
                'id' => $vehicleId !== '' ? $vehicleId : uniqid('xe-', true),
                'name' => trim((string) ($_POST['name'] ?? '')),
                'brand' => trim((string) ($_POST['brand'] ?? '')),
                'type' => trim((string) ($_POST['type'] ?? '')),
                'plate' => trim((string) ($_POST['plate'] ?? '')),
                'seats' => max(1, (int) ($_POST['seats'] ?? 5)),
                'price' => max(0, (int) ($_POST['price'] ?? 0)),
                'status' => in_array($_POST['status'] ?? '', ['available', 'maintenance'], true) ? (string) $_POST['status'] : 'available',
                'description' => trim((string) ($_POST['description'] ?? '')),
                'image' => $uploadedImage,
            ];
            if ($vehicle['name'] === '' || $vehicle['brand'] === '' || $vehicle['plate'] === '' || $vehicle['price'] < 1) {
                if ($uploadedImage !== null) {
                    deleteVehicleImage($uploadedImage);
                }
                setFlash('Vui lòng nhập đủ tên xe, hãng xe, biển số và giá thuê hợp lệ.', 'error');
                redirectTo('vehicles');
            }
            $databaseVehicleStatus = $vehicle['status'] === 'maintenance' ? 'bao_tri' : 'san_sang';
            try {
                if ($vehicleId !== '') {
                    if (!ctype_digit($vehicleId)) {
                        setFlash('Mã xe không hợp lệ.', 'error');
                        redirectTo('vehicles');
                    }
                    $existingVehicleStatement = $conn->prepare('SELECT trang_thai, hinh_anh FROM xe WHERE id = :id');
                    $existingVehicleStatement->execute(['id' => $vehicleId]);
                    $existingVehicle = $existingVehicleStatement->fetch();
                    if ($existingVehicle === false) {
                        setFlash('Không tìm thấy xe cần cập nhật.', 'error');
                        redirectTo('vehicles');
                    }
                    $oldStatus = $existingVehicle['trang_thai'];
                    $oldImage = $existingVehicle['hinh_anh'] ?? null;
                    if ($vehicle['image'] === null) {
                        $vehicle['image'] = $oldImage;
                    }
                    if ($databaseVehicleStatus === 'san_sang') {
                        $activeMaintenance = $conn->prepare(
                            "SELECT COUNT(*) FROM bao_tri_xe WHERE xe_id = :vehicle_id AND trang_thai = 'dang_bao_tri'"
                        );
                        $activeMaintenance->execute(['vehicle_id' => $vehicleId]);
                        if ((int) $activeMaintenance->fetchColumn() > 0) {
                            setFlash('Không thể đưa xe về trạng thái sẵn sàng khi hồ sơ bảo trì chưa hoàn tất.', 'error');
                            redirectTo('vehicles');
                        }
                    }
                    $updateVehicle = $conn->prepare(
                        'UPDATE xe
                         SET ten_xe = :name, hang_xe = :brand, loai_xe = :type, bien_so = :plate,
                             so_cho = :seats, gia_thue = :price, trang_thai = :status, mo_ta = :description,
                             hinh_anh = :image
                         WHERE id = :id'
                    );
                    $updateVehicle->execute([
                        'name' => $vehicle['name'],
                        'brand' => $vehicle['brand'],
                        'type' => $vehicle['type'],
                        'plate' => $vehicle['plate'],
                        'seats' => $vehicle['seats'],
                        'price' => $vehicle['price'],
                        'status' => $databaseVehicleStatus,
                        'description' => $vehicle['description'],
                        'image' => $vehicle['image'],
                        'id' => $vehicleId,
                    ]);
                    if ($oldStatus !== $databaseVehicleStatus) {
                        $historyStatement = $conn->prepare(
                            'INSERT INTO lich_su_trang_thai_xe (xe_id, trang_thai_cu, trang_thai_moi, ghi_chu)
                             VALUES (:vehicle_id, :old_status, :new_status, :note)'
                        );
                        $historyStatement->execute([
                            'vehicle_id' => $vehicleId,
                            'old_status' => $oldStatus,
                            'new_status' => $databaseVehicleStatus,
                            'note' => 'Cập nhật tình trạng xe từ trang quản lý',
                        ]);
                    }
                    if ($uploadedImage !== null && $oldImage !== null && $oldImage !== $uploadedImage) {
                        deleteVehicleImage($oldImage);
                    }
                    $successMessage = 'Đã cập nhật thông tin xe.';
                } else {
                    $insertVehicle = $conn->prepare(
                        'INSERT INTO xe (ten_xe, hang_xe, loai_xe, bien_so, so_cho, gia_thue, trang_thai, mo_ta, hinh_anh)
                         VALUES (:name, :brand, :type, :plate, :seats, :price, :status, :description, :image)'
                    );
                    $insertVehicle->execute([
                        'name' => $vehicle['name'],
                        'brand' => $vehicle['brand'],
                        'type' => $vehicle['type'],
                        'plate' => $vehicle['plate'],
                        'seats' => $vehicle['seats'],
                        'price' => $vehicle['price'],
                        'status' => $databaseVehicleStatus,
                        'description' => $vehicle['description'],
                        'image' => $vehicle['image'],
                    ]);
                    $successMessage = 'Đã thêm xe mới vào đội xe.';
                }
            } catch (PDOException $exception) {
                if ($uploadedImage !== null) {
                    deleteVehicleImage($uploadedImage);
                }
                error_log('AutoFleet vehicle save failed: ' . $exception->getMessage());
                setFlash('Không thể lưu xe vào MySQL. Hãy kiểm tra biển số có bị trùng không.', 'error');
                redirectTo('vehicles');
            }
            setFlash($successMessage);
            redirectTo('vehicles');

        case 'delete_vehicle':
            requireAdmin($user);
            $vehicleId = (string) ($_POST['vehicle_id'] ?? '');
            if (!ctype_digit($vehicleId)) {
                setFlash('Mã xe không hợp lệ.', 'error');
                redirectTo('vehicles');
            }
            try {
                $rentalCount = $conn->prepare('SELECT COUNT(*) FROM chi_tiet_thue WHERE xe_id = :vehicle_id');
                $rentalCount->execute(['vehicle_id' => $vehicleId]);
                if ((int) $rentalCount->fetchColumn() > 0) {
                    setFlash('Không thể xóa xe đã có lịch sử thuê.', 'error');
                    redirectTo('vehicles');
                }
                $statusHistoryCount = $conn->prepare('SELECT COUNT(*) FROM lich_su_trang_thai_xe WHERE xe_id = :vehicle_id');
                $statusHistoryCount->execute(['vehicle_id' => $vehicleId]);
                if ((int) $statusHistoryCount->fetchColumn() > 0) {
                    setFlash('Không thể xóa xe đã có lịch sử trạng thái.', 'error');
                    redirectTo('vehicles');
                }
                $maintenanceCount = $conn->prepare('SELECT COUNT(*) FROM bao_tri_xe WHERE xe_id = :vehicle_id');
                $maintenanceCount->execute(['vehicle_id' => $vehicleId]);
                if ((int) $maintenanceCount->fetchColumn() > 0) {
                    setFlash('Không thể xóa xe đã có hồ sơ bảo trì.', 'error');
                    redirectTo('vehicles');
                }
                $imageStatement = $conn->prepare('SELECT hinh_anh FROM xe WHERE id = :id');
                $imageStatement->execute(['id' => $vehicleId]);
                $imagePath = $imageStatement->fetchColumn();
                $deleteVehicle = $conn->prepare('DELETE FROM xe WHERE id = :id');
                $deleteVehicle->execute(['id' => $vehicleId]);
                if ($deleteVehicle->rowCount() === 0) {
                    setFlash('Không tìm thấy xe cần xóa.', 'error');
                    redirectTo('vehicles');
                }
                if (is_string($imagePath)) {
                    deleteVehicleImage($imagePath);
                }
            } catch (PDOException $exception) {
                error_log('AutoFleet vehicle deletion failed: ' . $exception->getMessage());
                setFlash('Không thể xóa xe trong MySQL.', 'error');
                redirectTo('vehicles');
            }
            setFlash('Đã xóa xe khỏi đội xe.');
            redirectTo('vehicles');

        default:
            setFlash('Thao tác không được hỗ trợ.', 'error');
            redirectTo($returnPage);
    }
}


$user = currentUser($store);

$isAdmin = $user && $user['role'] === 'admin';
$isStaff = $user && $user['role'] === 'staff';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$vehicleById = [];
foreach ($store['vehicles'] as $vehicle) {
    $vehicleById[$vehicle['id']] = $vehicle;
}

$userById = [];
foreach ($store['users'] as $account) {
    $userById[$account['id']] = $account;
}

$visibleRentals = array_values(array_filter(
    $store['rentals'],
    static function (array $rental) use ($isAdmin, $isStaff, $user): bool {
        return $isAdmin || $isStaff || ($user && $rental['user_id'] === $user['id']);
    }
));

$paymentByRental = [];
foreach ($conn->query('SELECT don_thue_id, phuong_thuc, trang_thai, so_tien, thoi_gian_thanh_toan FROM thanh_toan') as $payment) {
    $paymentByRental[(string) $payment['don_thue_id']] = [
        'method' => $payment['phuong_thuc'],
        'status' => $payment['trang_thai'],
        'amount' => (int) $payment['so_tien'],
        'paid_at' => $payment['thoi_gian_thanh_toan'],
    ];
}

if ($page === 'payment') {
    if (!$user || $user['role'] !== 'customer') {
        setFlash('Chỉ khách hàng mới có thể xem hướng dẫn thanh toán.', 'error');
        redirectTo('dashboard');
    }

    $checkoutRentalId = (string) ($_GET['rental_id'] ?? '');
    $checkoutRental = null;
    foreach ($store['rentals'] as $rental) {
        if ($rental['id'] === $checkoutRentalId && $rental['user_id'] === $user['id']) {
            $checkoutRental = $rental;
            break;
        }
    }
    $checkoutPayment = $paymentByRental[$checkoutRentalId] ?? null;
    if (!ctype_digit($checkoutRentalId) || !$checkoutRental || !$checkoutPayment || $checkoutRental['status'] === 'rejected') {
        setFlash('Không tìm thấy đơn thuê cần thanh toán hoặc đơn không còn khả dụng.', 'error');
        redirectTo('history');
    }
    if ($checkoutPayment['status'] !== 'chua_thanh_toan') {
        setFlash('Đơn thuê này đã được xác nhận thanh toán.', 'success');
        redirectTo('history');
    }
    $checkoutVehicle = $vehicleById[$checkoutRental['vehicle_id']] ?? null;
}

$reviewByRental = [];
foreach ($conn->query(
    'SELECT d.don_thue_id, d.diem, d.noi_dung, d.ngay_tao, u.ho_ten
     FROM danh_gia d
     INNER JOIN nguoi_dung u ON u.id = d.nguoi_dung_id'
) as $review) {
    $reviewByRental[(string) $review['don_thue_id']] = [
        'rating' => (int) $review['diem'],
        'text' => $review['noi_dung'] ?? '',
        'created_at' => $review['ngay_tao'],
        'customer_name' => $review['ho_ten'],
    ];
}

$vehicleRatings = [];
foreach ($conn->query(
    'SELECT ct.xe_id, AVG(d.diem) AS diem_trung_binh, COUNT(*) AS so_luot
     FROM danh_gia d
     INNER JOIN chi_tiet_thue ct ON ct.don_thue_id = d.don_thue_id
     GROUP BY ct.xe_id'
) as $ratingSummary) {
    $vehicleRatings[(string) $ratingSummary['xe_id']] = [
        'average' => (float) $ratingSummary['diem_trung_binh'],
        'count' => (int) $ratingSummary['so_luot'],
    ];
}

$maintenanceRecords = [];
if ($isAdmin || $isStaff) {
    $maintenanceRecords = $conn->query(
        'SELECT b.id, b.xe_id, b.mo_ta, b.chi_phi, b.ngay_bat_dau, b.ngay_hoan_tat,
                b.trang_thai, b.ngay_tao, x.ten_xe, x.bien_so, u.ho_ten AS nguoi_tao
         FROM bao_tri_xe b
         INNER JOIN xe x ON x.id = b.xe_id
         INNER JOIN nguoi_dung u ON u.id = b.nguoi_dung_id
         ORDER BY b.trang_thai ASC, b.ngay_bat_dau DESC, b.id DESC'
    )->fetchAll();
}

$search = trim((string) ($_GET['q'] ?? ''));
$typeFilter = (string) ($_GET['type'] ?? '');
$fuelFilter = (string) ($_GET['fuel'] ?? '');
$statusFilter = (string) ($_GET['status'] ?? '');
$filteredVehicles = array_values(array_filter($store['vehicles'], static function (array $vehicle) use ($search, $typeFilter, $fuelFilter, $statusFilter): bool {
    $matchesSearch = $search === '' || stripos(implode(' ', [$vehicle['name'], $vehicle['brand'], $vehicle['type'], $vehicle['plate']]), $search) !== false;
    return $matchesSearch
        && ($typeFilter === '' || $vehicle['type'] === $typeFilter)
        && ($fuelFilter === '' || vehicleFuelType((string) $vehicle['type']) === $fuelFilter)
        && ($statusFilter === '' || $vehicle['status'] === $statusFilter);
}));
$vehicleTypes = array_values(array_unique(array_column($store['vehicles'], 'type')));
$fleetCount = count($store['vehicles']);
$availableCount = count(array_filter($store['vehicles'], static fn (array $vehicle): bool => $vehicle['status'] === 'available'));
$rentalCount = count($store['rentals']);
$revenue = array_sum(array_map(
    static fn (array $payment): int => $payment['status'] === 'da_thanh_toan' ? $payment['amount'] : 0,
    $paymentByRental
));
$pendingCount = count(array_filter($store['rentals'], static fn (array $rental): bool => $rental['status'] === 'pending'));
$statusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'rejected' => 'Đã từ chối', 'returned' => 'Đã trả xe'];

if ($isAdmin) {
    // Menu quản lý
    $navItems = [
        'dashboard' => 'Tổng quan',
        'vehicles' => 'Quản lý xe',
        'rentals' => 'Đơn thuê xe',
        'customers' => 'Khách hàng',
        'history' => 'Lịch sử thuê',
        'stats' => 'Thống kê',
        'maintenance' => 'Bảo trì xe'
    ];
} elseif ($isStaff) {
    // Menu nhân viên
    $navItems = [
        'dashboard' => 'Tổng quan',
        'vehicles' => 'Danh sách xe',
        'rentals' => 'Xử lý đơn thuê',
        'customers' => 'Khách hàng',
        'history' => 'Lịch sử thuê',
        'maintenance' => 'Bảo trì xe'
    ];
} else {
    // Menu khách hàng
    $navItems = [
        'dashboard' => 'Tổng quan',
        'vehicles' => 'Tìm xe',
        'history' => 'Lịch sử thuê'
    ];
}

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';

$legacyFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'store.json';
$legacyJson = is_file($legacyFile) ? file_get_contents($legacyFile) : false;
$legacyStore = $legacyJson === false ? null : json_decode($legacyJson, true);

if (!is_array($legacyStore) || !isset($legacyStore['users'], $legacyStore['vehicles'], $legacyStore['rentals'])) {
    throw new RuntimeException('Không tìm thấy dữ liệu JSON cũ hợp lệ để chuyển sang MySQL.');
}

$customerIds = [];
$vehicleIds = [];
$imported = ['users' => 0, 'customers' => 0, 'vehicles' => 0, 'rentals' => 0];

try {
    $conn->beginTransaction();

    foreach ($legacyStore['users'] as $user) {
        $role = ($user['role'] ?? '') === 'admin' ? 'quan_ly' : 'khach_hang';
        $findUser = $conn->prepare('SELECT id FROM nguoi_dung WHERE email = :email');
        $findUser->execute(['email' => $user['email']]);
        $userId = $findUser->fetchColumn();

        if ($userId === false) {
            $insertUser = $conn->prepare(
                'INSERT INTO nguoi_dung (ho_ten, email, so_dien_thoai, mat_khau, vai_tro, ngay_tao)
                 VALUES (:name, :email, :phone, :password, :role, :created_at)'
            );
            $insertUser->execute([
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'] !== '' ? $user['phone'] : null,
                'password' => $user['password'],
                'role' => $role,
                'created_at' => $user['created_at'],
            ]);
            $userId = $conn->lastInsertId();
            $imported['users']++;
        }

        if ($role !== 'khach_hang') {
            continue;
        }

        $findCustomer = $conn->prepare('SELECT id FROM khach_hang WHERE nguoi_dung_id = :user_id');
        $findCustomer->execute(['user_id' => $userId]);
        $customerId = $findCustomer->fetchColumn();
        if ($customerId === false) {
            $insertCustomer = $conn->prepare(
                'INSERT INTO khach_hang (nguoi_dung_id, ho_ten, so_dien_thoai, email)
                 VALUES (:user_id, :name, :phone, :email)'
            );
            $insertCustomer->execute([
                'user_id' => $userId,
                'name' => $user['name'],
                'phone' => $user['phone'] !== '' ? $user['phone'] : null,
                'email' => $user['email'],
            ]);
            $customerId = $conn->lastInsertId();
            $imported['customers']++;
        }
        $customerIds[$user['id']] = (string) $customerId;
    }

    foreach ($legacyStore['vehicles'] as $vehicle) {
        $findVehicle = $conn->prepare('SELECT id FROM xe WHERE bien_so = :plate');
        $findVehicle->execute(['plate' => $vehicle['plate']]);
        $vehicleId = $findVehicle->fetchColumn();

        if ($vehicleId === false) {
            $vehicleStatus = match ($vehicle['status']) {
                'maintenance' => 'bao_tri',
                'rented' => 'dang_thue',
                default => 'san_sang',
            };
            $insertVehicle = $conn->prepare(
                'INSERT INTO xe (bien_so, ten_xe, loai_xe, hang_xe, so_cho, mo_ta, gia_thue, trang_thai, hinh_anh)
                 VALUES (:plate, :name, :type, :brand, :seats, :description, :price, :status, :image)'
            );
            $insertVehicle->execute([
                'plate' => $vehicle['plate'],
                'name' => $vehicle['name'],
                'type' => $vehicle['type'],
                'brand' => $vehicle['brand'] !== '' ? $vehicle['brand'] : null,
                'seats' => (int) $vehicle['seats'],
                'description' => $vehicle['description'] !== '' ? $vehicle['description'] : null,
                'price' => $vehicle['price'],
                'status' => $vehicleStatus,
                'image' => $vehicle['image'] ?? null,
            ]);
            $vehicleId = $conn->lastInsertId();
            $imported['vehicles']++;
        }
        $vehicleIds[$vehicle['id']] = (string) $vehicleId;
    }

    $rentalStatusMap = [
        'pending' => 'cho_xac_nhan',
        'confirmed' => 'da_xac_nhan',
        'rejected' => 'da_huy',
        'returned' => 'da_tra',
    ];
    foreach ($legacyStore['rentals'] as $rental) {
        if (!isset($customerIds[$rental['user_id']], $vehicleIds[$rental['vehicle_id']])) {
            continue;
        }

        $orderCode = 'LEG-' . strtoupper(substr(hash('sha256', $rental['id']), 0, 20));
        $findRental = $conn->prepare('SELECT id FROM don_thue WHERE ma_don = :code');
        $findRental->execute(['code' => $orderCode]);
        if ($findRental->fetchColumn() !== false) {
            continue;
        }

        $status = $rentalStatusMap[$rental['status']] ?? 'cho_xac_nhan';
        $insertRental = $conn->prepare(
            'INSERT INTO don_thue (ma_don, khach_hang_id, ngay_dat, ngay_thue, ngay_tra_du_kien, ngay_tra_thuc_te, tong_tien, trang_thai)
             VALUES (:code, :customer_id, :created_at, :start_date, :end_date, :returned_at, :total, :status)'
        );
        $insertRental->execute([
            'code' => $orderCode,
            'customer_id' => $customerIds[$rental['user_id']],
            'created_at' => $rental['created_at'],
            'start_date' => $rental['start_date'] . ' 00:00:00',
            'end_date' => $rental['end_date'] . ' 23:59:59',
            'returned_at' => $status === 'da_tra' ? ($rental['completed_at'] ?: date('Y-m-d H:i:s')) : null,
            'total' => $rental['total'],
            'status' => $status,
        ]);
        $rentalId = $conn->lastInsertId();
        $vehicle = null;
        foreach ($legacyStore['vehicles'] as $legacyVehicle) {
            if ($legacyVehicle['id'] === $rental['vehicle_id']) {
                $vehicle = $legacyVehicle;
                break;
            }
        }
        if (!$vehicle) {
            continue;
        }

        $insertDetail = $conn->prepare(
            'INSERT INTO chi_tiet_thue (don_thue_id, xe_id, gia_thue, so_ngay, thanh_tien)
             VALUES (:rental_id, :vehicle_id, :daily_price, :days, :total)'
        );
        $insertDetail->execute([
            'rental_id' => $rentalId,
            'vehicle_id' => $vehicleIds[$rental['vehicle_id']],
            'daily_price' => (int) ($rental['total'] / max(1, (int) $rental['days'])),
            'days' => max(1, (int) $rental['days']),
            'total' => $rental['total'],
        ]);
        $imported['rentals']++;
    }

    $conn->commit();
} catch (Throwable $exception) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('AutoFleet JSON-to-MySQL migration failed: ' . $exception->getMessage());
    throw $exception;
}

echo "Dữ liệu đã chuyển sang MySQL:\n";
foreach ($imported as $table => $count) {
    echo "- {$table}: {$count}\n";
}

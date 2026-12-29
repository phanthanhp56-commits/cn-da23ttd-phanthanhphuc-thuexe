<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';

$statements = [
    "CREATE TABLE IF NOT EXISTS thanh_toan (
        id INT NOT NULL AUTO_INCREMENT,
        don_thue_id INT NOT NULL,
        phuong_thuc ENUM('tien_mat', 'chuyen_khoan') NOT NULL DEFAULT 'tien_mat',
        trang_thai ENUM('chua_thanh_toan', 'da_thanh_toan') NOT NULL DEFAULT 'chua_thanh_toan',
        so_tien DECIMAL(12,2) NOT NULL,
        thoi_gian_thanh_toan DATETIME DEFAULT NULL,
        ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_thanh_toan_don_thue (don_thue_id),
        CONSTRAINT fk_thanh_toan_don_thue FOREIGN KEY (don_thue_id) REFERENCES don_thue (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS danh_gia (
        id INT NOT NULL AUTO_INCREMENT,
        don_thue_id INT NOT NULL,
        nguoi_dung_id INT NOT NULL,
        diem TINYINT UNSIGNED NOT NULL,
        noi_dung TEXT DEFAULT NULL,
        ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_danh_gia_don_thue (don_thue_id),
        CONSTRAINT fk_danh_gia_don_thue FOREIGN KEY (don_thue_id) REFERENCES don_thue (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_danh_gia_nguoi_dung FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS bao_tri_xe (
        id INT NOT NULL AUTO_INCREMENT,
        xe_id INT NOT NULL,
        nguoi_dung_id INT NOT NULL,
        mo_ta TEXT NOT NULL,
        chi_phi DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        ngay_bat_dau DATE NOT NULL,
        ngay_hoan_tat DATE DEFAULT NULL,
        trang_thai ENUM('dang_bao_tri', 'hoan_tat') NOT NULL DEFAULT 'dang_bao_tri',
        ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY ix_bao_tri_xe_trang_thai (xe_id, trang_thai),
        CONSTRAINT fk_bao_tri_xe_xe FOREIGN KEY (xe_id) REFERENCES xe (id) ON DELETE RESTRICT ON UPDATE CASCADE,
        CONSTRAINT fk_bao_tri_xe_nguoi_dung FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung (id) ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($statements as $statement) {
    $conn->exec($statement);
}

$conn->exec(
    "INSERT INTO thanh_toan (don_thue_id, phuong_thuc, trang_thai, so_tien)
     SELECT d.id, 'tien_mat', 'chua_thanh_toan', d.tong_tien
     FROM don_thue d
     LEFT JOIN thanh_toan t ON t.don_thue_id = d.id
     WHERE t.id IS NULL"
);

echo "Đã sẵn sàng các bảng thanh toán, đánh giá và bảo trì.\n";
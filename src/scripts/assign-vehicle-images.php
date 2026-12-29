<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';

$sourceDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'hình ảnh';
$vehicles = $conn->query('SELECT id, ten_xe FROM xe ORDER BY id LIMIT 16')->fetchAll();

$updates = 0;
$statement = $conn->prepare('UPDATE xe SET hinh_anh = :image WHERE id = :id');

foreach ($vehicles as $index => $vehicle) {
    $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
    $source = $sourceDirectory . DIRECTORY_SEPARATOR . $number . '.jpg';
    if (!is_file($source)) {
        throw new RuntimeException('Không tìm thấy ảnh xe: ' . $number . '.jpg');
    }

    $statement->execute([
        'image' => 'assets/uploads/vehicles/' . $number . '.jpg',
        'id' => $vehicle['id'],
    ]);
    $updates += $statement->rowCount();
}

echo 'Đã cập nhật hình ảnh cho ' . $updates . ' xe.' . PHP_EOL;
foreach ($vehicles as $index => $vehicle) {
    $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
    echo $vehicle['id'] . '|' . $vehicle['ten_xe'] . '|assets/uploads/vehicles/' . $number . '.jpg' . PHP_EOL;
}

$storeFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'store.json';
$store = json_decode((string) file_get_contents($storeFile), true);
if (is_array($store) && isset($store['vehicles']) && is_array($store['vehicles'])) {
    foreach ($store['vehicles'] as $index => &$storeVehicle) {
        $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
        $storeVehicle['image'] = 'assets/uploads/vehicles/' . $number . '.jpg';
    }
    unset($storeVehicle);
    file_put_contents($storeFile, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
}

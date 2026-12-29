<?php
$canManageRentals = $isAdmin || $isStaff;
$paymentMethodLabels = ['tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản ngân hàng'];
?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= $page === 'rentals' ? 'ĐIỀU PHỐI VẬN HÀNH' : 'HỒ SƠ CÁ NHÂN' ?></div>
        <h1><?= $page === 'rentals' ? 'Quản lý đơn thuê' : 'Lịch sử thuê xe' ?></h1>
        <p><?= $page === 'rentals' ? 'Xác nhận đơn, theo dõi thanh toán và hoàn tất chuyến thuê.' : 'Theo dõi đơn thuê, thanh toán và đánh giá xe sau chuyến đi.' ?></p>
    </div>
    <?php if (!$canManageRentals): ?>
        <a class="button" href="index.php?page=vehicles">＋ Đặt xe mới</a>
    <?php endif; ?>
</div>

<?php if (!$visibleRentals): ?>
    <div class="panel empty">
        <strong>Chưa có đơn thuê nào</strong>
        <?= $canManageRentals ? 'Các đơn đặt xe sẽ xuất hiện tại đây.' : 'Hãy khám phá đội xe và đặt chuyến đi đầu tiên của bạn.' ?>
    </div>
<?php else: ?>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <?php if ($canManageRentals): ?><th>Khách hàng</th><?php endif; ?>
                        <th>Xe</th>
                        <th>Thời gian thuê</th>
                        <th>Số ngày</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thanh toán</th>
                        <th>Đánh giá</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($visibleRentals) as $rental): ?>
                        <?php
                        $rentalKey = (string) $rental['id'];
                        $vehicle = $vehicleById[$rental['vehicle_id']] ?? null;
                        $customer = $userById[$rental['user_id']] ?? null;
                        $payment = $paymentByRental[$rentalKey] ?? null;
                        $review = $reviewByRental[$rentalKey] ?? null;
                        ?>
                        <tr>
                            <td class="cell-title">#<?= h(strtoupper(substr($rentalKey, -6))) ?></td>
                            <?php if ($canManageRentals): ?>
                                <td><div class="cell-title"><?= h($customer['name'] ?? '—') ?></div><div class="cell-sub"><?= h($customer['phone'] ?? '') ?></div></td>
                            <?php endif; ?>
                            <td><?= h($vehicle['name'] ?? 'Xe đã xóa') ?><div class="cell-sub"><?= h($vehicle['plate'] ?? '') ?></div></td>
                            <td><?= h(date('d/m/Y', strtotime($rental['start_date']))) ?><div class="cell-sub">đến <?= h(date('d/m/Y', strtotime($rental['end_date']))) ?></div></td>
                            <td><?= (int) $rental['days'] ?> ngày</td>
                            <td class="cell-title"><?= number_format((int) $rental['total'], 0, ',', '.') ?> ₫</td>
                            <td><span class="badge <?= h($rental['status']) ?>"><?= h($statusLabels[$rental['status']] ?? $rental['status']) ?></span></td>
                            <td>
                                <?php if ($payment && $rental['status'] !== 'rejected'): ?>
                                    <span class="badge <?= $payment['status'] === 'da_thanh_toan' ? 'returned' : 'pending' ?>">
                                        <?= $payment['status'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chưa thanh toán' ?>
                                    </span>
                                    <div class="cell-sub"><?= h($paymentMethodLabels[$payment['method']] ?? 'Khác') ?></div>
                                    <?php if (!$canManageRentals && $payment['status'] === 'chua_thanh_toan'): ?>
                                        <a class="button secondary small" href="index.php?page=payment&amp;rental_id=<?= h($rentalKey) ?>">Xem hướng dẫn thanh toán</a>
                                        <form method="post" class="payment-method-form">
                                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="payment_method_update">
                                            <input type="hidden" name="rental_id" value="<?= h($rentalKey) ?>">
                                            <label class="field">
                                                <span>Chọn cách thanh toán</span>
                                                <select name="payment_method" required>
                                                    <option value="tien_mat" <?= $payment['method'] === 'tien_mat' ? 'selected' : '' ?>>Tiền mặt</option>
                                                    <option value="chuyen_khoan" <?= $payment['method'] === 'chuyen_khoan' ? 'selected' : '' ?>>Chuyển khoản ngân hàng</option>
                                                </select>
                                            </label>
                                            <button class="button ghost small" type="submit">Cập nhật</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canManageRentals && $payment['status'] === 'chua_thanh_toan'): ?>
                                        <form method="post" style="margin-top:6px">
                                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="payment_received">
                                            <input type="hidden" name="return_page" value="<?= h($page) ?>">
                                            <input type="hidden" name="rental_id" value="<?= h($rentalKey) ?>">
                                            <button class="button secondary small" type="submit">Xác nhận thu tiền</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($review): ?>
                                    <strong><?= (int) $review['rating'] ?>/5</strong>
                                    <?php if ($review['text'] !== ''): ?><div class="cell-sub"><?= h($review['text']) ?></div><?php endif; ?>
                                    <?php if ($canManageRentals): ?><div class="cell-sub"><?= h($review['customer_name']) ?></div><?php endif; ?>
                                <?php elseif (!$canManageRentals && $rental['status'] === 'returned'): ?>
                                    <form method="post" class="review-form">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="submit_review">
                                        <input type="hidden" name="rental_id" value="<?= h($rentalKey) ?>">
                                        <label class="field"><span>Điểm</span><select name="rating" required><option value="">Chọn</option><?php for ($ratingOption = 5; $ratingOption >= 1; $ratingOption--): ?><option value="<?= $ratingOption ?>"><?= $ratingOption ?>/5</option><?php endfor; ?></select></label>
                                        <label class="field"><span>Nhận xét</span><textarea name="review_text" maxlength="2000" rows="2" placeholder="Chia sẻ trải nghiệm"></textarea></label>
                                        <button class="button secondary small" type="submit">Gửi đánh giá</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($canManageRentals && $rental['status'] === 'pending'): ?>
                                    <form method="post" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="rental_status">
                                        <input type="hidden" name="return_page" value="<?= h($page) ?>">
                                        <input type="hidden" name="rental_id" value="<?= h($rentalKey) ?>">
                                        <button class="button small" name="status" value="confirmed">Xác nhận</button>
                                        <button class="button danger small" name="status" value="rejected">Từ chối</button>
                                    </form>
                                <?php elseif ($rental['status'] === 'confirmed' && ($canManageRentals || ($user && $rental['user_id'] === $user['id']))): ?>
                                    <form method="post" class="inline-form" onsubmit="return confirm('Xác nhận xe đã được trả?')">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="rental_status">
                                        <input type="hidden" name="return_page" value="<?= h($page) ?>">
                                        <input type="hidden" name="rental_id" value="<?= h($rentalKey) ?>">
                                        <button class="button secondary small" name="status" value="returned">Xác nhận trả xe</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

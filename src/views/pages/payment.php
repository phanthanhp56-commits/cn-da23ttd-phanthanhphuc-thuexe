<?php
$paymentMethod = $checkoutPayment['method'];
$isBankTransfer = $paymentMethod === 'chuyen_khoan';
$orderStatusText = $checkoutRental['status'] === 'pending'
    ? 'Đơn thuê đang chờ nhân viên xác nhận.'
    : 'Đơn thuê đã được xác nhận.';
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">HOÀN TẤT ĐẶT XE</div>
        <h1><?= $isBankTransfer ? 'Thanh toán chuyển khoản' : 'Thanh toán tiền mặt' ?></h1>
        <p>Hướng dẫn thanh toán cho đơn thuê <?= h($checkoutRental['code']) ?>.</p>
    </div>
    <a class="button ghost" href="index.php?page=history">← Lịch sử thuê</a>
</div>

<div class="payment-layout">
    <section class="panel payment-instructions">
        <div class="payment-icon" aria-hidden="true"><?= $isBankTransfer ? '▤' : '₫' ?></div>
        <div class="eyebrow"><?= $isBankTransfer ? 'CHUYỂN KHOẢN NGÂN HÀNG' : 'THANH TOÁN TRỰC TIẾP' ?></div>
        <h2><?= $isBankTransfer ? 'Thông tin nhận thanh toán' : 'Bạn thanh toán khi nhận xe' ?></h2>
        <?php if ($isBankTransfer): ?>
            <p>Vui lòng chuyển khoản sau khi đơn được nhân viên xác nhận. Ghi đúng nội dung để nhân viên đối chiếu giao dịch.</p>
            <dl class="payment-details">
                <div><dt>Ngân hàng</dt><dd>MB Bank</dd></div>
                <div><dt>Số tài khoản</dt><dd>0702993182</dd></div>
                <div><dt>Chủ tài khoản</dt><dd>Phan Thanh Phuc</dd></div>
                <div><dt>Số tiền</dt><dd><?= number_format($checkoutPayment['amount'], 0, ',', '.') ?> ₫</dd></div>
                <div><dt>Nội dung chuyển khoản</dt><dd><?= h($checkoutRental['code']) ?></dd></div>
            </dl>
            <div class="payment-qr">
                <img src="assets/images/payment-qr.jpg" alt="Mã QR VietQR chuyển khoản đến tài khoản MB Bank 0702993182">
                <p>Quét mã bằng ứng dụng ngân hàng. Kiểm tra đúng người nhận, số tiền và nhập mã đơn <strong><?= h($checkoutRental['code']) ?></strong> nếu nội dung chưa được điền tự động.</p>
            </div>
        <?php else: ?>
            <p>Thanh toán bằng tiền mặt cho nhân viên khi nhận xe. Bạn chưa cần thanh toán trực tuyến.</p>
            <div class="payment-notice">
                <strong>Số tiền cần thanh toán</strong>
                <span><?= number_format($checkoutPayment['amount'], 0, ',', '.') ?> ₫</span>
            </div>
        <?php endif; ?>
        <div class="payment-notice">
            <strong>Trạng thái đơn</strong>
            <span><?= h($orderStatusText) ?></span>
        </div>
        <p class="payment-footnote">Hệ thống chưa tự động ghi nhận thanh toán. Nhân viên sẽ xác nhận sau khi nhận tiền hoặc kiểm tra giao dịch.</p>
    </section>

    <aside class="panel payment-summary">
        <div class="eyebrow">TÓM TẮT ĐƠN THUÊ</div>
        <h2><?= h($checkoutVehicle['name'] ?? 'Xe đã xóa') ?></h2>
        <dl class="payment-details">
            <div><dt>Mã đơn</dt><dd><?= h($checkoutRental['code']) ?></dd></div>
            <div><dt>Ngày nhận xe</dt><dd><?= h(date('d/m/Y', strtotime($checkoutRental['start_date']))) ?></dd></div>
            <div><dt>Ngày trả xe</dt><dd><?= h(date('d/m/Y', strtotime($checkoutRental['end_date']))) ?></dd></div>
            <div><dt>Phương thức</dt><dd><?= $isBankTransfer ? 'Chuyển khoản ngân hàng' : 'Tiền mặt' ?></dd></div>
        </dl>
        <div class="payment-total">
            <span>Tổng thanh toán</span>
            <strong><?= number_format($checkoutPayment['amount'], 0, ',', '.') ?> ₫</strong>
        </div>
        <a class="button secondary" href="index.php?page=history">Xem đơn thuê của tôi</a>
    </aside>
</div>

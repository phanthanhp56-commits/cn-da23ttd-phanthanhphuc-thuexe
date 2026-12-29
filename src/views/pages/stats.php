<div class="page-heading"><div><div class="eyebrow">HIỆU SUẤT KINH DOANH</div><h1>Thống kê đội xe</h1><p>Tổng quan số lượng xe, lượt thuê và doanh thu đã thu.</p></div></div>
                    <div class="stats-grid"><div class="stat-card"><div class="stat-top"><span>Tổng số xe</span><span class="stat-icon">▰</span></div><div class="stat-value"><?= $fleetCount ?></div><div class="stat-note"><?= $availableCount ?> sẵn sàng · <?= $fleetCount - $availableCount ?> bảo dưỡng</div></div><div class="stat-card"><div class="stat-top"><span>Tổng lượt thuê</span><span class="stat-icon">▤</span></div><div class="stat-value"><?= $rentalCount ?></div><div class="stat-note"><?= count(array_filter($store['rentals'], static fn (array $r): bool => $r['status'] === 'returned')) ?> lượt đã hoàn tất</div></div><div class="stat-card"><div class="stat-top"><span>Doanh thu đã thu</span><span class="stat-icon">₫</span></div><div class="stat-value" style="font-size:21px"><?= number_format($revenue, 0, ',', '.') ?> ₫</div><div class="stat-note">Từ các khoản đã xác nhận thanh toán</div></div><div class="stat-card"><div class="stat-top"><span>Đơn chờ xác nhận</span><span class="stat-icon">◷</span></div><div class="stat-value"><?= $pendingCount ?></div><div class="stat-note">Cần xử lý trong mục đơn thuê</div></div></div>
                    <?php
                    $monthly = [];
                    for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
                        $monthKey = date('Y-m', strtotime(date('Y-m-01') . " -$monthOffset months"));
                        $monthly[$monthKey] = 0;
                    }
                    foreach ($paymentByRental as $payment) {
                        if ($payment['status'] !== 'da_thanh_toan' || !$payment['paid_at']) {
                            continue;
                        }
                        $monthKey = date('Y-m', strtotime($payment['paid_at']));
                        if (array_key_exists($monthKey, $monthly)) {
                            $monthly[$monthKey] += $payment['amount'];
                        }
                    }
                    $maxMonthly = max(1, ...array_values($monthly));
                    ?>
                    <section class="panel"><div class="panel-head"><h2>Doanh thu 6 tháng gần nhất</h2><span class="muted" style="font-size:11px">Đơn vị: VNĐ</span></div><div class="chart-bars"><?php foreach ($monthly as $monthKey => $amount): ?><div class="chart-column"><span class="chart-value"><?= $amount ? h(number_format($amount / 1000000, 1, ',', '.')) . ' tr' : '—' ?></span><div class="chart-bar" style="height:<?= max(3, (int) round($amount / $maxMonthly * 130)) ?>px"></div><span class="chart-label"><?= h(date('m/Y', strtotime($monthKey . '-01'))) ?></span></div><?php endforeach; ?></div></section>
                    <section class="panel"><div class="panel-head"><h2>Tình trạng đội xe</h2></div><div style="display:flex;gap:24px;flex-wrap:wrap"><span><span class="badge available">Sẵn sàng</span> &nbsp;<?= $availableCount ?> xe</span><span><span class="badge maintenance">Bảo dưỡng</span> &nbsp;<?= $fleetCount - $availableCount ?> xe</span><span><span class="badge confirmed">Đơn đang xác nhận</span> &nbsp;<?= count(array_filter($store['rentals'], static fn (array $r): bool => $r['status'] === 'confirmed')) ?> đơn</span></div></section>

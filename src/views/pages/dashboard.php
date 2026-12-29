<div class="page-heading"><div><div class="eyebrow"><?= $isAdmin ? 'BẢNG ĐIỀU KHIỂN' : 'KHÔNG GIAN CỦA BẠN' ?></div><h1><?= $isAdmin ? 'Tổng quan đội xe' : 'Xin chào, ' . h($user['name']) . ' 👋' ?></h1><p><?= $isAdmin ? 'Theo dõi hoạt động và hiệu suất đội xe của bạn.' : 'Sẵn sàng cho một hành trình thật thoải mái?' ?></p></div><?php if (!$isAdmin): ?><a class="button" href="index.php?page=vehicles">Khám phá xe <span>→</span></a><?php endif; ?></div>
                    <?php if ($user['role'] === 'customer'): ?>
                        <section class="service-intro" aria-labelledby="service-intro-title">
                            <div class="service-intro-copy">
                                <div class="service-intro-eyebrow">DỊCH VỤ THUÊ XE AUTOFLEET</div>
                                <h2 id="service-intro-title">Chủ động hành trình, thoải mái khám phá</h2>
                                <p>Dễ dàng chọn xe phù hợp, đặt lịch trực tuyến và theo dõi đơn thuê ngay trong tài khoản của bạn.</p>
                                <a class="button service-intro-button" href="index.php?page=vehicles">Chọn xe cho chuyến đi <span>→</span></a>
                            </div>
                            <div class="service-benefits">
                                <div class="service-benefit"><span class="service-benefit-icon" aria-hidden="true">▰</span><div><strong>Nhiều lựa chọn</strong><span>Tìm xe theo nhu cầu và ngân sách.</span></div></div>
                                <div class="service-benefit"><span class="service-benefit-icon" aria-hidden="true">◷</span><div><strong>Đặt lịch thuận tiện</strong><span>Chọn ngày thuê và gửi yêu cầu trực tuyến.</span></div></div>
                                <div class="service-benefit"><span class="service-benefit-icon" aria-hidden="true">✓</span><div><strong>Theo dõi dễ dàng</strong><span>Kiểm tra trạng thái đơn thuê bất cứ lúc nào.</span></div></div>
                            </div>
                        </section>
                    <?php endif; ?>
                    <div class="stats-grid">
                        <div class="stat-card"><div class="stat-top"><span>Tổng số xe</span><span class="stat-icon">▰</span></div><div class="stat-value"><?= $fleetCount ?></div><div class="stat-note"><?= $availableCount ?> xe đang sẵn sàng</div></div>
                        <div class="stat-card"><div class="stat-top"><span><?= $isAdmin ? 'Tổng lượt thuê' : 'Đơn thuê của bạn' ?></span><span class="stat-icon">▤</span></div><div class="stat-value"><?= $isAdmin ? $rentalCount : count($visibleRentals) ?></div><div class="stat-note"><?= $isAdmin ? $pendingCount . ' đơn đang chờ xử lý' : count(array_filter($visibleRentals, static fn (array $r): bool => $r['status'] === 'pending')) . ' đơn đang chờ xác nhận' ?></div></div>
                        <div class="stat-card"><div class="stat-top"><span><?= $isAdmin ? 'Khách hàng' : 'Xe khả dụng' ?></span><span class="stat-icon"><?= $isAdmin ? '♙' : '✦' ?></span></div><div class="stat-value"><?= $isAdmin ? count(array_filter($store['users'], static fn (array $account): bool => $account['role'] === 'customer')) : $availableCount ?></div><div class="stat-note"><?= $isAdmin ? 'Tài khoản khách hàng' : 'Sẵn sàng cho chuyến đi mới' ?></div></div>
                        <div class="stat-card"><div class="stat-top"><span><?= $isAdmin ? 'Doanh thu cơ bản' : 'Chi tiêu hoàn tất' ?></span><span class="stat-icon">₫</span></div><div class="stat-value" style="font-size:21px"><?= number_format($isAdmin ? $revenue : array_sum(array_map(static fn (array $r): int => $r['status'] === 'returned' ? (int) $r['total'] : 0, $visibleRentals)), 0, ',', '.') ?><span style="font-size:12px"> ₫</span></div><div class="stat-note">Từ các đơn đã trả xe</div></div>
                    </div>
                    <div class="dashboard-grid">
                        <section class="panel"><div class="panel-head"><h2><?= $isAdmin ? 'Đơn thuê gần đây' : 'Lịch thuê gần đây' ?></h2><a href="index.php?page=<?= $isAdmin ? 'rentals' : 'history' ?>">Xem tất cả →</a></div>
                            <?php $recentRentals = array_slice(array_reverse($visibleRentals), 0, 5); ?>
                            <?php if (!$recentRentals): ?><div class="empty"><strong>Chưa có đơn thuê nào</strong>Đơn thuê của bạn sẽ hiển thị tại đây.</div><?php else: ?>
                                <div class="table-wrap"><table><thead><tr><th>Mã đơn</th><?php if ($isAdmin): ?><th>Khách hàng</th><?php endif; ?><th>Xe</th><th>Ngày thuê</th><th>Trạng thái</th></tr></thead><tbody>
                                <?php foreach ($recentRentals as $rental): $vehicle = $vehicleById[$rental['vehicle_id']] ?? null; $customer = $userById[$rental['user_id']] ?? null; ?>
                                    <tr><td class="cell-title">#<?= h(strtoupper(substr($rental['id'], -6))) ?></td><?php if ($isAdmin): ?><td><?= h($customer['name'] ?? '—') ?></td><?php endif; ?><td><?= h($vehicle['name'] ?? 'Xe đã xóa') ?></td><td><?= h(date('d/m', strtotime($rental['start_date']))) ?> – <?= h(date('d/m/Y', strtotime($rental['end_date']))) ?></td><td><span class="badge <?= h($rental['status']) ?>"><?= h($statusLabels[$rental['status']] ?? $rental['status']) ?></span></td></tr>
                                <?php endforeach; ?>
                                </tbody></table></div>
                            <?php endif; ?>
                        </section>
                        <section class="panel"><div class="panel-head"><h2>Đội xe hiện tại</h2><a href="index.php?page=vehicles">Xem đội xe →</a></div>
                            <?php foreach (array_slice($store['vehicles'], 0, 4) as $vehicle): ?><div style="display:flex;align-items:center;gap:11px;padding:10px 0;border-bottom:1px solid #f0f2f0"><div class="avatar" style="border-radius:10px;background:#f0f5f1">🚘</div><div style="flex:1"><div class="cell-title"><?= h($vehicle['name']) ?></div><div class="cell-sub"><?= h($vehicle['plate']) ?> · <?= number_format((int) $vehicle['price'], 0, ',', '.') ?> ₫/ngày</div></div><span class="badge <?= h($vehicle['status']) ?>"><?= $vehicle['status'] === 'available' ? 'Sẵn sàng' : 'Bảo dưỡng' ?></span></div><?php endforeach; ?>
                        </section>
                    </div>

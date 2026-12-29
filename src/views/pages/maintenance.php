<div class="page-heading">
    <div>
        <div class="eyebrow">VẬN HÀNH ĐỘI XE</div>
        <h1>Bảo trì xe</h1>
        <p>Ghi nhận công việc, chi phí và tình trạng bảo dưỡng của từng xe.</p>
    </div>
</div>

<section class="panel">
    <div class="panel-head"><h2>Tạo hồ sơ bảo trì</h2></div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="maintenance_start">
        <input type="hidden" name="return_page" value="maintenance">
        <div class="form-grid">
            <label class="field">
                <span>Xe</span>
                <select name="vehicle_id" required>
                    <option value="">Chọn xe</option>
                    <?php foreach ($store['vehicles'] as $vehicle): ?>
                        <option value="<?= h($vehicle['id']) ?>" <?= $vehicle['status'] === 'rented' ? 'disabled' : '' ?>>
                            <?= h($vehicle['name']) ?> · <?= h($vehicle['plate']) ?><?= $vehicle['status'] === 'rented' ? ' · Đang thuê' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Ngày bắt đầu</span>
                <input type="date" name="start_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
            </label>
            <label class="field">
                <span>Chi phí (₫)</span>
                <input type="number" name="maintenance_cost" min="0" step="0.01" value="0" required>
            </label>
            <label class="field full">
                <span>Mô tả công việc</span>
                <textarea name="description" maxlength="2000" rows="3" required placeholder="Ví dụ: thay dầu, kiểm tra phanh..."></textarea>
            </label>
        </div>
        <button class="button" type="submit" style="margin-top:15px">Bắt đầu bảo trì</button>
    </form>
</section>

<section class="panel">
    <div class="panel-head"><h2>Lịch sử bảo trì</h2></div>
    <?php if (!$maintenanceRecords): ?>
        <div class="empty"><strong>Chưa có hồ sơ bảo trì</strong>Các đợt bảo dưỡng sẽ hiển thị tại đây.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Xe</th>
                        <th>Công việc</th>
                        <th>Chi phí</th>
                        <th>Bắt đầu</th>
                        <th>Hoàn tất</th>
                        <th>Người ghi nhận</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenanceRecords as $record): ?>
                        <tr>
                            <td><div class="cell-title"><?= h($record['ten_xe']) ?></div><div class="cell-sub"><?= h($record['bien_so']) ?></div></td>
                            <td><?= h($record['mo_ta']) ?></td>
                            <td><?= number_format((float) $record['chi_phi'], 0, ',', '.') ?> ₫</td>
                            <td><?= h(date('d/m/Y', strtotime($record['ngay_bat_dau']))) ?></td>
                            <td><?= $record['ngay_hoan_tat'] ? h(date('d/m/Y', strtotime($record['ngay_hoan_tat']))) : '—' ?></td>
                            <td><?= h($record['nguoi_tao']) ?></td>
                            <td><span class="badge <?= $record['trang_thai'] === 'dang_bao_tri' ? 'maintenance' : 'returned' ?>"><?= $record['trang_thai'] === 'dang_bao_tri' ? 'Đang bảo trì' : 'Hoàn tất' ?></span></td>
                            <td>
                                <?php if ($record['trang_thai'] === 'dang_bao_tri'): ?>
                                    <form method="post" onsubmit="return confirm('Xác nhận hoàn tất bảo trì và đưa xe về trạng thái sẵn sàng?')">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="maintenance_complete">
                                        <input type="hidden" name="return_page" value="maintenance">
                                        <input type="hidden" name="maintenance_id" value="<?= h($record['id']) ?>">
                                        <button class="button secondary small" type="submit">Hoàn tất</button>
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
    <?php endif; ?>
</section>
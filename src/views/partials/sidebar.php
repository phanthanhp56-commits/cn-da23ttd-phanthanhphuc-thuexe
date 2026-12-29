<aside class="sidebar" id="sidebar">
    <a class="brand" href="index.php?page=dashboard">
        <span class="brand-mark" aria-hidden="true">A</span>
        <span>AutoFleet<small>QUẢN LÝ ĐỘI XE</small></span>
    </a>

    <div class="nav-label">Không gian làm việc</div>
    <nav class="nav" aria-label="Điều hướng chính">
        <?php foreach ($navItems as $navPage => $navLabel): ?>
            <a href="index.php?page=<?= h($navPage) ?>"
               class="<?= $page === $navPage ? 'active' : '' ?>"
               <?= $page === $navPage ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true"><?= [
                    'dashboard' => '⌂',
                    'vehicles' => '▰',
                    'rentals' => '▤',
                    'customers' => '♙',
                    'history' => '◷',
                    'stats' => '▥',
                    'maintenance' => '⚙',
                ][$navPage] ?? '•' ?></span>
                <span><?= h($navLabel) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="side-bottom">
        <div class="help-card">
            <strong><?= $isAdmin ? 'Quản lý đội xe' : 'AutoFleet' ?></strong>
            <span><?= $isAdmin || $isStaff ? 'Theo dõi hoạt động thuê xe' : 'Sẵn sàng cho hành trình mới' ?></span>
        </div>

        <div class="account">
            <div class="avatar">
                <?= h(mb_substr($user['name'], 0, 1, 'UTF-8')) ?>
            </div>

            <div style="flex:1;min-width:0">
                <div class="account-name"><?= h($user['name']) ?></div>
                <div class="account-meta">
                    <?= $isAdmin ? 'Quản lý' : ($isStaff ? 'Nhân viên' : 'Khách hàng') ?>
                </div>
            </div>

            <form method="post" class="logout-form">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="button ghost small logout-button"
                        title="Đăng xuất" aria-label="Đăng xuất">
                    <span aria-hidden="true">↗</span>
                    <span>Đăng xuất</span>
                </button>
            </form>
        </div>
    </div>
</aside>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AutoFleet - Thue xe tu hanh thong minh</title>
    <link rel="stylesheet" href="assets/css/style.css?v=20261127">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main">
        <?php require __DIR__ . '/partials/header.php'; ?>
        <div class="content">
            <?php require __DIR__ . '/partials/flash.php'; ?>
            <?php
            if ($page === 'rentals' || $page === 'history') {
                require __DIR__ . '/pages/rentals.php';
            } elseif ($page === 'maintenance' && !$isAdmin && !$isStaff) {
                require __DIR__ . '/pages/not-found.php';
            } elseif ($page === 'customers' && !$isAdmin && !$isStaff) {
                require __DIR__ . '/pages/not-found.php';
            } elseif ($page === 'stats' && !$isAdmin) {
                require __DIR__ . '/pages/not-found.php';
            } else {
                require __DIR__ . '/pages/' . $page . '.php';
            }
            ?>
        </div>
    </main>
</div>
<?php if ($user['role'] === 'customer'): ?>
    <?php require __DIR__ . '/partials/booking-modal.php'; ?>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
</body>
</html>
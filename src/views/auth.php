
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AutoFleet - Thuê xe tự hành thông minh</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="auth-wrap">

    <!-- Phần giới thiệu -->
    <section class="auth-side">
        <a class="auth-brand" href="index.php">
            <span style="color:#9ce1b6">◆</span> AutoFleet
        </a>

        <div class="auth-copy">
            <div class="eyebrow" style="color:#a7e4ba">
                DI CHUYỂN THÔNG MINH HƠN
            </div>

            <h1>Tương lai của thuê xe tự hành bắt đầu từ đây.</h1>

            <p>
                Đặt xe dễ dàng, theo dõi hành trình thuận tiện.
                Một nền tảng thông minh cho mọi chuyến đi.
            </p>

            <div class="auth-feature">
                <span>✦</span>
                <span>Đội xe điện hiện đại, sẵn sàng cho mọi hành trình</span>
            </div>

            <div class="auth-feature">
                <span>✦</span>
                <span>Đặt xe trực tuyến, quản lý lịch thuê dễ dàng</span>
            </div>

            <div class="auth-service">
                <strong>Thuê xe thuận tiện chỉ với 3 bước</strong>
                <div class="auth-service-steps">
                    <div><span>01</span>Chọn xe phù hợp</div>
                    <div><span>02</span>Gửi lịch thuê</div>
                    <div><span>03</span>Theo dõi đơn xe</div>
                </div>
            </div>
        </div>

        <div style="font-size:11px;color:#b9d6c3;position:relative;z-index:1">
            © <?= date('Y') ?> AutoFleet · Nền tảng quản lý đội xe thông minh
        </div>
    </section>


    <!-- Phần đăng nhập -->
    <section class="auth-card-wrap">
        <div class="auth-card">

            <?php if ($flash): ?>
                <div class="flash <?= h($flash['type'] === 'error' ? 'error' : '') ?>">
                    <?= h($flash['message']) ?>
                </div>
            <?php endif; ?>


            <!-- Các tab -->
            <div class="auth-tabs" role="tablist" aria-label="Chọn loại tài khoản">

                <button type="button"
                        class="active"
                        data-tab="customer"
                        role="tab"
                        aria-selected="true">
                    Khách hàng
                </button>

                <button type="button"
                        data-tab="staff"
                        role="tab"
                        aria-selected="false">
                    Nhân viên
                </button>

                <button type="button"
                        data-tab="admin"
                        role="tab"
                        aria-selected="false">
                    Quản lý
                </button>

                <button type="button"
                        data-tab="register"
                        role="tab"
                        aria-selected="false">
                    Đăng ký
                </button>

            </div>


            <!-- 1. Đăng nhập khách hàng -->
            <div class="auth-panel" data-auth-panel="customer">

                <h2>Đăng nhập khách hàng</h2>
                <p>Đăng nhập để tìm và đặt xe cho hành trình của bạn.</p>

                <form class="auth-form" method="post">

                    <input type="hidden" name="csrf_token"
                           value="<?= h($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="login_role" value="customer">

                    <div class="field">
                        <label>Email</label>
                        <input type="email" name="email"
                               placeholder="ban@email.com" required>
                    </div>

                    <div class="field">
                        <label>Mật khẩu</label>
                        <input type="password" name="password"
                               placeholder="Nhập mật khẩu" required>
                    </div>

                    <button class="button" type="submit">
                        Đăng nhập <span>→</span>
                    </button>

                </form>
            </div>


            <!-- 2. Đăng nhập nhân viên -->
            <div class="auth-panel" data-auth-panel="staff" hidden>

                <h2>Đăng nhập nhân viên</h2>
                <p>Dành riêng cho nhân viên hỗ trợ thuê xe và xử lý đơn thuê.</p>

                <form class="auth-form" method="post">

                    <input type="hidden" name="csrf_token"
                           value="<?= h($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="login_role" value="staff">

                    <div class="field">
                        <label>Email nhân viên</label>
                        <input type="email" name="email"
                               placeholder="Nhập email nhân viên" required>
                    </div>

                    <div class="field">
                        <label>Mật khẩu</label>
                        <input type="password" name="password"
                               placeholder="Nhập mật khẩu" required>
                    </div>

                    <button class="button" type="submit">
                        Đăng nhập nhân viên <span>→</span>
                    </button>

                </form>
            </div>


            <!-- 3. Đăng nhập quản lý -->
            <div class="auth-panel" data-auth-panel="admin" hidden>

                <h2>Đăng nhập quản lý</h2>
                <p>Dành riêng cho người quản lý hệ thống và đội xe.</p>

                <form class="auth-form" method="post">

                    <input type="hidden" name="csrf_token"
                           value="<?= h($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="login_role" value="admin">

                    <div class="field">
                        <label>Email quản lý</label>
                        <input type="email" name="email"
                               placeholder="Nhập email quản lý" required>
                    </div>

                    <div class="field">
                        <label>Mật khẩu</label>
                        <input type="password" name="password"
                               placeholder="Nhập mật khẩu" required>
                    </div>

                    <button class="button" type="submit">
                        Đăng nhập quản lý <span>→</span>
                    </button>

                </form>
            </div>


            <!-- 4. Đăng ký tài khoản -->
            <div class="auth-panel" data-auth-panel="register" hidden>

                <h2>Tạo tài khoản mới</h2>
                <p>Đăng ký để tìm và đặt chiếc xe phù hợp.</p>

                <form class="auth-form" method="post">

                    <input type="hidden" name="csrf_token"
                           value="<?= h($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="register">

                    <div class="field">
                        <label>Họ và tên</label>
                        <input name="name"
                               placeholder="Nguyễn Văn An" required>
                    </div>

                    <div class="field">
                        <label>Email</label>
                        <input type="email" name="email"
                               placeholder="ban@email.com" required>
                    </div>

                    <div class="field">
                        <label>Số điện thoại</label>
                        <input type="tel" name="phone"
                               placeholder="09xx xxx xxx">
                    </div>

                    <div class="field">
                        <label>Mật khẩu (ít nhất 6 ký tự)</label>
                        <input type="password" name="password"
                               minlength="6" required>
                    </div>

                    <button class="button" type="submit">
                        Tạo tài khoản <span>→</span>
                    </button>

                </form>
            </div>

        </div>
    </section>

</div>

<script src="assets/js/app.js" defer></script>

</body>
</html>

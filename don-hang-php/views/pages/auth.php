<main class="auth-screen">
    <section class="auth-card" aria-labelledby="auth-title">
        <a class="auth-brand" href="<?= e(pageUrl('login')) ?>">
            <span class="brandmark"><?= icon('box') ?></span>
            <span class="brand-name">Quản lí đơn hàng</span>
        </a>
        <h1 id="auth-title"><?= e($title) ?></h1>
        <?php if ($flash): ?>
            <p class="notice success auth-notice" role="status"><?= e($flash) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="form-error server-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <?php if ($page === 'login'): ?>
        <form class="auth-form" method="post" action="<?= e(pageUrl('login')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="login">
            <div class="form-field">
                <label for="username">Tên đăng nhập</label>
                <input id="username" name="username" maxlength="50" autocomplete="username" required value="<?= e($values['username'] ?? '') ?>">
            </div>
            <div class="form-field">
                <div class="auth-label-row"><label for="password">Mật khẩu</label><a href="<?= e(pageUrl('forgot-password')) ?>">Quên mật khẩu?</a></div>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn primary auth-submit" type="submit">Đăng nhập <?= icon('chevron') ?></button>
        </form>
        <p class="auth-switch">Chưa có tài khoản? <a href="<?= e(pageUrl('register')) ?>">Đăng ký</a></p>
        <?php elseif ($page === 'register'): ?>
        <form class="auth-form" method="post" action="<?= e(pageUrl('register')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="register">
            <div class="form-field"><label for="full-name">Họ và tên</label><input id="full-name" name="ho_ten" maxlength="100" autocomplete="name" value="<?= e($values['ho_ten'] ?? '') ?>" required></div>
            <div class="form-field"><label for="register-username">Tên đăng nhập</label><input id="register-username" name="username" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.\-]{3,50}" autocomplete="username" value="<?= e($values['username'] ?? '') ?>" required><small class="form-help">Chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.</small></div>
            <div class="form-field"><label for="register-email">Email</label><input type="email" id="register-email" name="email" maxlength="150" autocomplete="email" value="<?= e($values['email'] ?? '') ?>" required></div>
            <div class="form-field"><label for="register-password">Mật khẩu</label><input type="password" id="register-password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required><small class="form-help">Từ 8 đến 72 ký tự.</small></div>
            <div class="form-field"><label for="password-confirmation">Nhập lại mật khẩu</label><input type="password" id="password-confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required></div>
            <p class="auth-help">Tài khoản đăng ký mới được cấp quyền nhân viên.</p>
            <button class="btn primary auth-submit" type="submit">Tạo tài khoản</button>
        </form>
        <p class="auth-switch">Đã có tài khoản? <a href="<?= e(pageUrl('login')) ?>">Đăng nhập</a></p>
        <?php elseif ($page === 'forgot-password'): ?>
        <p class="auth-help">Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.</p>
        <form class="auth-form" method="post" action="<?= e(pageUrl('forgot-password')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="forgot_password">
            <div class="form-field"><label for="recovery-email">Email tài khoản</label><input type="email" id="recovery-email" name="email" maxlength="150" autocomplete="email" value="<?= e($values['email'] ?? '') ?>" required></div>
            <button class="btn primary auth-submit" type="submit">Gửi liên kết đặt lại</button>
        </form>
        <div class="auth-mailbox-note"><strong>Hộp thư thử nghiệm trên máy</strong><p>Thư được lưu trong thư mục <code>storage/mail</code> của dự án. Mở tệp <code>.txt</code> mới nhất để lấy liên kết. Bản này không gửi email ra ngoài.</p></div>
        <p class="auth-switch"><a href="<?= e(pageUrl('login')) ?>">Quay lại đăng nhập</a></p>
        <?php elseif ($page === 'reset-password'): ?>
        <?php if (!$resetValid): ?>
            <p class="form-error server-error" role="alert">Liên kết không hợp lệ, đã sử dụng hoặc đã hết hạn.</p>
            <a class="btn primary auth-submit" href="<?= e(pageUrl('forgot-password')) ?>">Yêu cầu liên kết mới</a>
        <?php else: ?>
            <p class="auth-help">Đặt mật khẩu mới cho tài khoản của bạn.</p>
            <form class="auth-form" method="post" action="<?= e(pageUrl('reset-password', ['token' => $resetToken])) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="token" value="<?= e($resetToken) ?>">
                <div class="form-field"><label for="new-password">Mật khẩu mới</label><input type="password" id="new-password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required><small class="form-help">Từ 8 đến 72 ký tự.</small></div>
                <div class="form-field"><label for="new-password-confirmation">Nhập lại mật khẩu mới</label><input type="password" id="new-password-confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required></div>
                <button class="btn primary auth-submit" type="submit">Lưu mật khẩu mới</button>
            </form>
        <?php endif; ?>
        <p class="auth-switch"><a href="<?= e(pageUrl('login')) ?>">Quay lại đăng nhập</a></p>
        <?php endif; ?>
    </section>
</main>

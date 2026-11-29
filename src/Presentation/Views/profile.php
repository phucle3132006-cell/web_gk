<div class="profile-shell">
<aside class="profile-nav"><nav aria-label="Khu vực cá nhân"><a href="<?= e(page('classes')) ?>">Lớp của tôi</a><a href="<?= e(page('profile')) ?>" aria-current="page">Hồ sơ cá nhân</a></nav></aside>
<div class="profile-content">
<h1><span class="feature-icon" aria-hidden="true">♙</span> Hồ sơ cá nhân</h1>
<div class="profile-grid">
    <section class="card">
        <h2><span class="feature-icon" aria-hidden="true">♙</span> Thông tin cá nhân</h2>
        <form method="post" action="<?= e(page('profile')) ?>">
            <?= csrf() ?>
            <label class="field" for="profile-name">Họ và tên</label>
            <input id="profile-name" name="full_name" value="<?= e($user['full_name']) ?>" maxlength="120" required>
            <dl>
                <dt>Tên đăng nhập</dt><dd><?= e($user['username']) ?></dd>
                <dt>Vai trò</dt><dd><?= $user['role'] === 'TEACHER' ? 'Giáo viên' : 'Học sinh' ?></dd>
                <dt>Gmail hiện tại</dt><dd><?= e(substr($user['gmail'], 0, 3) . '••••@gmail.com') ?></dd>
            </dl>
            <button class="submit" name="action" value="name">Lưu họ tên</button>
        </form>
    </section>
    <section class="card">
        <h2><span class="feature-icon" aria-hidden="true">✉</span> Đổi Gmail</h2>
        <form method="post" action="<?= e(page('profile')) ?>">
            <?= csrf() ?>
            <?php if (isset($_SESSION['gmail_id'])): ?>
                <p class="hint">Nhập mã gửi đến Gmail cũ để đổi sang <strong><?= e($_SESSION['new_gmail']) ?></strong>.</p>
                <?php $until = (int) $_SESSION['gmail_until']; $prefix = 'gmail'; require __DIR__ . '/auth/otp.php'; ?>
                <button class="submit spaced" name="action" value="gmail_verify">Xác nhận đổi Gmail</button>
            <?php else: ?>
                <label class="field" for="new-gmail">Gmail mới</label>
                <input id="new-gmail" name="gmail" type="email" required>
                <p class="hint">Mã xác nhận sẽ được gửi đến Gmail cũ.</p>
                <button class="submit" name="action" value="gmail_start">Gửi mã</button>
            <?php endif; ?>
        </form>
    </section>
    <section class="card">
        <h2><span class="feature-icon" aria-hidden="true">⚿</span> Đổi mật khẩu</h2>
        <form method="post" action="<?= e(page('profile')) ?>">
            <?= csrf() ?>
            <label class="field" for="current-password">Mật khẩu hiện tại</label>
            <div class="password"><input id="current-password" name="current_password" type="password" autocomplete="current-password" required><button type="button" data-password="current-password" aria-controls="current-password" aria-pressed="false">Hiện</button></div>
            <?php require __DIR__ . '/auth/new-password.php'; ?>
            <button class="submit spaced" name="action" value="password">Lưu mật khẩu</button>
        </form>
    </section>
</div>
</div>
</div>

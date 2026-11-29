<div class="auth-heading"><span class="feature-icon" aria-hidden="true">🎓︎</span><h2>Đăng nhập</h2></div>
<form method="post" action="<?= e(page('login')) ?>">
    <?= csrf() ?>
    <?php require __DIR__ . '/roles.php'; ?>
    <label class="field" for="login-username">Tên đăng nhập</label>
    <input id="login-username" name="username" placeholder="Nhập tên đăng nhập" autocomplete="username" value="<?= e($old['username'] ?? '') ?>" required>
    <label class="field" for="login-password">Mật khẩu</label>
    <div class="password">
        <input id="login-password" name="password" type="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
        <button type="button" data-password="login-password" aria-controls="login-password" aria-pressed="false">Hiện</button>
    </div>
    <button class="submit spaced" name="action" value="login">Đăng nhập</button>
    <a class="text-button recovery" href="<?= e(page('reset')) ?>#reset">Quên mật khẩu?</a>
</form>
<p class="register auth-divider">Chưa có tài khoản?</p>
<a class="outline-button" href="<?= e(page('register')) ?>#register">Đăng ký</a>

<div class="auth-heading"><span class="feature-icon" aria-hidden="true">♙</span><h2>Đăng ký</h2></div>
<form method="post" action="<?= e(page('register')) ?>">
    <?= csrf() ?>
    <label class="field" for="full-name">Họ và tên</label>
    <input id="full-name" name="full_name" placeholder="Nhập họ và tên" autocomplete="name" maxlength="120" value="<?= e($old['full_name'] ?? '') ?>" required>
    <label class="field" for="register-gmail">Gmail</label>
    <input id="register-gmail" name="gmail" type="email" placeholder="Nhập Gmail" autocomplete="email" value="<?= e($old['gmail'] ?? '') ?>" required>
    <label class="field" for="username">Tên đăng nhập</label>
    <input id="username" name="username" placeholder="Nhập tên đăng nhập" autocomplete="username" minlength="3" maxlength="32" value="<?= e($old['username'] ?? '') ?>" required>
    <label class="field" for="password">Mật khẩu</label>
    <div class="password"><input id="password" name="password" type="password" placeholder="Nhập mật khẩu" autocomplete="new-password" minlength="8" required><button type="button" data-password="password" aria-controls="password" aria-pressed="false">Hiện</button></div>
    <label class="field" for="confirmation">Nhập lại mật khẩu</label>
    <div class="password"><input id="confirmation" name="confirmation" type="password" placeholder="Nhập lại mật khẩu" autocomplete="new-password" minlength="8" required><button type="button" data-password="confirmation" aria-controls="confirmation" aria-pressed="false">Hiện</button></div>
    <label class="field" for="register-role">Vai trò</label>
    <select id="register-role" name="role" required>
        <option value="">Chọn vai trò</option>
        <option value="TEACHER" <?= ($old['role'] ?? '') === 'TEACHER' ? 'selected' : '' ?>>Giáo viên</option>
        <option value="STUDENT" <?= ($old['role'] ?? '') === 'STUDENT' ? 'selected' : '' ?>>Học sinh</option>
    </select>
    <button class="submit spaced" name="action" value="register">Đăng ký</button>
</form>
<p class="register">Đã có tài khoản? <a href="<?= e(page('login')) ?>">Đăng nhập</a></p>

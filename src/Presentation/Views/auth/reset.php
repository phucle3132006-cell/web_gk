<?php $resetStep = !empty($_SESSION['reset_verified']) ? 3 : (isset($_SESSION['reset_id']) ? 2 : 1); ?>
<div class="auth-heading reset-heading"><span class="feature-icon" aria-hidden="true">⚿</span><h2>Khôi phục mật khẩu</h2></div>
<ol class="steps" aria-label="Các bước khôi phục">
    <?php foreach ([1 => 'Gửi mã xác thực', 2 => 'Nhập mã xác thực', 3 => 'Đặt lại mật khẩu'] as $number => $step): ?>
        <li <?= $number === $resetStep ? 'aria-current="step"' : '' ?>><span><?= $number ?></span><?= e($step) ?></li>
    <?php endforeach; ?>
</ol>
<form method="post" action="<?= e(page('reset')) ?>">
    <?= csrf() ?>
    <?php foreach ([1 => 'Gửi mã xác thực', 2 => 'Nhập mã xác thực', 3 => 'Đặt lại mật khẩu'] as $number => $step): ?>
    <section class="step-card <?= $number === $resetStep ? 'current' : '' ?>">
        <h3><span><?= $number ?></span><?= e($step) ?></h3>
        <?php if ($number === $resetStep): ?>
    <?php if ($resetStep === 3): ?>
        <?php require __DIR__ . '/new-password.php'; ?>
        <button class="submit spaced" name="action" value="reset_save">Lưu mật khẩu</button>
    <?php elseif ($resetStep === 2): ?>
        <p>Nhập mã được gửi đến Gmail đã đăng ký.</p>
        <?php $until = (int) $_SESSION['reset_until']; $prefix = 'reset'; require __DIR__ . '/otp.php'; ?>
        <button class="submit spaced" name="action" value="reset_verify">Xác nhận</button>
    <?php else: ?>
        <label class="field" for="reset-gmail">Gmail đã đăng ký</label>
        <input id="reset-gmail" name="gmail" type="email" placeholder="Nhập Gmail của bạn" value="<?= e($old['gmail'] ?? '') ?>" required>
        <button class="submit spaced" name="action" value="reset_start">Gửi mã</button>
    <?php endif; ?>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</form>
<p class="register"><a href="<?= e(page('login')) ?>">Quay lại đăng nhập</a></p>

<label class="field" for="code">Mã xác nhận gồm 4 chữ số</label>
<div class="otp-entry">
    <input id="code" class="code-input" name="code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="one-time-code" required>
    <div class="otp-slots" aria-hidden="true"><span>–</span><span>–</span><span>–</span><span>–</span></div>
</div>
<div class="otp-bar" data-seconds="<?= max(0, $until - time()) ?>">
    <span data-countdown></span>
    <button class="text-button" name="action" value="<?= e($prefix) ?>_resend" formnovalidate <?= $until > time() ? 'disabled' : '' ?>>Gửi lại mã</button>
</div>

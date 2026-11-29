<?php
declare(strict_types=1);

final class Verification
{
    public function __construct(private Store $store, private Accounts $accounts, private MailDelivery $mail) {}

    public function issue(?array $user, string $purpose, ?string $newGmail = null): int
    {
        if (!$user) {
            return 0;
        }
        if ($purpose === 'GMAIL') {
            $newGmail = $this->accounts->gmail($newGmail ?? '');
            if ($this->accounts->byGmail($newGmail)) {
                throw new DomainException('Gmail mới đã được sử dụng hoặc trùng Gmail hiện tại.');
            }
        }
        $code = sprintf('%04d', random_int(0, 9999));
        $id = $this->store->transaction(function () use ($user, $purpose, $newGmail, $code) {
            $now = time();
            $this->store->run('UPDATE users SET created_at = created_at WHERE id = ?', [$user['id']]);
            $latest = $this->store->one('SELECT created_at FROM password_reset_requests WHERE user_id = ? AND purpose = ? AND invalidated_at IS NULL ORDER BY id DESC LIMIT 1', [$user['id'], $purpose]);
            if ($latest && $now - (int) $latest['created_at'] < 60) {
                throw new DomainException('Chờ đủ 60 giây trước khi gửi lại mã.');
            }
            $this->store->run('UPDATE password_reset_requests SET invalidated_at = ? WHERE user_id = ? AND purpose = ? AND completed_at IS NULL', [$now, $user['id'], $purpose]);
            return $this->store->insertId('INSERT INTO password_reset_requests(user_id, purpose, new_gmail, code_digest, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?)', [$user['id'], $purpose, $newGmail, password_hash($code, PASSWORD_DEFAULT), $now, $now + 60]);
        });
        try {
            $this->mail->sendCode($user['gmail'], $code);
        } catch (Throwable $error) {
            $this->store->run('UPDATE password_reset_requests SET invalidated_at = ? WHERE id = ?', [time(), $id]);
            throw $error;
        }
        return $id;
    }

    public function verify(int $id, string $purpose, string $code): void
    {
        $row = $this->store->one('SELECT * FROM password_reset_requests WHERE id = ? AND purpose = ?', [$id, $purpose]);
        $now = time();
        if (!$row || $row['invalidated_at'] !== null || $row['verified_at'] !== null || $row['expires_at'] <= $now || $row['failed_attempts'] >= 5) {
            throw new DomainException('Mã hết hiệu lực hoặc đã hết lượt thử. Hãy yêu cầu mã mới.');
        }
        $valid = preg_match('/^[0-9]{4}$/D', $code) && password_verify($code, $row['code_digest']);
        $change = $valid ? 'verified_at = ?' : 'failed_attempts = failed_attempts + 1';
        $params = $valid ? [$now, $id, $now] : [$id, $now];
        $count = $this->store->run("UPDATE password_reset_requests SET $change WHERE id = ? AND invalidated_at IS NULL AND verified_at IS NULL AND failed_attempts < 5 AND expires_at > ?", $params)->rowCount();
        if (!$valid || !$count) {
            throw new DomainException('Mã xác nhận chưa đúng hoặc đã hết hiệu lực.');
        }
    }

    public function finish(int $id, string $purpose, ?int $owner, ?string $passwordHash = null): void
    {
        $this->store->transaction(function () use ($id, $purpose, $owner, $passwordHash) {
            $row = $this->store->one('SELECT * FROM password_reset_requests WHERE id = ? AND purpose = ?', [$id, $purpose]);
            if (!$row || ($owner !== null && (int) $row['user_id'] !== $owner)) {
                throw new DomainException('Yêu cầu xác minh chưa hợp lệ.');
            }
            $this->store->run('UPDATE users SET created_at = created_at WHERE id = ?', [$row['user_id']]);
            $now = time();
            if (!$this->store->run('UPDATE password_reset_requests SET completed_at = ? WHERE id = ? AND verified_at >= ? AND invalidated_at IS NULL AND completed_at IS NULL', [$now, $id, $now - 600])->rowCount()) {
                throw new DomainException('Yêu cầu xác minh đã hết hạn hoặc đã dùng.');
            }
            if ($purpose === 'GMAIL') {
                if ($this->accounts->byGmail($row['new_gmail'])) {
                    throw new DomainException('Gmail mới đã được sử dụng.');
                }
                $this->store->run('UPDATE users SET gmail = ? WHERE id = ?', [$row['new_gmail'], $row['user_id']]);
                $this->store->run("UPDATE password_reset_requests SET invalidated_at = ? WHERE user_id = ? AND purpose = 'PASSWORD' AND completed_at IS NULL", [$now, $row['user_id']]);
            } else {
                $this->store->run('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $row['user_id']]);
            }
        });
    }
}

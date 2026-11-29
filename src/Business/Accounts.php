<?php
declare(strict_types=1);

final class Accounts
{
    public function __construct(private Store $store) {}

    public function register(string $name, string $username, string $gmail, string $role, string $password, string $confirmation): void
    {
        $name = $this->name($name);
        $gmail = $this->gmail($gmail);
        $username = strtolower($username);
        if (!preg_match('/^[a-z0-9._-]{3,32}$/D', $username) || !in_array($role, ['TEACHER', 'STUDENT'], true)) {
            throw new DomainException('Chọn vai trò và dùng tên đăng nhập từ 3–32 ký tự (chữ không dấu, số, dấu chấm, gạch ngang hoặc gạch dưới).');
        }
        $hash = $this->passwordHash($password, $confirmation);
        if (!$this->store->run('INSERT INTO users(full_name, username, gmail, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT DO NOTHING', [$name, $username, $gmail, $hash, $role, time()])->rowCount()) {
            throw new DomainException('Tên đăng nhập hoặc Gmail đã được sử dụng.');
        }
    }

    public function login(string $username, string $role, string $password): array
    {
        $user = $this->store->one('SELECT * FROM users WHERE username = ?', [strtolower($username)]);
        if (!$user || $user['role'] !== $role || !password_verify($password, $user['password_hash'])) {
            throw new DomainException('Tên đăng nhập, mật khẩu hoặc vai trò chưa đúng.');
        }
        return $user;
    }

    public function find(int $id): ?array
    {
        return $this->store->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function byGmail(string $gmail): ?array
    {
        return $this->store->one('SELECT * FROM users WHERE gmail = ?', [$this->gmail($gmail)]);
    }

    public function changeName(array $user, string $name): void
    {
        $this->store->run('UPDATE users SET full_name = ? WHERE id = ?', [$this->name($name), $user['id']]);
    }

    public function changePassword(array $user, string $current, string $password, string $confirmation): void
    {
        if (!password_verify($current, $user['password_hash'])) {
            throw new DomainException('Mật khẩu hiện tại chưa đúng.');
        }
        $hash = $this->passwordHash($password, $confirmation);
        $this->store->transaction(function () use ($user, $hash) {
            $this->store->run('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $user['id']]);
            $this->store->run("UPDATE password_reset_requests SET invalidated_at = ? WHERE user_id = ? AND purpose = 'PASSWORD' AND completed_at IS NULL", [time(), $user['id']]);
        });
    }

    public function gmail(string $value): string
    {
        $value = strtolower(trim($value));
        if (!filter_var($value, FILTER_VALIDATE_EMAIL) || !str_ends_with($value, '@gmail.com')) {
            throw new DomainException('Nhập địa chỉ Gmail hợp lệ.');
        }
        return $value;
    }

    public function passwordHash(string $password, string $confirmation): string
    {
        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, chr(0)) || $password !== $confirmation) {
            throw new DomainException('Mật khẩu cần ít nhất 8 ký tự, tối đa 72 byte và khớp ô xác nhận.');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    private function name(string $value): string
    {
        if ($value === '' || mb_strlen($value) > 120) {
            throw new DomainException('Họ và tên cần từ 1 đến 120 ký tự.');
        }
        return $value;
    }
}

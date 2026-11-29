<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function page(string $name, array $data = []): string
{
    return '?' . http_build_query(['page' => $name] + $data);
}

final class WebController
{
    public function __construct(private Accounts $accounts, private Classroom $classroom, private Verification $verification) {}

    public function dispatch(): void
    {
        $user = $this->accounts->find((int) ($_SESSION['user_id'] ?? 0));
        $route = (string) ($_GET['page'] ?? ($user ? 'classes' : 'login'));
        $route = $user ? (in_array($route, ['classes', 'profile'], true) ? $route : 'classes')
            : (in_array($route, ['login', 'register', 'reset'], true) ? $route : 'login');
        $classId = (int) ($_GET['class'] ?? 0);
        $notice = $_SESSION['notice'] ?? '';
        unset($_SESSION['notice']);
        $error = '';
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                if (!hash_equals($_SESSION['csrf'], $this->field('csrf'))) {
                    http_response_code(403);
                    throw new DomainException('Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.');
                }
                $this->submit($route, $user, $classId);
            } catch (DomainException $exception) {
                if (http_response_code() !== 403) {
                    http_response_code(422);
                }
                $error = $exception->getMessage();
                $old = $_POST;
            }
        }

        if ($route === 'classes') {
            $teacher = $user['role'] === 'TEACHER';
            $classes = array_column($this->classroom->classes($user), null, 'id');
            $class = $classes[$classId] ?? (reset($classes) ?: null);
            $classId = (int) ($class['id'] ?? 0);
            $tab = $teacher && ($_GET['tab'] ?? '') === 'members' ? 'members' : 'announcements';
            $members = $teacher && $class ? $this->classroom->members($user, $classId) : [];
            $posts = $class && $tab === 'announcements' ? $this->classroom->announcements($user, $classId) : [];
            $opened = null;
            $openId = (int) ($_GET['open'] ?? 0);
            foreach ($posts as $post) {
                if ((int) $post['id'] === $openId) {
                    $opened = $post;
                    break;
                }
            }
        }
        $view = $route === 'classes' ? 'classroom' : ($route === 'profile' ? 'profile' : 'auth/' . $route);
        require dirname(__DIR__) . '/Views/layout.php';
    }

    private function submit(string $route, ?array $user, int $classId): void
    {
        $action = $this->field('action');
        if ($route === 'login' && $action === 'login') {
            $account = $this->accounts->login($this->field('username'), $this->field('role'), $this->field('password', false));
            session_regenerate_id(true);
            $_SESSION = ['user_id' => $account['id'], 'csrf' => bin2hex(random_bytes(32))];
            $this->redirect('classes');
        }
        if ($route === 'register' && $action === 'register') {
            $this->accounts->register($this->field('full_name'), $this->field('username'), $this->field('gmail'), $this->field('role'), $this->field('password', false), $this->field('confirmation', false));
            $this->redirect('login', [], 'Đăng ký thành công. Bạn có thể đăng nhập.');
        }
        if ($route === 'reset') {
            if ($action === 'reset_start' || $action === 'reset_resend') {
                $gmail = $action === 'reset_start' ? $this->field('gmail') : ($_SESSION['reset_gmail'] ?? '');
                $this->cooldown('reset_until');
                $_SESSION['reset_id'] = $this->verification->issue($this->accounts->byGmail($gmail), 'PASSWORD');
                $_SESSION['reset_gmail'] = $gmail;
                $_SESSION['reset_until'] = time() + 60;
                unset($_SESSION['reset_verified']);
                $this->redirect('reset', [], 'Nếu Gmail thuộc một tài khoản, hệ thống sẽ gửi mã xác nhận.');
            }
            if ($action === 'reset_verify') {
                $this->verification->verify((int) ($_SESSION['reset_id'] ?? 0), 'PASSWORD', $this->field('code'));
                $_SESSION['reset_verified'] = true;
                $this->redirect('reset');
            }
            if ($action === 'reset_save' && !empty($_SESSION['reset_verified'])) {
                $hash = $this->accounts->passwordHash($this->field('password', false), $this->field('confirmation', false));
                $this->verification->finish((int) $_SESSION['reset_id'], 'PASSWORD', null, $hash);
                unset($_SESSION['reset_id'], $_SESSION['reset_verified'], $_SESSION['reset_gmail'], $_SESSION['reset_until']);
                $this->redirect('login', [], 'Đổi mật khẩu thành công.');
            }
        }
        if ($user && $action === 'logout') {
            $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
            session_regenerate_id(true);
            $this->redirect('login');
        }
        if ($route === 'profile' && $user) {
            if ($action === 'name') {
                $this->accounts->changeName($user, $this->field('full_name'));
                $this->redirect('profile', [], 'Đã cập nhật họ và tên.');
            }
            if ($action === 'password') {
                $this->accounts->changePassword($user, $this->field('current_password', false), $this->field('password', false), $this->field('confirmation', false));
                $this->redirect('profile', [], 'Đã đổi mật khẩu.');
            }
            if ($action === 'gmail_start' || $action === 'gmail_resend') {
                $gmail = $action === 'gmail_start' ? $this->field('gmail') : ($_SESSION['new_gmail'] ?? '');
                $this->cooldown('gmail_until');
                $_SESSION['gmail_id'] = $this->verification->issue($user, 'GMAIL', $gmail);
                $_SESSION['new_gmail'] = $gmail;
                $_SESSION['gmail_until'] = time() + 60;
                $this->redirect('profile', [], 'Mã xác nhận đã được gửi đến Gmail cũ.');
            }
            if ($action === 'gmail_verify') {
                $id = (int) ($_SESSION['gmail_id'] ?? 0);
                $this->verification->verify($id, 'GMAIL', $this->field('code'));
                $this->verification->finish($id, 'GMAIL', (int) $user['id']);
                unset($_SESSION['gmail_id'], $_SESSION['new_gmail'], $_SESSION['gmail_until']);
                $this->redirect('profile', [], 'Đã cập nhật Gmail.');
            }
        }
        if ($route === 'classes' && $user) {
            $target = ['class' => $classId];
            $id = (int) $this->field('announcement_id');
            switch ($action) {
                case 'create':
                    $this->redirect('classes', ['class' => $this->classroom->create($user, $this->field('name'))], 'Đã tạo lớp.');
                case 'join':
                    $this->redirect('classes', ['class' => $this->classroom->join($user, $this->field('join_code'))], 'Đã tham gia lớp.');
                case 'open':
                    $this->classroom->open($user, $classId, $id);
                    $this->redirect('classes', $target + ['open' => $id]);
                case 'save':
                    $recipients = is_array($_POST['recipients'] ?? null) ? array_map('intval', $_POST['recipients']) : [];
                    $this->classroom->save($user, $classId, $id, $this->field('title'), $this->field('content'), $this->field('audience'), $recipients);
                    $this->redirect('classes', $target, $id ? 'Đã lưu thay đổi.' : 'Đã đăng thông báo.');
                case 'delete':
                    $this->classroom->delete($user, $classId, $id);
                    $this->redirect('classes', $target, 'Đã xóa thông báo.');
            }
        }
        throw new DomainException('Thao tác chưa hợp lệ.');
    }

    private function cooldown(string $key): void
    {
        if (($_SESSION[$key] ?? 0) > time()) {
            throw new DomainException('Chờ hết thời gian đếm ngược trước khi gửi lại mã.');
        }
    }

    private function field(string $key, bool $trim = true): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? ($trim ? trim($value) : $value) : '';
    }

    private function redirect(string $route, array $query = [], string $notice = ''): void
    {
        $_SESSION['notice'] = $notice;
        header('Location: ' . page($route, $query), true, 303);
        exit;
    }
}

<?php
declare(strict_types=1);

final class Classroom
{
    public function __construct(private Store $store, private ClassCache $cache) {}

    public function classes(array $user): array
    {
        return $user['role'] === 'TEACHER'
            ? $this->store->all('SELECT id, name, join_code FROM classes WHERE teacher_id = ? ORDER BY id DESC', [$user['id']])
            : $this->store->all('SELECT c.id, c.name FROM classes c JOIN class_members m ON m.class_id = c.id WHERE m.student_id = ? ORDER BY m.joined_at DESC, c.id DESC', [$user['id']]);
    }

    public function create(array $user, string $name): int
    {
        $this->teacher($user);
        if ($name === '' || mb_strlen($name) > 120) {
            throw new DomainException('Tên lớp cần từ 1 đến 120 ký tự.');
        }
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $code = sprintf('%05d', random_int(0, 99999));
            $id = $this->store->insertId('INSERT INTO classes(name, join_code, teacher_id, created_at) VALUES (?, ?, ?, ?) ON CONFLICT(join_code) DO NOTHING', [$name, $code, $user['id'], time()]);
            if ($id !== null) {
                return $id;
            }
        }
        throw new DomainException('Chưa tạo được mã lớp. Hãy thử lại.');
    }

    public function join(array $user, string $code): int
    {
        if ($user['role'] !== 'STUDENT' || !preg_match('/^[0-9]{5}$/D', $code)) {
            throw new DomainException('Học sinh cần nhập mã lớp gồm 5 chữ số.');
        }
        $class = $this->store->one('SELECT id FROM classes WHERE join_code = ?', [$code]);
        if (!$class) {
            throw new DomainException('Mã lớp không hợp lệ.');
        }
        if (!$this->store->run('INSERT INTO class_members VALUES (?, ?, ?) ON CONFLICT DO NOTHING', [$class['id'], $user['id'], time()])->rowCount()) {
            throw new DomainException('Bạn đã tham gia lớp này.');
        }
        return (int) $class['id'];
    }

    public function members(array $user, int $classId): array
    {
        $this->owns($user, $classId);
        return $this->store->all('SELECT u.id, u.full_name, u.username FROM users u JOIN class_members m ON m.student_id = u.id WHERE m.class_id = ? ORDER BY u.full_name, u.id', [$classId]);
    }

    public function announcements(array $user, int $classId): array
    {
        if ($user['role'] === 'TEACHER') {
            $this->owns($user, $classId);
            return $this->store->all('SELECT a.*, (SELECT COUNT(*) FROM announcement_recipients r WHERE r.announcement_id = a.id) AS recipient_count FROM announcements a WHERE class_id = ? ORDER BY updated_at DESC, id DESC', [$classId]);
        }
        $this->member($user, $classId);
        $common = $this->cache->remember($classId, fn() => $this->store->all("SELECT * FROM announcements WHERE class_id = ? AND audience = 'ALL'", [$classId]));
        $selected = $this->store->all('SELECT a.* FROM announcements a JOIN announcement_recipients r ON r.announcement_id = a.id WHERE a.class_id = ? AND r.student_id = ?', [$classId, $user['id']]);
        $reads = array_column($this->store->all('SELECT r.announcement_id, r.read_version FROM announcement_reads r JOIN announcements a ON a.id = r.announcement_id WHERE a.class_id = ? AND r.student_id = ?', [$classId, $user['id']]), 'read_version', 'announcement_id');
        $rows = array_merge($common, $selected);
        foreach ($rows as &$row) {
            $row['unread'] = ($reads[$row['id']] ?? 0) < $row['version'];
        }
        unset($row);
        usort($rows, fn($a, $b) => [$b['updated_at'], $b['id']] <=> [$a['updated_at'], $a['id']]);
        return $rows;
    }

    public function open(array $user, int $classId, int $id): array
    {
        if ($user['role'] === 'TEACHER') {
            $this->owns($user, $classId);
            return $this->find($classId, $id);
        }
        $this->member($user, $classId);
        $row = $this->find($classId, $id);
        if ($row['audience'] !== 'ALL' && !$this->store->one('SELECT 1 FROM announcement_recipients WHERE announcement_id = ? AND student_id = ?', [$id, $user['id']])) {
            throw new DomainException('Bạn không có quyền xem thông báo này.');
        }
        $this->store->run('INSERT INTO announcement_reads VALUES (?, ?, ?) ON CONFLICT(announcement_id, student_id) DO UPDATE SET read_version = excluded.read_version WHERE announcement_reads.read_version < excluded.read_version', [$id, $user['id'], $row['version']]);
        return $row;
    }

    public function save(array $user, int $classId, int $id, string $title, string $content, string $audience, array $recipients): void
    {
        $this->owns($user, $classId);
        if ($title === '' || mb_strlen($title) > 180 || $content === '' || mb_strlen($content) > 12000) {
            throw new DomainException('Nhập tiêu đề tối đa 180 ký tự và nội dung tối đa 12.000 ký tự.');
        }
        if ($id) {
            $this->find($classId, $id);
            $this->store->run('UPDATE announcements SET title = ?, content = ?, version = version + 1, updated_at = ? WHERE id = ? AND (title <> ? OR content <> ?)', [$title, $content, $this->stamp(), $id, $title, $content]);
        } else {
            $this->store->transaction(function () use ($classId, $title, $content, $audience, $recipients) {
                if (!in_array($audience, ['ALL', 'SELECTED'], true) || ($audience === 'SELECTED' && !$recipients)) {
                    throw new DomainException('Chọn cả lớp hoặc ít nhất một học sinh.');
                }
                $now = $this->stamp();
                $id = $this->store->insertId('INSERT INTO announcements(class_id, title, content, audience, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)', [$classId, $title, $content, $audience, $now, $now]);
                if ($audience === 'SELECTED') {
                    foreach ($recipients as $studentId) {
                        if (!$this->store->one('SELECT 1 FROM class_members WHERE class_id = ? AND student_id = ?', [$classId, $studentId])) {
                            throw new DomainException('Có người nhận không thuộc lớp.');
                        }
                        $this->store->run('INSERT INTO announcement_recipients VALUES (?, ?) ON CONFLICT DO NOTHING', [$id, $studentId]);
                    }
                }
            });
        }
        $this->cache->forget($classId);
    }

    public function delete(array $user, int $classId, int $id): void
    {
        $this->owns($user, $classId);
        $this->find($classId, $id);
        $this->store->run('DELETE FROM announcements WHERE id = ? AND class_id = ?', [$id, $classId]);
        $this->cache->forget($classId);
    }

    private function stamp(): int
    {
        return (int) (microtime(true) * 1000000);
    }

    private function find(int $classId, int $id): array
    {
        return $this->store->one('SELECT * FROM announcements WHERE id = ? AND class_id = ?', [$id, $classId])
            ?? throw new DomainException('Không tìm thấy thông báo.');
    }

    private function teacher(array $user): void
    {
        if ($user['role'] !== 'TEACHER') {
            throw new DomainException('Chức năng này dành cho giáo viên.');
        }
    }

    private function owns(array $user, int $classId): void
    {
        $this->teacher($user);
        if (!$this->store->one('SELECT 1 FROM classes WHERE id = ? AND teacher_id = ?', [$classId, $user['id']])) {
            throw new DomainException('Bạn không quản lý lớp này.');
        }
    }

    private function member(array $user, int $classId): void
    {
        if (!$this->store->one('SELECT 1 FROM class_members WHERE class_id = ? AND student_id = ?', [$classId, $user['id']])) {
            throw new DomainException('Bạn chưa tham gia lớp này.');
        }
    }
}

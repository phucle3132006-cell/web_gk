-- Classroom Announcement demo data for PostgreSQL.
-- Safe for existing demo data: does not truncate or delete any table.
-- Re-running the script does not duplicate the unchanged sample records.
-- Intended for local course demonstration only (MAIL_MODE=local).
-- Demo accounts (role / username / password):
-- TEACHER / docker_teacher  / Demo2026!Class
-- STUDENT / docker_student1 / Demo2026!Class
-- STUDENT / docker_student2 / Demo2026!Class
-- Demo class join code: 24680

BEGIN;

INSERT INTO users (full_name, username, gmail, password_hash, role, created_at)
VALUES
  ('Giáo viên Docker Demo', 'docker_teacher',
   'docker.teacher.demo2026@gmail.com',
   '$2y$12$taeV4h2C6CL4WfoSrKZmWO/75urgIN.Gx8sZRJ0zsg9T.Tq6CA87W',
   'TEACHER', EXTRACT(EPOCH FROM now())::bigint),
  ('Học sinh Demo 1', 'docker_student1',
   'docker.student1.demo2026@gmail.com',
   '$2y$12$taeV4h2C6CL4WfoSrKZmWO/75urgIN.Gx8sZRJ0zsg9T.Tq6CA87W',
   'STUDENT', EXTRACT(EPOCH FROM now())::bigint),
  ('Học sinh Demo 2', 'docker_student2',
   'docker.student2.demo2026@gmail.com',
   '$2y$12$taeV4h2C6CL4WfoSrKZmWO/75urgIN.Gx8sZRJ0zsg9T.Tq6CA87W',
   'STUDENT', EXTRACT(EPOCH FROM now())::bigint)
ON CONFLICT DO NOTHING;

-- Add a distinct class; leave existing classes, including class 12345, untouched.
INSERT INTO classes (name, join_code, teacher_id, created_at)
SELECT 'Lớp Demo Docker', '24680', u.id, EXTRACT(EPOCH FROM now())::bigint
FROM users u
WHERE u.username = 'docker_teacher' AND u.role = 'TEACHER'
  AND NOT EXISTS (SELECT 1 FROM classes c WHERE c.join_code = '24680');

INSERT INTO class_members (class_id, student_id, joined_at)
SELECT c.id, u.id, EXTRACT(EPOCH FROM now())::bigint
FROM classes c
JOIN users t ON t.id = c.teacher_id AND t.username = 'docker_teacher'
JOIN users u ON u.username IN ('docker_student1', 'docker_student2') AND u.role = 'STUDENT'
WHERE c.join_code = '24680'
ON CONFLICT DO NOTHING;

-- Shared announcement: helpful for the Redis key class:<id>:all.
INSERT INTO announcements (class_id, title, content, audience, version, created_at, updated_at)
SELECT c.id, 'Chào mừng đến lớp Docker',
       'Thông báo mẫu để kiểm tra PostgreSQL, Redis cache hit/miss và TTL 30 giây.',
       'ALL', 1,
       (EXTRACT(EPOCH FROM clock_timestamp()) * 1000000)::bigint,
       (EXTRACT(EPOCH FROM clock_timestamp()) * 1000000)::bigint
FROM classes c
JOIN users t ON t.id = c.teacher_id AND t.username = 'docker_teacher'
WHERE c.join_code = '24680'
  AND NOT EXISTS (
    SELECT 1 FROM announcements a
    WHERE a.class_id = c.id AND a.title = 'Chào mừng đến lớp Docker'
  );

INSERT INTO announcements (class_id, title, content, audience, version, created_at, updated_at)
SELECT c.id, 'Lịch học tuần này',
       'Đây là thông báo chung thứ hai, có thể dùng để thử chức năng sửa và xóa.',
       'ALL', 1,
       (EXTRACT(EPOCH FROM clock_timestamp()) * 1000000)::bigint,
       (EXTRACT(EPOCH FROM clock_timestamp()) * 1000000)::bigint
FROM classes c
JOIN users t ON t.id = c.teacher_id AND t.username = 'docker_teacher'
WHERE c.join_code = '24680'
  AND NOT EXISTS (
    SELECT 1 FROM announcements a
    WHERE a.class_id = c.id AND a.title = 'Lịch học tuần này'
  );

-- Private announcement visible only to docker_student1.
INSERT INTO announcements (class_id, title, content, audience, version, created_at, updated_at)
SELECT c.id, 'Thông báo riêng cho học sinh 1',
       'Thông báo này chỉ dành cho docker_student1 để kiểm tra phân quyền người nhận.',
       'SELECTED', 1,
       (EXTRACT(EPOCH FROM clock_timestamp()) * 1000000)::bigint,
       (EXTRACT(EPOCH FROM clock_timestamp()) * 1000000)::bigint
FROM classes c
JOIN users t ON t.id = c.teacher_id AND t.username = 'docker_teacher'
WHERE c.join_code = '24680'
  AND NOT EXISTS (
    SELECT 1 FROM announcements a
    WHERE a.class_id = c.id AND a.title = 'Thông báo riêng cho học sinh 1'
  );

INSERT INTO announcement_recipients (announcement_id, student_id)
SELECT a.id, s.id
FROM announcements a
JOIN classes c ON c.id = a.class_id AND c.join_code = '24680'
JOIN users t ON t.id = c.teacher_id AND t.username = 'docker_teacher'
JOIN users s ON s.username = 'docker_student1' AND s.role = 'STUDENT'
WHERE a.title = 'Thông báo riêng cho học sinh 1' AND a.audience = 'SELECTED'
ON CONFLICT DO NOTHING;

COMMIT;

-- Verification (should show 1 class, 2 members and 3 announcements).
SELECT c.id AS demo_class_id, c.name, c.join_code,
       (SELECT COUNT(*) FROM class_members m WHERE m.class_id = c.id) AS members,
       (SELECT COUNT(*) FROM announcements a WHERE a.class_id = c.id) AS announcements
FROM classes c JOIN users t ON t.id = c.teacher_id
WHERE c.join_code = '24680' AND t.username = 'docker_teacher';

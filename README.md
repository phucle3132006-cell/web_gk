# Classroom Announcement System – Topic 4: Containerization (Docker)

Ứng dụng web quản lý lớp học và thông báo, xây dựng bằng PHP 8.3 theo kiến trúc ba tầng. Giáo viên có thể tạo lớp, quản lý thành viên và thêm/sửa/xóa thông báo. Học sinh tham gia lớp qua mã 5 chữ số, đọc thông báo theo quyền nhận và theo dõi trạng thái đã đọc.

Dự án là ứng dụng minh họa cho Topic 4 – Containerization (Docker) trong môn Web Programming & Applications (503073). Mục tiêu thực nghiệm của nhóm là triển khai hệ thống đa dịch vụ, so sánh standard Dockerfile với multi-stage build, và quan sát logs cùng hành vi phục hồi khi một dịch vụ gặp sự cố.

## 1. Công nghệ và kiến trúc

| Thành phần | Công nghệ | Vai trò |
| --- | --- | --- |
| web | PHP 8.3 (built-in web server) | Xử lý giao diện, nghiệp vụ và truy cập dữ liệu |
| db | PostgreSQL 16 | Lưu tài khoản, lớp học, thông báo, người nhận và trạng thái đã đọc |
| cache | Redis 7 | Cache danh sách thông báo chung của từng lớp |
| Orchestration | Docker Compose | Khởi chạy và kết nối ba dịch vụ |

Luồng chính: Browser → PHP Web App → Redis (cache của thông báo chung) / PostgreSQL (dữ liệu gốc). Khi Redis chưa có dữ liệu, PHP truy vấn PostgreSQL rồi ghi Redis với TTL 30 giây. Khi thêm, sửa hoặc xóa thông báo, hệ thống yêu cầu xóa cache tương ứng. Nếu Redis không khả dụng, ứng dụng có cơ chế bỏ qua cache và đọc PostgreSQL.

Các thông báo gửi riêng cho học sinh, quyền người nhận và trạng thái đã đọc vẫn được xử lý bằng PostgreSQL; không phải mọi truy vấn đều đi qua Redis.

### Cấu trúc thư mục

```text
web_gk/
├── compose.yaml
├── Dockerfile                  # Multi-stage build
├── Dockerfile.single-stage     # Standard/single-stage build
├── .env.example
├── .dockerignore
├── .gitignore
├── docker/start.sh
├── database/
│   ├── migrations/001_initial.sql
│   └── seed_demo.sql           # Dữ liệu mẫu (cần có trong repo)
├── public/                     # Điểm truy cập web và tài nguyên tĩnh
├── src/
│   ├── Presentation/           # Controller, giao diện
│   ├── Business/               # Logic nghiệp vụ
│   └── Data/                   # PostgreSQL, Redis và gửi mã xác thực
└── README.md
```

Ứng dụng PHP hiện tại không sử dụng Composer; không có composer.lock là bình thường. Các tiện ích PHP pdo_pgsql và redis được cài trong Dockerfile.

## 2. Chạy trên macOS, Linux hoặc Windows (Docker)

Yêu cầu
- Docker Desktop (macOS/Windows) hoặc Docker Engine với Docker Compose plugin (Linux).
- Cổng 8000 trên máy chưa bị chương trình khác sử dụng.
- Terminal ở đúng thư mục dự án, nơi chứa file compose.yaml.

### Bước 1 — Cấu hình môi trường và gửi OTP qua Gmail

Đặt file **`.env` cùng thư mục với `compose.yaml`**. Nếu đã nhận file cấu hình riêng cho buổi chấm, hãy dùng file đó và giữ đúng tên `.env`. Nếu chưa có, tạo từ mẫu.

**macOS / Linux**

```bash
cp .env.example .env
```

**Windows PowerShell**

```powershell
Copy-Item .env.example .env
```

Mở `.env` và điền các giá trị sau. Đây là cấu hình mẫu để chạy chức năng quên mật khẩu bằng Gmail thật.

```dotenv
DB_PASSWORD=your_local_database_password
MAIL_MODE=smtp
SMTP_USER=your_sender@gmail.com
SMTP_PASSWORD=your_google_app_password
```

- `DB_PASSWORD` là mật khẩu PostgreSQL. Nếu máy đã có volume PostgreSQL của dự án, dùng mật khẩu đã đặt khi khởi tạo database đó.
- `SMTP_USER` là Gmail **gửi OTP**. Nếu tự cấu hình, bật xác minh hai bước và tạo [mật khẩu ứng dụng Google](https://myaccount.google.com/apppasswords) cho chính Gmail này.
- `SMTP_PASSWORD` là mật khẩu ứng dụng Google, viết liền 16 ký tự. Điền trực tiếp trong `.env` và giữ thông tin này ngoài Git.
- Gmail **nhận OTP** là địa chỉ thật được đăng ký cho tài khoản trên web.

Nếu sửa cấu hình gửi thư sau khi hệ thống đã chạy, tạo lại container web để nạp biến mới.

```bash
docker compose up -d --no-deps --force-recreate web
```

### Bước 2 – Khởi chạy

```bash
docker compose up --build -d
docker compose ps
```

Mở http://127.0.0.1:8000. Từ file compose.yaml hiện tại, chỉ cổng web được publish vào 127.0.0.1; PostgreSQL và Redis chạy trên mạng nội bộ Docker.

Kiểm tra database, Redis và log:

```bash
docker compose exec db pg_isready -U classroom -d classroom
docker compose exec cache redis-cli ping
docker compose logs --tail=50 web
```

Kết quả mong đợi: PostgreSQL báo accepting connections, Redis trả về PONG, web đáp ứng bình thường. Để xem log liên tục: docker compose logs -f web (nhấn Ctrl + C để thoát theo dõi, không tắt container).

### Bước 3 – Khởi tạo dữ liệu mẫu

PostgreSQL tự chạy database/migrations/001_initial.sql khi tạo database volume lần đầu. Lệnh docker compose up những lần sau không tự chạy lại migration.

Sau khi PostgreSQL sẵn sàng, nạp tài khoản và thông báo demo (thư mục database/ phải có file seed_demo.sql):

**macOS / Linux**

```bash
docker compose exec -T db psql -v ON_ERROR_STOP=1 -U classroom -d classroom < database/seed_demo.sql
```

**Windows PowerShell 5.1**

```powershell
$previousOutputEncoding = $OutputEncoding
try {
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    Get-Content -Raw -Encoding UTF8 .\database\seed_demo.sql | docker compose exec -T db psql -v ON_ERROR_STOP=1 -U classroom -d classroom
    if ($LASTEXITCODE -ne 0) { throw "Demo seed failed." }
} finally {
    $OutputEncoding = $previousOutputEncoding
}
```

Script dữ liệu mẫu được thiết kế không xóa dữ liệu hiện có và tránh tạo trùng các bản ghi demo khi chạy lại trong trạng thái chưa bị chỉnh sửa.

Tài khoản chỉ dành cho môi trường demo cục bộ:
| Vai trò | Username | Password |
| --- | --- | --- |
| Giáo viên | docker_teacher | Demo2026!Class |
| Học sinh 1 | docker_student1 | Demo2026!Class |
| Học sinh 2 | docker_student2 | Demo2026!Class |

Lớp demo: Lớp Demo Docker, mã tham gia 24680, gồm 2 học sinh và 3 thông báo. Tài khoản giáo viên thấy 3 thông báo; học sinh 1 thấy 2 thông báo chung và 1 thông báo riêng; học sinh 2 chỉ thấy 2 thông báo chung. Trên form đăng nhập, chọn đúng vai trò giáo viên/học sinh.

### Bước 4 — Kiểm tra quên mật khẩu qua Gmail

Đăng ký một tài khoản web bằng Gmail thật mà bạn mở được hộp thư. Ở trang đăng nhập, chọn **Quên mật khẩu**, nhập đúng Gmail đã đăng ký rồi bấm **Gửi mã**. Mở hộp thư đến hoặc thư rác, lấy mã 4 chữ số và nhập trong vòng 60 giây. Sau khi xác nhận, đặt mật khẩu mới rồi đăng nhập lại.

Các tài khoản seed ở trên dùng để demo lớp và thông báo. Khi kiểm tra thư gửi thật, dùng tài khoản đăng ký bằng Gmail bạn có thể truy cập.

## 3. Chức năng nên kiểm tra trước khi bàn giao

1. Đăng nhập giáo viên/học sinh; tạo lớp và tham gia lớp bằng mã.
2. Giáo viên tạo, sửa, xóa thông báo; xác minh giao diện học sinh cập nhật đúng.
3. Phân quyền: học sinh 2 không thể xem thông báo gửi riêng cho học sinh 1.
4. Trạng thái đọc/chưa đọc của học sinh; kiểm tra sau khi sửa nội dung.
5. PostgreSQL lưu và trả về lớp học, thành viên, thông báo.
6. Redis cache hit/miss, TTL 30 giây, invalidation; ứng dụng vẫn hiển thị thông báo khi Redis dừng.

### Kiểm tra Redis

Mở Terminal 1:

```bash
docker compose exec cache redis-cli MONITOR
```

Dùng tài khoản học sinh mở danh sách thông báo chung của lớp, tải lại trang hai lần gần nhau. Có thể quan sát các thao tác GET, SETEX (TTL 30 giây) và GET tiếp theo. Lưu ý cache key có dạng class:<class_id>:all, ID lớp trong PostgreSQL không nhất thiết trùng mã tham gia lớp.

Ở Terminal 2, ví dụ lớp có ID 2:

```bash
docker compose exec cache redis-cli TTL class:2:all
```

Ngay sau khi cache được tạo, TTL thường là số dương không quá 30. Không tải lại trang, kiểm tra sau 35 giây:

```bash
sleep 35
docker compose exec cache redis-cli TTL class:2:all
```

-2 cho biết key không còn tồn tại. Khi giáo viên đăng/sửa/xóa thông báo, có thể thấy lệnh DEL class:2:all trong MONITOR.

Thử fallback (không sử dụng trong môi trường production):

```bash
docker compose stop cache
```

Tải lại trang học sinh; dữ liệu thông báo phải vẫn được lấy từ PostgreSQL và không hiển thị cảnh báo kết nối lên giao diện. Sau thử nghiệm phải khởi động Redis lại:

```bash
docker compose start cache
docker compose exec cache redis-cli ping
```

Nếu trong ZIP cũ còn cảnh báo Redis::connect() khi Redis dừng, cần đồng bộ bản sửa src/Data/ClassCache.php từ máy đã kiểm thử trước khi push repo.

## 4. Thí nghiệm bắt buộc của Topic 4 (phân công Người 2)

Chỉ ghi số đo thu được khi tự chạy thực nghiệm. Không dùng các ví dụ lệnh bên dưới làm kết quả đánh giá.

### 4.1. Standard Dockerfile và Multi-stage Build

Dùng cùng mã nguồn, cùng môi trường Docker và điều kiện cache thống nhất. Tải base image trước rồi đo tối thiểu ba lượt build thành công cho mỗi phiên bản.

macOS/Linux:

```bash
docker pull php:8.3-cli-bookworm
time docker build --no-cache -f Dockerfile.single-stage -t classroom:single .
time docker build --no-cache -f Dockerfile -t classroom:multi .
docker image inspect classroom:single classroom:multi --format '{{.RepoTags}} {{.Size}}'
```

Trên Windows PowerShell, có thể đo mỗi build bằng Measure-Command:

```powershell
(Measure-Command { docker build --no-cache -f Dockerfile.single-stage -t classroom:single . | Out-Host }).TotalSeconds
(Measure-Command { docker build --no-cache -f Dockerfile -t classroom:multi . | Out-Host }).TotalSeconds
```

Lập bảng thời gian build (giây), kích thước image (byte/MB) và median/trung vị; lưu ảnh Terminal và phân tích nguyên nhân chênh lệch. Các phép đo có thể chịu ảnh hưởng của Docker Desktop, BuildKit, mạng, CPU và cache lớp nền.

### 4.2. Container logs và crash/recovery

Trước thử nghiệm: tạo một thông báo đối chứng, đăng nhập học sinh, mở lớp và xác nhận web đang healthy.

Terminal 1:

```bash
docker compose logs -f --timestamps web
```

Terminal 2 (chỉ thử trong môi trường demo):

```bash
docker compose exec web sh -c 'kill -KILL "$(cat var/web.pid)"'
```

web có restart: on-failure trong compose.yaml; quan sát khi container ngừng, tự khởi động lại và đạt healthy:

```bash
docker compose ps
docker inspect --format '{{.RestartCount}}' $(docker compose ps -q web)
docker compose logs --tail=100 --timestamps web
```

Ghi thời điểm mất/kết nối lại dịch vụ dựa trên đo thực tế và log. Sau khi phục hồi, kiểm tra dữ liệu thông báo trong PostgreSQL vẫn tồn tại. Không tự điền số liệu giả định vào báo cáo.

## 5. Chạy PHP cục bộ không qua Docker (tùy chọn)

Trường hợp chỉ muốn thử chức năng PHP/SQLite trên máy có sẵn PHP và các extension tương ứng:
**macOS / Linux**

```bash
MAIL_MODE=local php -S 127.0.0.1:8000 -t public
```

Windows PowerShell (ví dụ có XAMPP):

```powershell
$env:MAIL_MODE = 'local'
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
```

Chạy từ thư mục gốc web_gk/. Khi không có DB_DSN, chương trình dùng var/local.sqlite; chế độ này không thay thế thí nghiệm Topic 4 với PostgreSQL và Redis. Không đưa file SQLite, session hoặc log chứa mã xác thực vào Git.

## 6. Bàn giao, Git và lưu ý dữ liệu

Những file cần có trong repo:
- Mã nguồn trong public/, src/, docker/.
- compose.yaml, Dockerfile, Dockerfile.single-stage, .dockerignore.
- database/migrations/001_initial.sql, database/seed_demo.sql.
- .env.example, .gitignore, README.md.
Kiểm tra trước khi push:

```bash
git status
git add README.md database/seed_demo.sql
git commit -m "docs: add Docker setup and demo seed instructions"
git push origin main
```

Lệnh commit ở trên là ví dụ: hãy chỉ commit đúng những file thực sự đã thay đổi và kiểm tra branch hiện tại. Sau khi các thay đổi ứng dụng đã được commit riêng, cung cấp cho Người 2 link repository và commit hash (git rev-parse HEAD) làm mốc bàn giao.

Không commit .env, mật khẩu SMTP, var/local.sqlite, session, file log hay dữ liệu người dùng thật. Nếu muốn đóng gói ZIP để nộp, kiểm tra và loại bỏ các file này trước khi nén. Tránh chạy docker compose down -v nếu không muốn xóa toàn bộ dữ liệu PostgreSQL trong Docker volume.

## 7. Ghi nhận nguồn tham khảo giao diện

Giao diện có tham khảo Lucian UX/UI Prompt: form #403/#404, khôi phục #405, thanh bên #417, tab #416, lựa chọn #433, OTP #026/#067 và xác nhận xóa #436. Các mẫu được chuyển thể cho form PHP và quy tắc của ứng dụng. Xem giấy phép Lucian UX/UI; bản sao thông tin giấy phép nằm trong public/assets/LUCIAN-LICENSE.txt.

Lưu ý về báo cáo: Đề yêu cầu báo cáo tiếng Anh, số liệu thực nghiệm tự thu thập, minh chứng và AI Usage Log trong Appendix. README này là hướng dẫn tái lập và bàn giao mã nguồn, không thay thế báo cáo.

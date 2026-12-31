# SmartList & DocGen

Ứng dụng web **Laravel 13 (PHP 8.3)** quản lý chiến dịch đăng ký trực tuyến, duyệt hồ sơ động, check-in bằng mã QR, gửi email tự động, báo cáo khảo sát và xuất tài liệu động **PDF / Word / Excel**.

## Tính năng chính

### Phân hệ Công khai (không cần đăng nhập)
- Danh sách các đợt đăng ký đang mở trong khung giờ, hiển thị tiến độ slot (không tính đơn bị từ chối).
- Form đăng ký động theo `form_schema` hỗ trợ **13 kiểu trường** (`text`, `textarea`, `email`, `tel`, `number`, `date`, `time`, `select`, `radio`, `checkbox` đơn/nhiều lựa chọn, `file`, `rating`, `likert`).
- Hỗ trợ chế độ **Đăng ký theo hộ gia đình** và **Thi đấu đồng đội** (nhập nhiều thành viên động).
- Chống quá tải slot & trùng số điện thoại theo chiến dịch (dùng `DB::transaction` + `lockForUpdate`), tự sinh mã tra cứu `REG-YYYY-XXXX`.
- Trang xác nhận kèm mã QR SVG, trang tra cứu theo mã/SĐT (hỗ trợ nhiều đơn, hiển thị trạng thái tiếng Việt và lý do từ chối nếu có), tải phiếu xác nhận PDF cá nhân kèm mã QR.
- Gửi email xác nhận tự động qua Queue khi người đăng ký cung cấp email hợp lệ.

### Phân hệ Quản trị (Admin)
- **Dashboard tổng quan (`/admin/dashboard`)**: KPI chiến dịch, đăng ký hôm nay/7 ngày, tỉ lệ duyệt, check-in, biểu đồ cột 14 ngày gần nhất và tiến độ từng chiến dịch.
- **Quản lý chiến dịch**: CRUD + thùng rác/khôi phục/xóa vĩnh viễn (`super_admin`), **nhân bản chiến dịch**, **chép link** & **mã QR SVG**, nhập ngày nhanh `dd/mm/yyyy HH:mm`, 7 preset mục đích, Form Builder động (tự sinh mã trường từ tên tiếng Việt, đổi thứ tự ↑/↓).
- **Quản lý đăng ký**: tìm kiếm theo dữ liệu động, lọc trạng thái & check-in, xem chi tiết hồ sơ (ảnh thumbnail / link tải tệp, QR, thành viên hộ/đội), thêm thủ công, chỉnh sửa hồ sơ, duyệt/từ chối kèm lý do (tự gửi email thông báo), **thao tác hàng loạt** (chống IDOR theo `campaign_id`), xóa mềm/khôi phục/xóa vĩnh viễn.
- **Check-in bằng mã QR (`/admin/campaigns/{id}/checkin`)**: quét camera (`BarcodeDetector`), máy quét USB hoặc nhập tay mã/SĐT/URL QR; chặn check-in trùng (`409`), chặn đơn bị từ chối (`422`), tùy chọn cho phép hồ sơ chờ duyệt, hủy check-in.
- **Báo cáo chiến dịch & khảo sát (`/admin/campaigns/{id}/report`)**: tiến độ slot/check-in, biểu đồ 14 ngày, điểm trung bình & phân bố `rating`, từng tiêu chí `likert`, tỷ lệ chọn `select`/`radio`/`checkbox`.
- **Mẫu tài liệu & xuất file**: soạn thảo mẫu `list` / `individual` (A4/A5, dọc/ngang, `header_html`/`footer_html`, chọn cột hiển thị kể cả `checked_in_at`, chèn nhanh merge tags); lọc HTML chống XSS qua `HtmlSanitizer`; Xem trước/In, xuất **PDF** (`DomPDF`), **Word** (`.docx`), **Excel** (`.xlsx`, hỗ trợ filter `status`/`q`), lưu lịch sử xuất file (`ExportLog`).
- **Phân quyền & Bảo mật**: 2 vai trò `super_admin` và `editor`, trang quản lý tài khoản (`/admin/users`), đổi mật khẩu cá nhân (`/admin/profile`), Rate Limiting (`login`, `public-register`, `public-lookup`).

## Cài đặt & chạy local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run build   # tùy chọn; nếu chưa build giao diện sẽ fallback Tailwind CDN
php artisan serve
```

Để xử lý hàng đợi email ở chế độ nền (khi `QUEUE_CONNECTION=database`):

```bash
php artisan queue:work
```

Mặc định môi trường phát triển dùng **SQLite** (`database/database.sqlite`) và `MAIL_MAILER=log`. Để dùng **MySQL 8** và **SMTP**, cập nhật các biến `DB_*` và `MAIL_*` trong `.env`.

### Tài khoản quản trị mẫu (`DatabaseSeeder`)
- Email: `admin@smartlist.vn`
- Mật khẩu: `admin123`
- Vai trò: `super_admin`

## Kiểm thử

```bash
php artisan test --compact
```

Bộ test bao gồm: `ExampleTest`, `PhaseOneFixesTest`, `PhaseTwoFeaturesTest` và `PhaseThreeFeaturesTest`.

## Tài liệu chi tiết

- [Kiến trúc, ERD & Bảo mật](docs/ARCHITECTURE.md)
- [Form Builder, Preset & Merge Tags](docs/MERGE_TAGS_AND_FORMS.md)
- [Hướng dẫn vận hành & Triển khai Production](docs/DEPLOYMENT.md)

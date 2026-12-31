# Hướng dẫn vận hành & Triển khai Production

## 1. Quy trình vận hành dành cho Admin

1. **Tạo & phát hành chiến dịch**:
   - Vào **Chiến dịch** → **+ Tạo chiến dịch**, chọn mục đích để áp dụng preset hoặc tự thiết kế bằng Form Builder.
   - Chuyển trạng thái sang **Đang mở** và thiết lập khung thời gian (`dd/mm/yyyy HH:mm`) cùng giới hạn slot.
   - Dùng nút **Chép link** hoặc **Mã QR** (tải file SVG) để chia sẻ cho người đăng ký.
   - Có thể **Nhân bản chiến dịch** để tái sử dụng nhanh cấu hình form cho đợt tiếp theo (bản sao được tạo ở trạng thái **Nháp**).
2. **Duyệt & quản lý hồ sơ**:
   - Vào **Danh sách** của chiến dịch để tìm kiếm, lọc theo trạng thái hoặc tình trạng check-in.
   - Chọn nhiều dòng để **Duyệt / Từ chối (kèm lý do) / Xóa hàng loạt**.
   - Bấm **Chi tiết** để xem ảnh/tệp đính kèm, thành viên hộ/đội, sửa thông tin hoặc check-in thủ công.
3. **Check-in tại sự kiện**:
   - Mở **Check-in QR** của chiến dịch.
   - Quét bằng camera trình duyệt (cần HTTPS), máy quét mã vạch USB hoặc nhập mã `REG-YYYY-XXXX` / SĐT.
   - Bật tùy chọn **Cho phép check-in hồ sơ đang chờ duyệt** nếu sự kiện hỗ trợ check-in tại chỗ.
4. **Xuất tài liệu & báo cáo**:
   - Tạo mẫu trong **Mẫu tài liệu** (hỗ trợ `header_html`, `footer_html`, `table_columns` gồm cả `checked_in_at`).
   - Tại trang Chiến dịch hoặc Danh sách, chọn mẫu để **Xem trước & In**, xuất **PDF**, **Word**, hoặc **Excel** (Excel tôn trọng bộ lọc hiện tại).
   - Xem thống kê khảo sát (`rating`, `likert`, `select`/`radio`/`checkbox`) tại trang **Báo cáo**.

## 2. Checklist triển khai Production

### Biến môi trường (`.env`)
```env
APP_NAME="SmartList & DocGen"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ten-mien-cua-ban.vn

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartlist
DB_USERNAME=smartlist_user
DB_PASSWORD=mat-khau-manh

QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.provider.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@ten-mien-cua-ban.vn"
MAIL_FROM_NAME="${APP_NAME}"
```

### Lệnh triển khai
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Chạy Queue Worker (gửi email tự động)
Dùng Supervisor (hoặc systemd) để duy trì tiến trình:
```ini
[program:smartlist-queue]
command=php /path/to/app/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/app/storage/logs/worker.log
```

### Lưu ý bảo mật & hạ tầng
- **Bắt buộc HTTPS** nếu dùng tính năng quét QR bằng camera trên trình duyệt di động/laptop.
- Đổi mật khẩu mặc định của tài khoản `admin@smartlist.vn` ngay sau lần đăng nhập đầu tiên.
- Đảm bảo quyền ghi cho `storage/` và `bootstrap/cache/`.
- Định kỳ sao lưu cơ sở dữ liệu và thư mục `storage/app/public/registration-files/`.

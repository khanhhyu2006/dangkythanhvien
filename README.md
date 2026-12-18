# SmartList & DocGen

Ứng dụng Laravel quản lý chiến dịch đăng ký, danh sách người tham gia, mẫu tài liệu động và xuất Word/Excel/PDF.

## Chạy dự án

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Mặc định SQLite được dùng trong môi trường phát triển. Để dùng MySQL 8, cập nhật các biến `DB_*` trong `.env`.

Tài khoản quản trị mẫu:

- Email: `admin@smartlist.vn`
- Mật khẩu: `admin123`

## Tính năng

- Danh sách chiến dịch công khai và form đăng ký động
- Kiểm tra thời gian, giới hạn slot và trùng số điện thoại
- Mã tra cứu tự sinh, trang tra cứu và mã QR
- Phiếu xác nhận cá nhân bằng PDF
- Quản trị chiến dịch, duyệt/từ chối, xóa mềm và khôi phục đăng ký
- Trình soạn thảo HTML động kèm merge tags
- Xem trước/in, xuất PDF, Word và Excel
- Lịch sử xuất file

## Kiểm thử

```bash
php artisan test
```

# Kiến trúc hệ thống, ERD & Bảo mật

## 1. Tổ chức mã nguồn

| Thư mục | Trách nhiệm chính |
| --- | --- |
| `app/Models/` | Eloquent models: `User`, `Campaign`, `Registration`, `DocTemplate`, `ExportLog` |
| `app/Http/Controllers/PublicRegistrationController.php` | Danh sách chiến dịch, form đăng ký động, xác nhận, QR, tra cứu, phiếu PDF cá nhân |
| `app/Http/Controllers/AuthController.php` | Đăng nhập/đăng xuất session, điều hướng vào `/admin/dashboard` |
| `app/Http/Controllers/Admin/DashboardController.php` | Tổng quan KPI toàn hệ thống và báo cáo khảo sát từng chiến dịch |
| `app/Http/Controllers/Admin/CampaignController.php` | CRUD chiến dịch, thùng rác/khôi phục/xóa vĩnh viễn, QR chiến dịch, nhân bản |
| `app/Http/Controllers/Admin/RegistrationController.php` | Danh sách, lọc, chi tiết, thêm/sửa thủ công, duyệt/từ chối kèm lý do, bulk actions |
| `app/Http/Controllers/Admin/CheckinController.php` | Check-in QR (JSON/form), trích mã từ URL QR, hủy check-in |
| `app/Http/Controllers/Admin/TemplateController.php` | CRUD mẫu tài liệu động (`list` / `individual`) |
| `app/Http/Controllers/Admin/DocumentExportController.php` | Xem trước/in, xuất PDF (`DomPDF`), Word (`PhpWord`), Excel (`Maatwebsite Excel`), lịch sử xuất |
| `app/Http/Controllers/Admin/UserController.php` | Quản lý tài khoản quản trị (chỉ `super_admin`) |
| `app/Http/Controllers/Admin/ProfileController.php` | Cập nhật thông tin & đổi mật khẩu cá nhân |
| `app/Mail/` | `RegistrationSubmittedMail`, `RegistrationStatusChangedMail` (`ShouldQueue`) |
| `app/Exports/RegistrationExport.php` | Xuất `.xlsx` hỗ trợ lọc `status`/`q`, cột động, thành viên hộ/đội, trạng thái, check-in |
| `app/Support/HtmlSanitizer.php` | Lọc HTML mẫu tài liệu bằng `DOMDocument` chống Stored XSS |
| `app/Http/Middleware/EnsureSuperAdmin.php` | Alias middleware `super_admin` bảo vệ route nhạy cảm |

## 2. Sơ đồ CSDL (ERD)

```mermaid
erDiagram
    USERS ||--o{ CAMPAIGNS : creates
    USERS ||--o{ REGISTRATIONS : checks_in
    USERS ||--o{ EXPORT_LOGS : performs
    CAMPAIGNS ||--o{ REGISTRATIONS : has
    CAMPAIGNS ||--o{ DOC_TEMPLATES : owns
    CAMPAIGNS ||--o{ EXPORT_LOGS : logged_for
    DOC_TEMPLATES ||--o{ EXPORT_LOGS : used_in

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "super_admin | editor"
        timestamps timestamps
    }

    CAMPAIGNS {
        bigint id PK
        bigint created_by FK
        string title
        string slug UK
        text description
        string form_purpose
        int max_slots
        datetime start_at
        datetime end_at
        enum status "draft | open | closed"
        string registration_mode "individual | household | custom"
        json member_fields
        json form_schema
        datetime deleted_at
        timestamps timestamps
    }

    REGISTRATIONS {
        bigint id PK
        bigint campaign_id FK
        string reg_code UK
        string full_name
        string phone
        string email
        json extra_data
        text note
        enum status "pending | approved | rejected"
        text rejection_reason
        timestamp checked_in_at
        bigint checked_in_by FK
        datetime deleted_at
        timestamps timestamps
    }

    DOC_TEMPLATES {
        bigint id PK
        bigint campaign_id FK "nullable (global)"
        string template_purpose
        string name
        enum type "list | individual"
        enum page_size "A4 | A5"
        enum orientation "portrait | landscape"
        longtext content_html
        text header_html
        text footer_html
        json table_columns
        boolean include_all_statuses
        boolean is_default
        timestamps timestamps
    }

    EXPORT_LOGS {
        bigint id PK
        bigint user_id FK
        bigint campaign_id FK
        bigint template_id FK "nullable"
        enum format "docx | xlsx | pdf | print"
        int total_records
        timestamp exported_at
        timestamps timestamps
    }
```

## 3. Phân quyền (RBAC)

| Chức năng | `super_admin` | `editor` |
| --- | :---: | :---: |
| Dashboard, Báo cáo khảo sát | Có | Có |
| Tạo/sửa/nhân bản/xóa mềm chiến dịch, QR | Có | Có |
| Quản lý đăng ký, duyệt/từ chối, bulk actions | Có | Có |
| Check-in QR & hủy check-in | Có | Có |
| Mẫu tài liệu & xuất PDF/Word/Excel | Có | Có |
| Đổi thông tin & mật khẩu cá nhân | Có | Có |
| Xóa vĩnh viễn chiến dịch / đăng ký (`/force`, bulk `force_delete`) | **Có** | Không (`403`) |
| Quản lý tài khoản quản trị (`/admin/users`) | **Có** | Không (`403`) |

> Hệ thống chặn tự xóa chính mình và chặn hạ quyền hoặc xóa `super_admin` cuối cùng.

## 4. Rate Limiting & Cơ chế bảo mật

- **Rate Limiters (`AppServiceProvider`)**:
  - `login`: 10 lần/phút (theo IP + email) trên `POST /dang-nhap`.
  - `public-register`: 15 lần/phút (theo IP) trên `POST /dang-ky/{slug}`.
  - `public-lookup`: 30 lần/phút (theo IP) trên `GET /tra-cuu`.
- **Chống race condition**: kiểm tra `max_slots` (`activeRegistrationsCount()` không tính đơn `rejected`), sinh mã `REG-YYYY-XXXX` và tạo bản ghi được bọc trong `DB::transaction` + `Campaign::lockForUpdate()`.
- **Chống Stored XSS**: HTML của mẫu tài liệu luôn đi qua `HtmlSanitizer::clean()` trước khi xem trước hoặc xuất PDF/Word (loại thẻ `script`, `iframe`, `form`,..., thuộc tính `on*`, `srcdoc`, URL `javascript:` / `vbscript:` / `data:` không phải ảnh).
- **Chống IDOR**: mọi thao tác hàng loạt (`bulk`) luôn scope theo `$campaign->registrations()->whereIn('id', $ids)`.
- **File tạm Word**: xuất `.docx` dùng tên UUID duy nhất (`temp-export-*.docx`) và tự xóa sau khi tải (`deleteFileAfterSend(true)`).

# Form Builder, Presets & Merge Tags

## 1. Các kiểu trường hỗ trợ (13 kiểu)

| Mã kiểu (`type`) | Hiển thị | Quy tắc validation (`PublicRegistrationController`) |
| --- | --- | --- |
| `text` | Văn bản ngắn | `string`, `max:150` |
| `textarea` | Nội dung dài | `string`, `max:2000` |
| `email` | Email | `email`, `max:150` |
| `tel` | Số điện thoại | `string`, `max:20` (nếu `key === 'phone'`: unique theo `campaign_id` trừ đơn `rejected` và đã xóa mềm) |
| `number` | Số | `numeric` |
| `date` | Ngày | `date` (hiển thị/xuất định dạng `d/m/Y`) |
| `time` | Giờ | `date_format:H:i` |
| `select` | Danh sách thả xuống | `Rule::in($options)` |
| `radio` | Chọn một | `Rule::in($options)` |
| `checkbox` (có `options`) | Chọn nhiều | `array`, từng phần tử `Rule::in($options)` |
| `checkbox` (không `options`) | Checkbox cam kết đơn | Nếu bắt buộc: `accepted`; ngược lại: `nullable|boolean` |
| `file` | Tệp đính kèm | `file`, `mimes:jpg,jpeg,png,pdf,doc,docx`, `max:5120` (5MB), lưu ở disk `public` thư mục `registration-files` |
| `rating` | Đánh giá 1–5 sao | `integer`, `between:1,5` (có thống kê điểm TB trên báo cáo) |
| `likert` | Ma trận Likert | `array` (khi bắt buộc: đủ `size` theo số tiêu chí), từng giá trị `integer|between:1,5` |

> Mẹo Form Builder: khi gõ **Tên hiển thị**, ô **Mã trường** sẽ tự động chuyển tiếng Việt không dấu sang dạng `snake_case`. Bạn có thể dùng nút **↑ / ↓** để thay đổi thứ tự các trường.

## 2. 7 Preset mục đích chiến dịch

| `form_purpose` | Mục đích | Đặc điểm nổi bật |
| --- | --- | --- |
| `custom` | Thiết kế riêng | Không ép trường cố định, tự thêm trường từ đầu |
| `event` | Tham gia sự kiện | Có đơn vị, số người đi kèm, ca tham gia, ăn uống, phương tiện |
| `member` | Tuyển thành viên | Có ảnh chân dung (`file`), ngày sinh, ban mong muốn, cam kết nội quy (`checkbox`) |
| `household` | Đăng ký theo hộ | Chủ hộ + danh sách nhiều thành viên động (`member_fields`) |
| `survey` | Khảo sát / ý kiến | Có nhóm tuổi, `rating`, ma trận `likert`, `checkbox` nhiều lựa chọn |
| `competition` | Thi đấu / cuộc thi | Có hình thức Cá nhân / Đồng đội; khi chọn **Đồng đội** sẽ bắt buộc `team_name` và danh sách thành viên |
| `other` | Mục đích tùy chỉnh | Form gọn gồm họ tên, SĐT, ghi chú |

## 3. Bảng tra cứu Merge Tags

### Dùng cho mẫu **Danh sách** (`type = list`)
| Merge Tag | Giá trị thay thế |
| --- | --- |
| `{{ten_dot_dang_ky}}` | Tên chiến dịch |
| `{{ngay_xuat}}` | Ngày giờ xuất (`d/m/Y H:i`) |
| `{{tong_so_luong}}` | Số lượng bản ghi trong bảng đang xuất |
| `{{tong_da_xac_nhan}}` | Tổng số hồ sơ `approved` của chiến dịch |
| `{{tong_cho_duyet}}` | Tổng số hồ sơ `pending` của chiến dịch |
| `{{tong_tu_choi}}` | Tổng số hồ sơ `rejected` của chiến dịch |
| `{{bang_danh_sach}}` | Bảng HTML tự sinh theo `table_columns` đã chọn |

### Dùng cho mẫu **Từng cá nhân** (`type = individual`)
| Merge Tag | Giá trị thay thế |
| --- | --- |
| `{{ten_dot_dang_ky}}` | Tên chiến dịch |
| `{{ngay_xuat}}` | Ngày giờ xuất (`d/m/Y H:i`) |
| `{{ma_dang_ky}}` | Mã tra cứu `REG-YYYY-XXXX` |
| `{{ho_va_ten}}` | Họ và tên |
| `{{so_dien_thoai}}` | Số điện thoại |
| `{{email}}` | Email |
| `{{ghi_chu}}` | Ghi chú |
| `{{trang_thai}}` | Trạng thái tiếng Việt (`Chờ duyệt` / `Đã xác nhận` / `Từ chối`) |
| `{{ma_qr}}` | Thẻ `<img>` QR base64 SVG (ở PDF/Xem trước) |
| `{{ten_ho}}` | Tên hộ gia đình / tên đội nhóm |
| `{{danh_sach_thanh_vien}}` | Danh sách thành viên hộ/đội theo cấu hình `member_fields` |
| `{{<ma_truong>}}` | Mọi trường tùy chỉnh trong `form_schema`, ví dụ `{{don_vi}}`, `{{session}}` |

> Lưu ý: khi xuất **Word (`.docx`)**, ảnh base64 SVG của `{{ma_qr}}` được thay bằng văn bản mã đăng ký để tương thích XML của `PhpWord`.

## 4. Các cột chuẩn trong `table_columns`
`stt`, `reg_code`, `full_name`, `household_name`, `household_members`, `ngay_sinh`, `phone`, `email`, `status`, `checked_in_at`, `note`, kèm các mã trường tùy chỉnh từ chiến dịch.

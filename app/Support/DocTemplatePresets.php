<?php

namespace App\Support;

class DocTemplatePresets
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'custom' => [
                'label' => 'Thiết kế riêng',
                'description' => 'Khung tối giản dễ tự thiết kế',
                'list' => [
                    'name' => 'Mẫu danh sách thiết kế riêng',
                    'page_size' => 'A4',
                    'orientation' => 'portrait',
                    'columns' => ['stt', 'reg_code', 'full_name', 'phone', 'status', 'note'],
                    'header_html' => '<p style="text-align:right;font-size:11px;color:#64748b">Ngày xuất: {{ngay_xuat}}</p>',
                    'content_html' => '<h2 style="text-align:center;margin-bottom:6px">{{ten_dot_dang_ky}}</h2><p style="text-align:center;color:#475569;margin-top:0">Tổng số bản ghi: <b>{{tong_so_luong}}</b> ({{tong_da_xac_nhan}} đã xác nhận · {{tong_cho_duyet}} chờ duyệt)</p>{{bang_danh_sach}}',
                    'footer_html' => '<table style="width:100%;margin-top:28px;border:0"><tr><td style="width:50%;border:0"></td><td style="width:50%;text-align:center;border:0"><b>NGƯỜI LẬP DANH SÁCH</b><br/><i>(Ký và ghi rõ họ tên)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Phiếu xác nhận thiết kế riêng',
                    'page_size' => 'A5',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<p style="text-align:right;font-size:11px;color:#64748b">Ngày xuất: {{ngay_xuat}}</p>',
                    'content_html' => '<h2 style="text-align:center;margin-bottom:4px">PHIẾU XÁC NHẬN</h2><p style="text-align:center;color:#475569;margin-top:0">{{ten_dot_dang_ky}}</p><table style="width:100%;border-collapse:collapse;margin-top:12px"><tr><td style="border:1px solid #cbd5e1;padding:8px;width:38%;background:#f8fafc"><b>Mã đăng ký</b></td><td style="border:1px solid #cbd5e1;padding:8px"><b>{{ma_dang_ky}}</b></td></tr><tr><td style="border:1px solid #cbd5e1;padding:8px;background:#f8fafc"><b>Họ và tên</b></td><td style="border:1px solid #cbd5e1;padding:8px">{{ho_va_ten}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:8px;background:#f8fafc"><b>Số điện thoại</b></td><td style="border:1px solid #cbd5e1;padding:8px">{{so_dien_thoai}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:8px;background:#f8fafc"><b>Email</b></td><td style="border:1px solid #cbd5e1;padding:8px">{{email}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:8px;background:#f8fafc"><b>Ghi chú</b></td><td style="border:1px solid #cbd5e1;padding:8px">{{ghi_chu}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:8px;background:#f8fafc"><b>Trạng thái</b></td><td style="border:1px solid #cbd5e1;padding:8px"><b>{{trang_thai}}</b></td></tr></table><p style="text-align:center;margin-top:16px">{{ma_qr}}</p>',
                    'footer_html' => '<p style="text-align:center;font-size:11px;color:#64748b">Vui lòng xuất trình mã này khi cần đối chiếu thông tin.</p>',
                ],
            ],
            'event' => [
                'label' => 'Sự kiện',
                'description' => 'Bảng điểm danh & Thẻ mời QR',
                'list' => [
                    'name' => 'Danh sách đại biểu / điểm danh sự kiện',
                    'page_size' => 'A4',
                    'orientation' => 'landscape',
                    'columns' => ['stt', 'reg_code', 'full_name', 'phone', 'organization', 'session', 'meal', 'checked_in_at', 'status'],
                    'header_html' => '<table style="width:100%;border-collapse:collapse;border-bottom:2px solid #4f46e5;margin-bottom:10px"><tr><td style="padding:8px 0;border:0"><b>BAN TỔ CHỨC SỰ KIỆN</b><br/><span style="font-size:11px;color:#64748b">Bộ phận Đón tiếp &amp; Check-in</span></td><td style="padding:8px 0;text-align:right;font-size:11px;color:#64748b;border:0">Mẫu điểm danh đại biểu<br/>Ngày xuất: {{ngay_xuat}}</td></tr></table>',
                    'content_html' => '<h1 style="text-align:center;color:#312e81;margin:8px 0 4px">DANH SÁCH ĐẠI BIỂU / KHÁCH MỜI ĐIỂM DANH</h1><p style="text-align:center;margin:0 0 12px"><b>Chương trình:</b> {{ten_dot_dang_ky}}</p><table style="width:100%;border-collapse:collapse;background:#eef2ff;margin-bottom:12px"><tr><td style="border:1px solid #c7d2fe;padding:7px;text-align:center"><b>Tổng đăng ký:</b> {{tong_so_luong}}</td><td style="border:1px solid #c7d2fe;padding:7px;text-align:center"><b>Đã xác nhận:</b> {{tong_da_xac_nhan}}</td><td style="border:1px solid #c7d2fe;padding:7px;text-align:center"><b>Chờ duyệt:</b> {{tong_cho_duyet}}</td><td style="border:1px solid #c7d2fe;padding:7px;text-align:center"><b>Từ chối:</b> {{tong_tu_choi}}</td></tr></table>{{bang_danh_sach}}',
                    'footer_html' => '<table style="width:100%;margin-top:26px;border:0"><tr><td style="width:50%;text-align:center;border:0"><b>BỘ PHẬN ĐÓN TIẾP / CHECK-IN</b><br/><i>(Ký và ghi rõ họ tên)</i></td><td style="width:50%;text-align:center;border:0"><b>TRƯỞNG BAN TỔ CHỨC</b><br/><i>(Ký, đóng dấu và ghi rõ họ tên)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Thẻ xác nhận tham dự sự kiện',
                    'page_size' => 'A5',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<table style="width:100%;background:#4f46e5;color:#ffffff;border-collapse:collapse"><tr><td style="padding:12px;text-align:center;border:0"><b>BAN TỔ CHỨC SỰ KIỆN</b><br/><span style="font-size:12px">THẺ XÁC NHẬN THAM DỰ / CHECK-IN</span></td></tr></table>',
                    'content_html' => '<h2 style="text-align:center;color:#312e81;margin:12px 0 4px">{{ten_dot_dang_ky}}</h2><p style="text-align:center;margin:0 0 12px;color:#475569">Mã vé: <b>{{ma_dang_ky}}</b> · Trạng thái: <b>{{trang_thai}}</b></p><table style="width:100%;border-collapse:collapse"><tr><td style="border:1px solid #cbd5e1;padding:7px;width:40%;background:#f8fafc"><b>Họ và tên khách mời</b></td><td style="border:1px solid #cbd5e1;padding:7px"><b>{{ho_va_ten}}</b></td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f8fafc"><b>Đơn vị / Công ty</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{organization}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f8fafc"><b>Số điện thoại</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{so_dien_thoai}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f8fafc"><b>Khung giờ / Ca</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{session}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f8fafc"><b>Nhu cầu ăn uống</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{meal}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f8fafc"><b>Phương tiện</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{transport}}</td></tr></table><p style="text-align:center;margin:14px 0 6px">{{ma_qr}}</p><p style="text-align:center;font-size:11px;color:#475569;margin:0">Quét mã QR tại quầy lễ tân để hoàn tất check-in.</p>',
                    'footer_html' => '<p style="text-align:center;font-size:10px;color:#64748b;margin-top:10px">Vui lòng đến sớm 15 phút để làm thủ tục đón tiếp. Ngày xuất: {{ngay_xuat}}</p>',
                ],
            ],
            'member' => [
                'label' => 'Thành viên',
                'description' => 'Văn bản hành chính & Đơn gia nhập',
                'list' => [
                    'name' => 'Danh sách ứng viên / thành viên gia nhập',
                    'page_size' => 'A4',
                    'orientation' => 'landscape',
                    'columns' => ['stt', 'reg_code', 'full_name', 'birth_date', 'gender', 'phone', 'email', 'department', 'status'],
                    'header_html' => '<table style="width:100%;border-collapse:collapse;border:0;margin-bottom:8px"><tr><td style="width:45%;text-align:center;border:0;vertical-align:top"><b>ĐƠN VỊ / CÂU LẠC BỘ</b><br/><span style="font-size:11px">Số: ....../DS-TV</span></td><td style="width:55%;text-align:center;border:0;vertical-align:top"><b>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</b><br/><b>Độc lập - Tự do - Hạnh phúc</b><br/><span style="font-size:11px"><i>Ngày xuất: {{ngay_xuat}}</i></span></td></tr></table>',
                    'content_html' => '<h2 style="text-align:center;margin:10px 0 4px">DANH SÁCH ỨNG VIÊN / THÀNH VIÊN ĐĂNG KÝ GIA NHẬP</h2><p style="text-align:center;margin:0 0 10px"><b>Đợt tuyển:</b> {{ten_dot_dang_ky}}</p><p style="margin:0 0 10px">Tổng hồ sơ tiếp nhận: <b>{{tong_so_luong}}</b> (Đã duyệt: <b>{{tong_da_xac_nhan}}</b> · Chờ phỏng vấn/duyệt: <b>{{tong_cho_duyet}}</b> · Loại/Từ chối: <b>{{tong_tu_choi}}</b>).</p>{{bang_danh_sach}}',
                    'footer_html' => '<table style="width:100%;margin-top:28px;border:0"><tr><td style="width:33%;text-align:center;border:0"><b>NGƯỜI LẬP BIỂU</b><br/><i>(Ký, ghi rõ họ tên)</i></td><td style="width:33%;text-align:center;border:0"><b>BAN NHÂN SỰ</b><br/><i>(Ký, ghi rõ họ tên)</i></td><td style="width:34%;text-align:center;border:0"><b>CHỦ NHIỆM PHÊ DUYỆT</b><br/><i>(Ký, đóng dấu)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Đơn đăng ký gia nhập thành viên',
                    'page_size' => 'A4',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<p style="text-align:center;margin:0"><b>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</b><br/><b>Độc lập - Tự do - Hạnh phúc</b></p>',
                    'content_html' => '<h1 style="text-align:center;margin:14px 0 4px">ĐƠN ĐĂNG KÝ GIA NHẬP THÀNH VIÊN</h1><p style="text-align:center;margin:0 0 14px"><b>Đợt tuyển:</b> {{ten_dot_dang_ky}} · <b>Mã hồ sơ:</b> {{ma_dang_ky}}</p><p><b>I. THÔNG TIN CÁ NHÂN</b></p><table style="width:100%;border-collapse:collapse"><tr><td style="border:1px solid #334155;padding:7px;width:34%;background:#f8fafc"><b>Họ và tên</b></td><td style="border:1px solid #334155;padding:7px">{{ho_va_ten}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Ngày sinh / Giới tính</b></td><td style="border:1px solid #334155;padding:7px">{{birth_date}} · {{gender}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Số điện thoại</b></td><td style="border:1px solid #334155;padding:7px">{{so_dien_thoai}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Email</b></td><td style="border:1px solid #334155;padding:7px">{{email}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Địa chỉ / Khu vực</b></td><td style="border:1px solid #334155;padding:7px">{{address}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Ban mong muốn</b></td><td style="border:1px solid #334155;padding:7px"><b>{{department}}</b></td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Kỹ năng / Kinh nghiệm</b></td><td style="border:1px solid #334155;padding:7px">{{skills}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Cam kết nội quy</b></td><td style="border:1px solid #334155;padding:7px">{{rules_commitment}} · Trạng thái: <b>{{trang_thai}}</b></td></tr></table><p style="margin-top:12px">Tôi xin cam đoan những thông tin khai trên là đúng sự thật và cam kết tuân thủ đầy đủ nội quy của đơn vị.</p><p style="text-align:center;margin-top:12px">{{ma_qr}}</p>',
                    'footer_html' => '<table style="width:100%;margin-top:20px;border:0"><tr><td style="width:50%;text-align:center;border:0"><b>XÁC NHẬN BAN CHỦ NHIỆM</b><br/><i>(Ký, ghi rõ họ tên)</i></td><td style="width:50%;text-align:center;border:0"><b>NGƯỜI LÀM ĐƠN</b><br/><i>(Ký, ghi rõ họ tên)</i></td></tr></table>',
                ],
            ],
            'household' => [
                'label' => 'Theo hộ',
                'description' => 'Bảng kê hộ & Phiếu nhân khẩu',
                'list' => [
                    'name' => 'Bảng kê danh sách hộ gia đình',
                    'page_size' => 'A4',
                    'orientation' => 'landscape',
                    'columns' => ['stt', 'household_name', 'full_name', 'phone', 'address', 'household_size', 'residence_status', 'household_members', 'status'],
                    'header_html' => '<table style="width:100%;border-collapse:collapse;border:0;margin-bottom:8px"><tr><td style="width:45%;text-align:center;border:0;vertical-align:top"><b>KHU DÂN CƯ / TỔ DÂN PHỐ</b><br/><span style="font-size:11px">Số: ....../BK-HGD</span></td><td style="width:55%;text-align:center;border:0;vertical-align:top"><b>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</b><br/><b>Độc lập - Tự do - Hạnh phúc</b><br/><span style="font-size:11px"><i>Ngày xuất: {{ngay_xuat}}</i></span></td></tr></table>',
                    'content_html' => '<h2 style="text-align:center;margin:10px 0 4px">BẢNG KÊ DANH SÁCH ĐĂNG KÝ THEO HỘ GIA ĐÌNH</h2><p style="text-align:center;margin:0 0 10px"><b>Đợt đăng ký:</b> {{ten_dot_dang_ky}}</p><p style="margin:0 0 10px">Tổng số hộ kê khai: <b>{{tong_so_luong}} hộ</b> ({{tong_da_xac_nhan}} hộ đã xác nhận · {{tong_cho_duyet}} hộ chờ xác minh).</p>{{bang_danh_sach}}',
                    'footer_html' => '<table style="width:100%;margin-top:26px;border:0"><tr><td style="width:50%;text-align:center;border:0"><b>NGƯỜI LẬP BẢNG</b><br/><i>(Ký và ghi rõ họ tên)</i></td><td style="width:50%;text-align:center;border:0"><b>TỔ TRƯỞNG / BAN QUẢN LÝ</b><br/><i>(Ký, xác nhận và ghi rõ họ tên)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Phiếu khai báo thông tin hộ gia đình',
                    'page_size' => 'A4',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<p style="text-align:center;margin:0"><b>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</b><br/><b>Độc lập - Tự do - Hạnh phúc</b></p>',
                    'content_html' => '<h1 style="text-align:center;margin:12px 0 4px">PHIẾU KHAI BÁO THÔNG TIN HỘ GIA ĐÌNH</h1><p style="text-align:center;margin:0 0 14px">{{ten_dot_dang_ky}} · Mã phiếu: <b>{{ma_dang_ky}}</b></p><p><b>PHẦN I. THÔNG TIN CHỦ HỘ</b></p><table style="width:100%;border-collapse:collapse"><tr><td style="border:1px solid #334155;padding:7px;width:36%;background:#f8fafc"><b>Tên hộ / Nhóm đại diện</b></td><td style="border:1px solid #334155;padding:7px"><b>{{ten_ho}}</b></td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Họ và tên chủ hộ</b></td><td style="border:1px solid #334155;padding:7px">{{ho_va_ten}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Số CCCD / Mã định danh</b></td><td style="border:1px solid #334155;padding:7px">{{identity_code}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Số điện thoại</b></td><td style="border:1px solid #334155;padding:7px">{{so_dien_thoai}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Địa chỉ / Số nhà / Phòng</b></td><td style="border:1px solid #334155;padding:7px">{{address}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Tổng số nhân khẩu &amp; cư trú</b></td><td style="border:1px solid #334155;padding:7px">{{household_size}} nhân khẩu · {{residence_status}}</td></tr></table><p style="margin-top:14px"><b>PHẦN II. DANH SÁCH THÀNH VIÊN TRONG HỘ</b></p><div style="border:1px solid #334155;padding:10px;min-height:80px">{{danh_sach_thanh_vien}}</div><p style="margin-top:10px">Trạng thái hồ sơ: <b>{{trang_thai}}</b> · Ngày xuất: {{ngay_xuat}}</p><p style="text-align:center;margin-top:10px">{{ma_qr}}</p>',
                    'footer_html' => '<table style="width:100%;margin-top:20px;border:0"><tr><td style="width:50%;text-align:center;border:0"><b>ĐẠI DIỆN ĐỊA PHƯƠNG</b><br/><i>(Ký, ghi rõ họ tên)</i></td><td style="width:50%;text-align:center;border:0"><b>CHỦ HỘ KÊ KHAI</b><br/><i>(Ký, ghi rõ họ tên)</i></td></tr></table>',
                ],
            ],
            'survey' => [
                'label' => 'Khảo sát',
                'description' => 'Báo cáo khảo sát & Phiếu góp ý',
                'list' => [
                    'name' => 'Báo cáo tổng hợp kết quả khảo sát',
                    'page_size' => 'A4',
                    'orientation' => 'landscape',
                    'columns' => ['stt', 'reg_code', 'respondent', 'age_group', 'satisfaction', 'criteria', 'liked', 'feedback'],
                    'header_html' => '<table style="width:100%;border-collapse:collapse;border-bottom:2px solid #0284c7;margin-bottom:10px"><tr><td style="padding:8px 0;border:0"><b style="color:#0369a1">BỘ PHẬN KHẢO SÁT &amp; CHẤT LƯỢNG</b><br/><span style="font-size:11px;color:#64748b">Báo cáo phản hồi người tham gia</span></td><td style="padding:8px 0;text-align:right;font-size:11px;color:#64748b;border:0">Ngày tổng hợp: {{ngay_xuat}}</td></tr></table>',
                    'content_html' => '<h1 style="text-align:center;color:#0c4a6e;margin:8px 0 4px">BÁO CÁO TỔNG HỢP KẾT QUẢ KHẢO SÁT</h1><p style="text-align:center;margin:0 0 12px"><b>Chủ đề:</b> {{ten_dot_dang_ky}} · <b>Tổng số phiếu thu về:</b> {{tong_so_luong}} phiếu</p>{{bang_danh_sach}}<table style="width:100%;border-collapse:collapse;margin-top:16px"><tr><td style="border:1px solid #bae6fd;background:#f0f9ff;padding:10px"><b>NHẬN XÉT &amp; ĐỀ XUẤT CẢI THIỆN:</b><br/><br/>.......................................................................................................................................................<br/>.......................................................................................................................................................</td></tr></table>',
                    'footer_html' => '<table style="width:100%;margin-top:24px;border:0"><tr><td style="width:55%;border:0;font-size:11px;color:#64748b">Ghi chú: Điểm chi tiết biểu đồ &amp; trung bình Likert có thể in từ trang Báo cáo của chiến dịch.</td><td style="width:45%;text-align:center;border:0"><b>PHỤ TRÁCH KHẢO SÁT</b><br/><i>(Ký và ghi rõ họ tên)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Phiếu ghi nhận phản hồi khảo sát',
                    'page_size' => 'A5',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<table style="width:100%;background:#0284c7;color:#ffffff;border-collapse:collapse"><tr><td style="padding:10px;text-align:center;border:0"><b>PHIẾU GHI NHẬN PHẢN HỒI KHẢO SÁT</b></td></tr></table>',
                    'content_html' => '<p style="text-align:center;margin:10px 0 12px;color:#0c4a6e"><b>{{ten_dot_dang_ky}}</b><br/><span style="font-size:12px;color:#475569">Mã phiếu: {{ma_dang_ky}}</span></p><table style="width:100%;border-collapse:collapse"><tr><td style="border:1px solid #cbd5e1;padding:7px;width:38%;background:#f0f9ff"><b>Người trả lời</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{respondent}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f0f9ff"><b>Nhóm đối tượng / Tuổi</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{age_group}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f0f9ff"><b>Mức độ hài lòng</b></td><td style="border:1px solid #cbd5e1;padding:7px"><b>{{satisfaction}}</b></td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f0f9ff"><b>Đánh giá từng tiêu chí</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{criteria}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f0f9ff"><b>Điểm thích / Cải thiện</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{liked}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#f0f9ff"><b>Ý kiến đóng góp</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{feedback}}</td></tr></table><p style="text-align:center;margin-top:14px">{{ma_qr}}</p>',
                    'footer_html' => '<p style="text-align:center;font-size:11px;color:#0369a1">Cảm ơn bạn đã dành thời gian chia sẻ ý kiến! Ngày xuất: {{ngay_xuat}}</p>',
                ],
            ],
            'competition' => [
                'label' => 'Thi đấu',
                'description' => 'Danh sách VĐV & Thẻ thi đấu',
                'list' => [
                    'name' => 'Danh sách vận động viên / đội thi',
                    'page_size' => 'A4',
                    'orientation' => 'landscape',
                    'columns' => ['stt', 'reg_code', 'registration_type', 'team_name', 'full_name', 'phone', 'category', 'uniform_size', 'household_members', 'status'],
                    'header_html' => '<table style="width:100%;border-collapse:collapse;border-bottom:2px solid #dc2626;margin-bottom:10px"><tr><td style="padding:8px 0;border:0"><b style="color:#991b1b">BAN TỔ CHỨC GIẢI ĐẤU</b><br/><span style="font-size:11px;color:#64748b">Tổ Trọng tài &amp; Điều phối thi đấu</span></td><td style="padding:8px 0;text-align:right;font-size:11px;color:#64748b;border:0">Danh sách chính thức<br/>Ngày xuất: {{ngay_xuat}}</td></tr></table>',
                    'content_html' => '<h1 style="text-align:center;color:#991b1b;margin:8px 0 4px">DANH SÁCH VẬN ĐỘNG VIÊN &amp; ĐỘI THI CHÍNH THỨC</h1><p style="text-align:center;margin:0 0 12px"><b>Giải đấu / Cuộc thi:</b> {{ten_dot_dang_ky}}</p><table style="width:100%;border-collapse:collapse;background:#fef2f2;margin-bottom:12px"><tr><td style="border:1px solid #fecaca;padding:7px;text-align:center"><b>Tổng hồ sơ:</b> {{tong_so_luong}}</td><td style="border:1px solid #fecaca;padding:7px;text-align:center"><b>Hợp lệ / Đã duyệt:</b> {{tong_da_xac_nhan}}</td><td style="border:1px solid #fecaca;padding:7px;text-align:center"><b>Chờ kiểm tra:</b> {{tong_cho_duyet}}</td></tr></table>{{bang_danh_sach}}',
                    'footer_html' => '<p style="font-size:11px;color:#475569;margin-top:12px"><b>Lưu ý:</b> VĐV/Đội trưởng vui lòng có mặt trước giờ thi đấu 30 phút để điểm danh, kiểm tra đồng phục và xác nhận điều kiện sức khỏe.</p><table style="width:100%;margin-top:18px;border:0"><tr><td style="width:50%;text-align:center;border:0"><b>TỔ TRỌNG TÀI / CHUYÊN MÔN</b><br/><i>(Ký và ghi rõ họ tên)</i></td><td style="width:50%;text-align:center;border:0"><b>TRƯỞNG BAN TỔ CHỨC</b><br/><i>(Ký, đóng dấu và ghi rõ họ tên)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Thẻ vận động viên / xác nhận đội thi',
                    'page_size' => 'A5',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<table style="width:100%;background:#dc2626;color:#ffffff;border-collapse:collapse"><tr><td style="padding:12px;text-align:center;border:0"><b>THẺ VẬN ĐỘNG VIÊN / ĐỘI THI</b><br/><span style="font-size:11px">{{ten_dot_dang_ky}}</span></td></tr></table>',
                    'content_html' => '<p style="text-align:center;margin:10px 0">Số báo danh / Mã ĐK: <b style="font-size:16px;color:#991b1b">{{ma_dang_ky}}</b> · Trạng thái: <b>{{trang_thai}}</b></p><table style="width:100%;border-collapse:collapse"><tr><td style="border:1px solid #cbd5e1;padding:7px;width:40%;background:#fef2f2"><b>Hạng mục thi đấu</b></td><td style="border:1px solid #cbd5e1;padding:7px"><b>{{category}}</b></td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#fef2f2"><b>Hình thức &amp; Tên đội</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{registration_type}} · {{ten_ho}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#fef2f2"><b>VĐV / Đội trưởng</b></td><td style="border:1px solid #cbd5e1;padding:7px"><b>{{ho_va_ten}}</b></td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#fef2f2"><b>Số điện thoại</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{so_dien_thoai}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#fef2f2"><b>Size áo đồng phục</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{uniform_size}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#fef2f2"><b>Thành viên đội</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{danh_sach_thanh_vien}}</td></tr><tr><td style="border:1px solid #cbd5e1;padding:7px;background:#fef2f2"><b>Cam kết sức khỏe</b></td><td style="border:1px solid #cbd5e1;padding:7px">{{health_commitment}}</td></tr></table><p style="text-align:center;margin-top:14px">{{ma_qr}}</p>',
                    'footer_html' => '<p style="text-align:center;font-size:10px;color:#64748b">Xuất trình thẻ này khi làm thủ tục ra sân. Ngày xuất: {{ngay_xuat}}</p>',
                ],
            ],
            'other' => [
                'label' => 'Tùy chỉnh',
                'description' => 'Mẫu văn bản chuẩn dùng chung',
                'list' => [
                    'name' => 'Mẫu danh sách tổng hợp',
                    'page_size' => 'A4',
                    'orientation' => 'portrait',
                    'columns' => ['stt', 'reg_code', 'full_name', 'phone', 'status', 'note'],
                    'header_html' => '<p style="text-align:right;font-size:11px;color:#64748b">Ngày xuất: {{ngay_xuat}}</p>',
                    'content_html' => '<h2 style="text-align:center;margin-bottom:4px">DANH SÁCH ĐĂNG KÝ</h2><p style="text-align:center;margin-top:0"><b>{{ten_dot_dang_ky}}</b> · Tổng số: {{tong_so_luong}}</p>{{bang_danh_sach}}',
                    'footer_html' => '<table style="width:100%;margin-top:26px;border:0"><tr><td style="width:50%;text-align:center;border:0"><b>NGƯỜI LẬP DANH SÁCH</b><br/><i>(Ký và ghi rõ họ tên)</i></td><td style="width:50%;text-align:center;border:0"><b>XÁC NHẬN</b><br/><i>(Ký và ghi rõ họ tên)</i></td></tr></table>',
                ],
                'individual' => [
                    'name' => 'Phiếu xác nhận đăng ký',
                    'page_size' => 'A5',
                    'orientation' => 'portrait',
                    'columns' => [],
                    'header_html' => '<p style="text-align:right;font-size:11px;color:#64748b">Ngày xuất: {{ngay_xuat}}</p>',
                    'content_html' => '<h2 style="text-align:center;margin-bottom:4px">PHIẾU XÁC NHẬN ĐĂNG KÝ</h2><p style="text-align:center;margin-top:0">{{ten_dot_dang_ky}}</p><table style="width:100%;border-collapse:collapse"><tr><td style="border:1px solid #334155;padding:7px;width:38%;background:#f8fafc"><b>Mã đăng ký</b></td><td style="border:1px solid #334155;padding:7px"><b>{{ma_dang_ky}}</b></td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Họ và tên</b></td><td style="border:1px solid #334155;padding:7px">{{ho_va_ten}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Số điện thoại</b></td><td style="border:1px solid #334155;padding:7px">{{so_dien_thoai}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Email</b></td><td style="border:1px solid #334155;padding:7px">{{email}}</td></tr><tr><td style="border:1px solid #334155;padding:7px;background:#f8fafc"><b>Trạng thái</b></td><td style="border:1px solid #334155;padding:7px"><b>{{trang_thai}}</b></td></tr></table><p style="text-align:center;margin-top:14px">{{ma_qr}}</p>',
                    'footer_html' => '',
                ],
            ],
        ];
    }

    /**
     * @return array{name: string, page_size: string, orientation: string, columns: list<string>, header_html: string, content_html: string, footer_html: string}
     */
    public static function get(string $purpose, string $type = 'list'): array
    {
        $all = self::all();
        $group = $all[$purpose] ?? $all['other'];
        $safeType = $type === 'individual' ? 'individual' : 'list';

        return $group[$safeType];
    }
}

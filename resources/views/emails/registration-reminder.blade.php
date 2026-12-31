<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhắc lịch tham gia</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    @php
        $header = $headerTitle ?? 'Nhắc lịch & Vé check-in';
        $body = $bodyText ?? 'Hồ sơ của bạn đã được xác nhận. Vui lòng mang theo mã đăng ký hoặc tải phiếu xác nhận có mã QR dưới đây để check-in nhanh khi tham gia:';
        $footer = $footerText ?? ('Trân trọng,'."\n".config('app.name', 'SmartList & DocGen'));
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:#0f172a;color:#ffffff;padding:20px 24px;">
                <h1 style="margin:0;font-size:20px;">{{ $header }}</h1>
                <p style="margin:6px 0 0;font-size:13px;opacity:0.9;">{{ $registration->campaign->title }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.6;">
                <p style="margin-top:0;">Xin chào <b>{{ $registration->full_name }}</b>,</p>
                <p>{!! nl2br(e($body)) !!}</p>
                <div style="margin:18px 0;padding:14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;text-align:center;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;">Mã check-in</div>
                    <div style="margin-top:4px;font-size:22px;font-weight:bold;color:#4f46e5;letter-spacing:1px;">{{ $registration->reg_code }}</div>
                </div>
                <p style="margin-bottom:20px;">
                    <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" style="display:inline-block;padding:10px 18px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;margin-right:8px;">Tải phiếu PDF &amp; QR</a>
                    <a href="{{ route('public.lookup', ['ma' => $registration->reg_code]) }}" style="display:inline-block;padding:10px 18px;background:#0f172a;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">Xem hồ sơ</a>
                </p>
                <p style="margin-bottom:0;font-size:12px;color:#64748b;">{!! nl2br(e($footer)) !!}</p>
            </td>
        </tr>
    </table>
</body>
</html>

<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cập nhật trạng thái đăng ký</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    @php
        $defaultHeader = $registration->status === 'approved' ? 'Hồ sơ của bạn đã được xác nhận' : 'Thông báo kết quả đăng ký';
        $header = $headerTitle ?? $defaultHeader;
        $body = $bodyText ?? ('Hồ sơ đăng ký với mã '.$registration->reg_code.' đã được cập nhật sang trạng thái: '.$registration->statusLabel().'.');
        $footer = $footerText ?? ('Trân trọng,'."\n".config('app.name', 'SmartList & DocGen'));
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:{{ $registration->status === 'approved' ? '#059669' : '#dc2626' }};color:#ffffff;padding:20px 24px;">
                <h1 style="margin:0;font-size:20px;">{{ $header }}</h1>
                <p style="margin:6px 0 0;font-size:13px;opacity:0.9;">{{ $registration->campaign->title }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.6;">
                <p style="margin-top:0;">Xin chào <b>{{ $registration->full_name }}</b>,</p>
                <p>{!! nl2br(e($body)) !!}</p>
                @if($registration->status === 'rejected' && $registration->rejection_reason)
                    <div style="margin:16px 0;padding:12px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#991b1b;font-size:13px;">
                        <b>Lý do từ chối:</b> {{ $registration->rejection_reason }}
                    </div>
                @endif
                <p style="margin-top:20px;margin-bottom:20px;">
                    <a href="{{ route('public.lookup', ['ma' => $registration->reg_code]) }}" style="display:inline-block;padding:10px 18px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;margin-right:8px;">Tra cứu hồ sơ</a>
                    <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" style="display:inline-block;padding:10px 18px;background:#0f172a;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">Tải phiếu PDF</a>
                </p>
                <p style="margin-bottom:0;font-size:12px;color:#64748b;">{!! nl2br(e($footer)) !!}</p>
            </td>
        </tr>
    </table>
</body>
</html>

<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Xác nhận đăng ký</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    @php
        $accent = $accentColor ?? '#4f46e5';
        $header = $headerTitle ?? 'Xác nhận đã nhận đăng ký';
        $greeting = $greetingText ?? ('Xin chào '.$registration->full_name.',');
        $intro = $introText ?? 'Hệ thống đã tiếp nhận hồ sơ đăng ký của bạn. Vui lòng lưu lại mã đăng ký dưới đây để tra cứu và check-in:';
        $footer = $footerText ?? 'Nếu bạn không thực hiện đăng ký này, vui lòng bỏ qua email này.';
        $lookupVisible = $showLookupButton ?? true;
        $pdfVisible = $showPdfButton ?? true;
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:{{ $accent }};color:#ffffff;padding:20px 24px;">
                <h1 style="margin:0;font-size:20px;">{{ $header }}</h1>
                <p style="margin:6px 0 0;font-size:13px;opacity:0.9;">{{ $registration->campaign->title }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.6;">
                @if($greeting !== '')
                    <p style="margin-top:0;font-weight:bold;">{{ $greeting }}</p>
                @endif
                @if($intro !== '')
                    <p>{!! nl2br(e($intro)) !!}</p>
                @endif
                <div style="margin:18px 0;padding:14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;text-align:center;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;">Mã đăng ký</div>
                    <div style="margin-top:4px;font-size:22px;font-weight:bold;color:{{ $accent }};letter-spacing:1px;">{{ $registration->reg_code }}</div>
                    <div style="margin-top:6px;font-size:12px;color:#475569;">Trạng thái hiện tại: <b>{{ $registration->statusLabel() }}</b></div>
                </div>
                @if($lookupVisible || $pdfVisible)
                    <p style="margin-bottom:20px;">
                        @if($lookupVisible)
                            <a href="{{ route('public.lookup', ['ma' => $registration->reg_code]) }}" style="display:inline-block;padding:10px 18px;background:{{ $accent }};color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;margin-right:8px;margin-bottom:8px;">Tra cứu hồ sơ</a>
                        @endif
                        @if($pdfVisible)
                            <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" style="display:inline-block;padding:10px 18px;background:#0f172a;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;margin-bottom:8px;">Tải phiếu PDF</a>
                        @endif
                    </p>
                @endif
                @if($footer !== '')
                    <p style="margin-bottom:0;font-size:12px;color:#64748b;">{!! nl2br(e($footer)) !!}</p>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>

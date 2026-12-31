<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Xem trước &amp; In - {{ $campaign->title }}</title>
    <style>
        @page { size: {{ strtolower($template->page_size) }} {{ $template->orientation }}; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 13px; padding: 20mm; color: #1e293b; }
        .toolbar { position: fixed; right: 20px; top: 20px; display: flex; gap: 8px; }
        @media print { .toolbar { display: none; } body { padding: 0; } }
        .btn { padding: 10px 16px; border: 0; border-radius: 8px; font-weight: bold; cursor: pointer; }
        .btn-primary { background: #4f46e5; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #0f172a; }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn btn-secondary" onclick="window.close()">Đóng</button>
        <button type="button" class="btn btn-primary" onclick="window.print()">In tài liệu</button>
    </div>
    {!! $html !!}
    @if(request()->boolean('print'))
        <script>setTimeout(() => window.print(), 400);</script>
    @endif
</body>
</html>

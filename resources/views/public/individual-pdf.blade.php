<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 13px; padding: 30px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        td { border: 1px solid #334155; padding: 9px 10px; vertical-align: top; }
        .label { width: 35%; font-weight: bold; background: #f8fafc; }
        .qr { text-align: center; margin-top: 22px; }
    </style>
</head>
<body>
    <h1 style="text-align:center; margin-bottom: 4px;">PHIẾU XÁC NHẬN ĐĂNG KÝ</h1>
    <p style="text-align:center; margin-top: 0; color: #475569;">{{ $campaign->title }}</p>
    <table>
        <tr><td class="label">Mã đăng ký</td><td><b>{{ $registration->reg_code }}</b></td></tr>
        <tr><td class="label">Họ và tên</td><td>{{ $registration->full_name }}</td></tr>
        <tr><td class="label">Số điện thoại</td><td>{{ $registration->phone }}</td></tr>
        @if($registration->email)
            <tr><td class="label">Email</td><td>{{ $registration->email }}</td></tr>
        @endif
        @foreach($campaign->formFields() as $field)
            @if(!in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true))
                @php
                    $rawValue = $registration->extra_data[$field['key']] ?? null;
                    $formatted = $field['type'] === 'file' && $rawValue
                        ? basename((string) $rawValue)
                        : $registration->formatFieldValue($field, $rawValue);
                @endphp
                @if($formatted !== '')
                    <tr><td class="label">{{ $field['label'] }}</td><td>{{ $formatted }}</td></tr>
                @endif
            @endif
        @endforeach
        @if(!empty($registration->extra_data['household_name']))
            <tr><td class="label">Tên hộ / nhóm đại diện</td><td>{{ $registration->extra_data['household_name'] }}</td></tr>
        @endif
        @php $memberLines = $registration->formatHouseholdMembers($campaign); @endphp
        @if($memberLines !== [])
            <tr>
                <td class="label">Danh sách thành viên</td>
                <td>{!! implode('<br />', array_map('e', $memberLines)) !!}</td>
            </tr>
        @endif
        @if($registration->note)
            <tr><td class="label">Ghi chú</td><td>{{ $registration->note }}</td></tr>
        @endif
        <tr><td class="label">Trạng thái</td><td><b>{{ $registration->statusLabel() }}</b></td></tr>
        @if($registration->status === 'rejected' && $registration->rejection_reason)
            <tr><td class="label">Lý do từ chối</td><td>{{ $registration->rejection_reason }}</td></tr>
        @endif
        <tr><td class="label">Thời gian đăng ký</td><td>{{ $registration->created_at?->format('d/m/Y H:i') }}</td></tr>
    </table>
    @if(!empty($qrDataUri))
        <div class="qr">
            <img src="{{ $qrDataUri }}" width="130" height="130" alt="Mã QR tra cứu">
            <div style="font-size: 11px; color: #64748b; margin-top: 6px;">Quét mã QR để tra cứu thông tin đăng ký</div>
        </div>
    @endif
</body>
</html>

<?php

namespace App\Exports;

use App\Models\Campaign;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RegistrationExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(
        private Campaign $campaign,
        private string $status = '',
        private string $search = '',
        private string $checkin = ''
    ) {}

    public function collection(): Enumerable
    {
        return $this->campaign->registrations()
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->checkin === 'checked_in', fn ($q) => $q->whereNotNull('checked_in_at'))
            ->when($this->checkin === 'not_checked_in', fn ($q) => $q->whereNull('checked_in_at'))
            ->when($this->search, fn ($q) => $q->where(fn ($s) => $s
                ->where('full_name', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")
                ->orWhere('reg_code', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
                ->orWhere('extra_data', 'like', "%{$this->search}%")))
            ->latest()
            ->get()
            ->values()
            ->map(function ($item, $index) {
                $row = [
                    $index + 1,
                    $item->reg_code,
                    $item->full_name,
                    $item->phone,
                    $item->email,
                    $item->note,
                ];
                if ($this->campaign->hasMemberSection()) {
                    $row[] = $item->extra_data['household_name'] ?? $item->extra_data['team_name'] ?? '';
                    $row[] = implode("\n", $item->formatHouseholdMembers($this->campaign));
                }
                foreach ($this->campaign->formFields() as $field) {
                    if (! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true)) {
                        $rawValue = $item->extra_data[$field['key']] ?? null;
                        $row[] = $field['type'] === 'file' && $rawValue
                            ? basename((string) $rawValue)
                            : $item->formatFieldValue($field, $rawValue);
                    }
                }
                $row[] = $item->statusLabel();
                $row[] = $item->checked_in_at?->format('d/m/Y H:i') ?? 'Chưa check-in';
                $row[] = $item->created_at?->format('d/m/Y H:i');

                return $row;
            });
    }

    public function headings(): array
    {
        $headings = ['STT', 'Mã đăng ký', 'Họ và tên', 'Số điện thoại', 'Email', 'Ghi chú'];
        if ($this->campaign->hasMemberSection()) {
            $headings[] = $this->campaign->isHouseholdMode() ? 'Tên hộ / nhóm' : 'Tên đội / nhóm';
            $headings[] = 'Danh sách thành viên';
        }
        foreach ($this->campaign->formFields() as $field) {
            if (! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true)) {
                $headings[] = $field['label'];
            }
        }
        $headings[] = 'Trạng thái';
        $headings[] = 'Check-in';
        $headings[] = 'Thời gian đăng ký';

        return $headings;
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true], 'alignment' => ['horizontal' => 'center']],
        ];
    }
}

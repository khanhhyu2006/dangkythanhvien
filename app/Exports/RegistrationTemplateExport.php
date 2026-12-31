<?php

namespace App\Exports;

use App\Models\Campaign;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RegistrationTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(private Campaign $campaign) {}

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $example = ['Nguyễn Văn A', '0901234567', 'nguyenvana@example.com', 'Ghi chú mẫu'];
        foreach ($this->campaign->formFields() as $field) {
            if (! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true) && $field['type'] !== 'file') {
                $example[] = match ($field['type']) {
                    'date' => '25/12/2000',
                    'select', 'radio' => (string) ($field['options'][0] ?? ''),
                    default => '',
                };
            }
        }

        return [$example];
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        $headings = ['Họ và tên', 'Số điện thoại', 'Email', 'Ghi chú'];
        foreach ($this->campaign->formFields() as $field) {
            if (! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true) && $field['type'] !== 'file') {
                $headings[] = $field['label'];
            }
        }

        return $headings;
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true], 'alignment' => ['horizontal' => 'center']],
        ];
    }
}

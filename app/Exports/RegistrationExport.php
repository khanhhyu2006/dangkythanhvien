<?php

namespace App\Exports;

use App\Models\Campaign;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Enumerable;

class RegistrationExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    public function __construct(private Campaign $campaign) {}

    public function collection(): Enumerable
    {
        return $this->campaign->registrations()->where('status', 'approved')->get()->values()->map(function ($item, $index) {
            return [
                $index + 1,
                $item->reg_code,
                $item->full_name,
                $item->phone,
                $item->email,
                $item->note,
            ];
        });
    }
    public function headings(): array
    {
        return ['STT', 'Mã đăng ký', 'Họ và tên', 'Số điện thoại', 'Email', 'Ghi chú'];
    }
    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true], 'alignment' => ['horizontal' => 'center']],
        ];
    }
}

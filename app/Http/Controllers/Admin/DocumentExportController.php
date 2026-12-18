<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\RegistrationExport;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\ExportLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;

class DocumentExportController extends Controller
{
    public function logs(Request $request)
    {
        $logs = ExportLog::with(['campaign', 'template', 'user'])->latest('exported_at')->paginate(30);
        return view('admin.export-logs', compact('logs'));
    }
    public function preview(Campaign $campaign, DocTemplate $template)
    {
        $registrations = $campaign->registrations()->where('status', 'approved')->get();
        $html = $this->compileTemplate($campaign, $template, $registrations);
        $this->logExport($campaign, $template, 'print', $registrations->count());
        return view('admin.preview', compact('campaign', 'template', 'html'));
    }
    public function pdf(Request $request, Campaign $campaign)
    {
        $template = $request->filled('template_id')
            ? DocTemplate::findOrFail($request->integer('template_id'))
            : ($campaign->templates()->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->first());
        abort_if(!$template, 404, 'Chưa có mẫu tài liệu để xuất.');
        $registrations = $campaign->registrations()->where('status', 'approved')->get();
        $html = $this->compileTemplate($campaign, $template, $registrations);
        $this->logExport($campaign, $template, 'pdf', $registrations->count());
        $pdf = Pdf::loadHTML($this->wrapHtml($html))
            ->setPaper(strtolower($template->page_size), $template->orientation);
        return $pdf->download("danh-sach-{$campaign->slug}.pdf");
    }
    public function docx(Request $request, Campaign $campaign)
    {
        $template = $request->filled('template_id')
            ? DocTemplate::findOrFail($request->integer('template_id'))
            : ($campaign->templates()->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->first());
        abort_if(!$template, 404, 'Chưa có mẫu tài liệu để xuất.');
        $registrations = $campaign->registrations()->where('status', 'approved')->get();
        $html = $this->compileTemplate($campaign, $template, $registrations);
        $phpWord = new PhpWord();
        $section = $phpWord->addSection([
            'orientation' => $template->orientation === 'landscape' ? 'landscape' : 'portrait',
        ]);
        Html::addHtml($section, $html, false, false);
        $this->logExport($campaign, $template, 'docx', $registrations->count());
        $path = storage_path('app/danh-sach-' . $campaign->slug . '.docx');
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        return response()->download($path)->deleteFileAfterSend(true);
    }
    public function xlsx(Campaign $campaign)
    {
        $registrations = $campaign->registrations()->where('status', 'approved')->get();
        $this->logExport($campaign, null, 'xlsx', $registrations->count());
        return Excel::download(new RegistrationExport($campaign), "danh-sach-{$campaign->slug}.xlsx");
    }
    private function compileTemplate(Campaign $campaign, DocTemplate $template, $registrations): string
    {
        $rows = '';
        foreach ($registrations as $index => $item) {
            $rows .= '<tr>'
                . '<td style="border:1px solid #333;padding:6px;text-align:center">' . ($index + 1) . '</td>'
                . '<td style="border:1px solid #333;padding:6px">' . e($item->reg_code) . '</td>'
                . '<td style="border:1px solid #333;padding:6px">' . e($item->full_name) . '</td>'
                . '<td style="border:1px solid #333;padding:6px">' . e($item->phone) . '</td>'
                . '<td style="border:1px solid #333;padding:6px">' . e($item->email) . '</td>'
                . '<td style="border:1px solid #333;padding:6px">' . e($item->note) . '</td>'
                . '</tr>';
        }
        $table = '<table style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr>'
            . '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">STT</th>'
            . '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">Mã ĐK</th>'
            . '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">Họ và tên</th>'
            . '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">Số điện thoại</th>'
            . '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">Email</th>'
            . '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">Ghi chú</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>';
        $replacements = [
            '{{ten_dot_dang_ky}}' => e($campaign->title),
            '{{ngay_xuat}}' => now()->format('d/m/Y H:i'),
            '{{tong_so_luong}}' => (string) $registrations->count(),
            '{{bang_danh_sach}}' => $table,
        ];
        return strtr(($template->header_html ? $template->header_html : '') . $template->content_html . ($template->footer_html ? $template->footer_html : ''), $replacements);
    }
    private function wrapHtml(string $html): string
    {
        return "<html><head><meta charset=\"utf-8\"><style>body{font-family:DejaVu Sans,sans-serif;font-size:13px}</style></head><body>{$html}</body></html>";
    }
    private function logExport(Campaign $campaign, ?DocTemplate $template, string $format, int $total): void
    {
        ExportLog::create([
            'user_id' => auth()->id(),
            'campaign_id' => $campaign->id,
            'template_id' => $template?->id,
            'format' => $format,
            'total_records' => $total,
            'exported_at' => now(),
        ]);
    }
}

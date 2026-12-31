<?php

namespace App\Http\Controllers\Admin;

use App\Exports\RegistrationExport;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\ExportLog;
use App\Support\HtmlSanitizer;
use App\Support\VietnameseDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DocumentExportController extends Controller
{
    public function logs(Request $request)
    {
        $campaignId = $request->integer('campaign_id') ?: null;
        $format = $request->string('format')->toString();

        $logs = ExportLog::with(['campaign', 'template', 'user'])
            ->when($campaignId, fn ($q) => $q->where('campaign_id', $campaignId))
            ->when(in_array($format, ['pdf', 'docx', 'xlsx', 'print'], true), fn ($q) => $q->where('format', $format))
            ->latest('exported_at')
            ->paginate(30)
            ->withQueryString();

        $campaigns = Campaign::orderBy('title')->get(['id', 'title']);

        return view('admin.export-logs', compact('logs', 'campaigns', 'campaignId', 'format'));
    }

    public function preview(Request $request, Campaign $campaign, DocTemplate $template)
    {
        abort_unless($template->campaign_id === null || $template->campaign_id === $campaign->id, 404);
        $registrations = $this->registrationsForTemplate($request, $campaign, $template);
        $html = HtmlSanitizer::clean($this->compileTemplate($campaign, $template, $registrations));
        $this->logExport($campaign, $template, 'print', $registrations->count());

        return view('admin.preview', compact('campaign', 'template', 'html'));
    }

    public function pdf(Request $request, Campaign $campaign)
    {
        $template = $this->resolveDefaultTemplate($request, $campaign);
        $registrations = $this->registrationsForTemplate($request, $campaign, $template);
        $html = HtmlSanitizer::clean($this->compileTemplate($campaign, $template, $registrations));
        $this->logExport($campaign, $template, 'pdf', $registrations->count());
        $pdf = Pdf::loadHTML($this->wrapHtml($html))
            ->setPaper(strtolower($template->page_size), $template->orientation);

        return $pdf->download("danh-sach-{$campaign->slug}.pdf");
    }

    public function docx(Request $request, Campaign $campaign)
    {
        $template = $this->resolveDefaultTemplate($request, $campaign);
        $registrations = $this->registrationsForTemplate($request, $campaign, $template);
        $html = HtmlSanitizer::clean($this->compileTemplate($campaign, $template, $registrations, false));
        $phpWord = new PhpWord;
        $section = $phpWord->addSection([
            'orientation' => $template->orientation === 'landscape' ? 'landscape' : 'portrait',
        ]);
        Html::addHtml($section, $this->normalizeHtmlForPhpWord($html), false, false);
        $this->logExport($campaign, $template, 'docx', $registrations->count());
        $path = storage_path('app/temp-export-'.Str::uuid().'.docx');
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, "danh-sach-{$campaign->slug}.docx")->deleteFileAfterSend(true);
    }

    public function xlsx(Request $request, Campaign $campaign)
    {
        $status = $request->string('status')->toString();
        $search = $request->string('q')->toString();
        $checkin = $request->string('checkin')->toString();
        $totalRecords = $campaign->registrations()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($checkin === 'checked_in', fn ($q) => $q->whereNotNull('checked_in_at'))
            ->when($checkin === 'not_checked_in', fn ($q) => $q->whereNull('checked_in_at'))
            ->when($search, fn ($q) => $q->where(fn ($s) => $s
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('reg_code', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('extra_data', 'like', "%{$search}%")))
            ->count();
        $this->logExport($campaign, null, 'xlsx', $totalRecords);

        return Excel::download(new RegistrationExport($campaign, $status, $search, $checkin), "danh-sach-{$campaign->slug}.xlsx");
    }

    private function resolveDefaultTemplate(Request $request, Campaign $campaign): DocTemplate
    {
        $template = $request->filled('template_id')
            ? DocTemplate::findOrFail($request->integer('template_id'))
            : ($campaign->templates()->where('type', 'list')->where('is_default', true)->first()
                ?? $campaign->templates()->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->where('type', 'list')->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->where('type', 'list')->latest()->first()
                ?? DocTemplate::whereNull('campaign_id')->first());

        abort_if(! $template, 404, 'Chưa có mẫu tài liệu để xuất.');
        abort_unless($template->campaign_id === null || $template->campaign_id === $campaign->id, 404);

        return $template;
    }

    private function compileTemplate(Campaign $campaign, DocTemplate $template, $registrations, bool $includeQrImages = true): string
    {
        if ($template->type === 'individual') {
            $pages = '';
            foreach ($registrations as $index => $item) {
                $page = strtr(
                    ($template->header_html ? $template->header_html : '').$template->content_html.($template->footer_html ? $template->footer_html : ''),
                    $this->individualReplacements($campaign, $item, $includeQrImages)
                );
                $pages .= '<section'.($index > 0 ? ' style="page-break-before:always"' : '').'>'.$page.'</section>';
            }

            return $pages;
        }

        $table = $this->buildListTable($campaign, $template, $registrations);
        $approvedCount = $campaign->registrations()->where('status', 'approved')->count();
        $pendingCount = $campaign->registrations()->where('status', 'pending')->count();
        $rejectedCount = $campaign->registrations()->where('status', 'rejected')->count();
        $replacements = [
            '{{ten_dot_dang_ky}}' => e($campaign->title),
            '{{ngay_xuat}}' => now()->format('d/m/Y H:i'),
            '{{tong_so_luong}}' => (string) $registrations->count(),
            '{{tong_da_xac_nhan}}' => (string) $approvedCount,
            '{{tong_cho_duyet}}' => (string) $pendingCount,
            '{{tong_tu_choi}}' => (string) $rejectedCount,
            '{{bang_danh_sach}}' => $table,
        ];

        return strtr(($template->header_html ? $template->header_html : '').$template->content_html.($template->footer_html ? $template->footer_html : ''), $replacements);
    }

    private function individualReplacements(Campaign $campaign, $registration, bool $includeQrImages = true): array
    {
        $memberLines = $registration->formatHouseholdMembers($campaign);
        $qrMarkup = e($registration->reg_code);
        if ($includeQrImages) {
            $qrSvg = QrCode::format('svg')->size(140)->generate(url('/tra-cuu?ma='.$registration->reg_code));
            $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);
            $qrMarkup = '<img src="'.$qrDataUri.'" width="130" height="130" alt="QR" />';
        }

        $replacements = [
            '{{ten_dot_dang_ky}}' => e($campaign->title),
            '{{ngay_xuat}}' => now()->format('d/m/Y H:i'),
            '{{ma_dang_ky}}' => e($registration->reg_code),
            '{{ho_va_ten}}' => e($registration->full_name),
            '{{so_dien_thoai}}' => e($registration->phone),
            '{{email}}' => e((string) $registration->email),
            '{{ghi_chu}}' => e((string) $registration->note),
            '{{trang_thai}}' => e($registration->statusLabel()),
            '{{ma_qr}}' => $qrMarkup,
            '{{ten_ho}}' => e((string) ($registration->extra_data['household_name'] ?? $registration->extra_data['team_name'] ?? '')),
            '{{danh_sach_thanh_vien}}' => implode('<br />', array_map('e', $memberLines)),
        ];
        foreach ($campaign->formFields() as $field) {
            $key = $field['key'];
            if (in_array($key, ['full_name', 'phone', 'email', 'note'], true)) {
                continue;
            }
            $value = $registration->extra_data[$key] ?? '';
            $replacements['{{'.$key.'}}'] = e($registration->formatFieldValue($field, $value));
        }

        return $replacements;
    }

    private function registrationsForTemplate(Request $request, Campaign $campaign, DocTemplate $template)
    {
        $status = $request->string('status')->toString();
        $search = $request->string('q')->toString();
        $checkin = $request->string('checkin')->toString();

        $query = $campaign->registrations();

        if ($status !== '') {
            $query->where('status', $status);
        } elseif (! $template->include_all_statuses) {
            $query->where('status', 'approved');
        }

        return $query
            ->when($checkin === 'checked_in', fn ($q) => $q->whereNotNull('checked_in_at'))
            ->when($checkin === 'not_checked_in', fn ($q) => $q->whereNull('checked_in_at'))
            ->when($search, fn ($q) => $q->where(fn ($s) => $s
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('reg_code', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('extra_data', 'like', "%{$search}%")))
            ->latest()
            ->get();
    }

    private function buildListTable(Campaign $campaign, DocTemplate $template, $registrations): string
    {
        $columnLabels = [
            'stt' => 'STT',
            'reg_code' => 'Mã ĐK',
            'full_name' => 'Họ và tên',
            'household_name' => $campaign->isHouseholdMode() ? 'Tên hộ / nhóm' : 'Tên đội / nhóm',
            'household_members' => 'Danh sách thành viên',
            'ngay_sinh' => 'Ngày sinh',
            'birth_date' => 'Ngày sinh',
            'gender' => 'Giới tính',
            'phone' => 'Số điện thoại',
            'email' => 'Email',
            'address' => 'Địa chỉ',
            'organization' => 'Đơn vị / Công ty',
            'department' => 'Ban / Bộ phận',
            'skills' => 'Kỹ năng',
            'session' => 'Khung giờ / Ca',
            'meal' => 'Ăn uống',
            'transport' => 'Phương tiện',
            'household_size' => 'Số nhân khẩu',
            'residence_status' => 'Tình trạng cư trú',
            'respondent' => 'Người trả lời',
            'age_group' => 'Nhóm tuổi',
            'satisfaction' => 'Mức hài lòng',
            'criteria' => 'Đánh giá tiêu chí',
            'liked' => 'Điểm thích / Cải thiện',
            'feedback' => 'Ý kiến góp ý',
            'registration_type' => 'Hình thức ĐK',
            'team_name' => 'Tên đội / Nhóm',
            'category' => 'Hạng mục',
            'uniform_size' => 'Size áo',
            'status' => 'Trạng thái',
            'checked_in_at' => 'Check-in',
            'note' => 'Ghi chú',
        ];
        $fieldMap = [];
        foreach ($campaign->formFields() as $field) {
            $columnLabels[$field['key']] = $field['label'];
            $fieldMap[$field['key']] = $field;
        }

        $columns = $template->table_columns ?: [
            'stt', 'reg_code', 'full_name', 'ngay_sinh', 'phone', 'status', 'note',
        ];
        if ($campaign->isHouseholdMode()) {
            array_unshift($columns, 'household_name');
            $columns = array_values(array_unique(array_merge($columns, ['household_members'])));
        } elseif ($campaign->isTeamCompetition()) {
            $columns = array_values(array_unique(array_merge($columns, ['household_members'])));
        }
        $headings = '';
        foreach ($columns as $column) {
            $label = $columnLabels[$column] ?? $column;
            $headings .= '<th style="border:1px solid #333;padding:6px;background:#f0f0f0">'.e($label).'</th>';
        }

        $rows = '';
        foreach ($registrations as $index => $item) {
            $cells = '';
            foreach ($columns as $column) {
                if ($column === 'household_members') {
                    $displayValue = implode('<br />', array_map('e', $item->formatHouseholdMembers($campaign)));
                    $cells .= '<td style="border:1px solid #333;padding:6px;">'.$displayValue.'</td>';

                    continue;
                }

                $value = match ($column) {
                    'stt' => (string) ($index + 1),
                    'reg_code' => $item->reg_code,
                    'full_name' => $item->full_name,
                    'household_name' => $item->extra_data['household_name'] ?? $item->extra_data['team_name'] ?? '',
                    'phone' => $item->phone,
                    'email' => (string) $item->email,
                    'status' => $item->statusLabel(),
                    'checked_in_at' => $item->checked_in_at?->format('d/m/Y H:i') ?? 'Chưa check-in',
                    'note' => (string) $item->note,
                    default => isset($fieldMap[$column])
                        ? ($fieldMap[$column]['type'] === 'file' && ! empty($item->extra_data[$column])
                            ? basename((string) $item->extra_data[$column])
                            : $item->formatFieldValue($fieldMap[$column], $item->extra_data[$column] ?? null))
                        : ($item->extra_data[$column] ?? ''),
                };
                if (is_array($value)) {
                    $value = implode(', ', array_map('strval', $value));
                }
                if (! isset($fieldMap[$column]) && in_array($column, ['ngay_sinh', 'birth_date', 'dob'], true) && $value) {
                    $value = VietnameseDate::toDisplay((string) $value);
                }
                $align = $column === 'stt' ? 'text-align:center;' : '';
                $cells .= '<td style="border:1px solid #333;padding:6px;'.$align.'">'.e((string) $value).'</td>';
            }
            $rows .= '<tr>'.$cells.'</tr>';
        }

        return '<table style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr>'
            .$headings.'</tr></thead><tbody>'.$rows.'</tbody></table>';
    }

    private function normalizeHtmlForPhpWord(string $html): string
    {
        $html = preg_replace('/<br\b[^>]*>/i', '<br/>', $html) ?? $html;
        $html = preg_replace('/<hr\b[^>]*>/i', '<hr/>', $html) ?? $html;
        $html = preg_replace('/<img\b([^>]*)>/i', '<img$1/>', $html) ?? $html;

        if (class_exists(\DOMDocument::class)) {
            $document = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><body>'.$html.'</body>',
                LIBXML_HTML_NOIMPLIED | LIBXML_NOERROR | LIBXML_NOWARNING
            );
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            if ($loaded) {
                $body = $document->getElementsByTagName('body')->item(0);
                if ($body) {
                    $normalized = '';
                    foreach ($body->childNodes as $child) {
                        $normalized .= $document->saveXML($child);
                    }
                    $html = $normalized;
                }
            }
        }

        return $html;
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

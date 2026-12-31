<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationSubmittedMail;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Services\MailSettingsService;
use App\Support\HtmlSanitizer;
use App\Support\VietnameseDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PublicRegistrationController extends Controller
{
    public function campaigns()
    {
        $campaigns = Campaign::where('status', 'open')
            ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()))
            ->withCount(['registrations as active_registrations_count' => fn ($q) => $q->where('status', '!=', 'rejected')])
            ->latest()->get();

        return view('public.campaigns', compact('campaigns'));
    }

    public function show(Campaign $campaign)
    {
        abort_unless($campaign->status === 'open' && $this->isWithinWindow($campaign), 404);
        if ($campaign->max_slots !== null && $campaign->activeRegistrationsCount() >= $campaign->max_slots) {
            return view('public.full', compact('campaign'));
        }

        return view('public.register', compact('campaign'));
    }

    public function store(Request $request, Campaign $campaign)
    {
        abort_unless($campaign->status === 'open' && $this->isWithinWindow($campaign), 404);
        if ($request->filled('website_url')) {
            return back()->withErrors(['form' => 'Yêu cầu không hợp lệ.']);
        }
        if ($campaign->max_slots !== null && $campaign->activeRegistrationsCount() >= $campaign->max_slots) {
            return back()->withErrors(['form' => 'Đợt đăng ký đã đủ số lượng.']);
        }
        $rules = [];
        $attributes = [];
        $fields = $campaign->formFields();
        $coreKeys = ['full_name', 'phone', 'email', 'note'];
        foreach ($fields as $field) {
            $attributes[$field['key']] = $field['label'];
            foreach ($this->buildFieldRules($field, $campaign) as $ruleKey => $fieldRuleSet) {
                $rules[$ruleKey] = $fieldRuleSet;
            }
        }
        $requiresMembers = $campaign->isHouseholdMode()
            || ($campaign->isTeamCompetition() && $request->input('registration_type') === 'Đồng đội');
        if ($campaign->isHouseholdMode()) {
            $rules['household_name'] = ['required', 'string', 'max:150'];
        } elseif ($requiresMembers) {
            $rules['team_name'] = ['required', 'string', 'max:150'];
        }
        if ($requiresMembers) {
            $rules['members'] = ['required', 'array', 'min:1'];
            foreach ($campaign->memberFields() as $memberField) {
                $memberRules = $memberField['required'] ? ['required'] : ['nullable'];
                if ($memberField['type'] === 'date') {
                    $memberRules[] = VietnameseDate::validationRule();
                } elseif ($memberField['type'] === 'number') {
                    $memberRules[] = 'numeric';
                } elseif ($memberField['type'] === 'email') {
                    $memberRules[] = 'email';
                } else {
                    $memberRules[] = 'string';
                }
                if (in_array($memberField['type'], ['select', 'radio'], true) && $memberField['options']) {
                    $memberRules[] = Rule::in($memberField['options']);
                }
                $rules['members.*.'.$memberField['key']] = $memberRules;
                $attributes['members.*.'.$memberField['key']] = $memberField['label'];
            }
        }
        $data = $request->validate($rules, [], $attributes);
        $extraData = [];
        foreach ($fields as $field) {
            $key = $field['key'];
            if (! in_array($key, $coreKeys, true) && ($request->exists($key) || $request->hasFile($key))) {
                if ($field['type'] === 'file' && $request->hasFile($key)) {
                    $extraData[$key] = $request->file($key)->store('registration-files', 'public');
                } elseif ($field['type'] === 'date') {
                    $extraData[$key] = VietnameseDate::toStorage(isset($data[$key]) ? (string) $data[$key] : null);
                } else {
                    $extraData[$key] = $data[$key] ?? null;
                }
            }
        }
        $normalizedMembers = [];
        if ($requiresMembers) {
            $memberFields = $campaign->memberFields();
            foreach (array_values($data['members']) as $member) {
                if (! is_array($member)) {
                    continue;
                }
                foreach ($memberFields as $memberField) {
                    $memberKey = $memberField['key'];
                    if ($memberField['type'] === 'date' && array_key_exists($memberKey, $member)) {
                        $member[$memberKey] = VietnameseDate::toStorage($member[$memberKey] !== null ? (string) $member[$memberKey] : null);
                    }
                }
                $normalizedMembers[] = $member;
            }
        }
        if ($campaign->isHouseholdMode()) {
            $extraData['household_name'] = $data['household_name'];
            $extraData['household_members'] = $normalizedMembers;
        } elseif ($requiresMembers) {
            $extraData['team_name'] = $data['team_name'];
            $extraData['household_members'] = $normalizedMembers;
        }

        $registration = DB::transaction(function () use ($campaign, $data, $extraData) {
            $lockedCampaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if ($lockedCampaign->max_slots !== null && $lockedCampaign->activeRegistrationsCount() >= $lockedCampaign->max_slots) {
                throw ValidationException::withMessages(['form' => 'Đợt đăng ký đã đủ số lượng.']);
            }

            $fullName = trim((string) ($data['full_name'] ?? $data['respondent'] ?? ''));
            $phone = trim((string) ($data['phone'] ?? ''));

            return $lockedCampaign->registrations()->create([
                'full_name' => $fullName !== '' ? $fullName : 'Không cung cấp',
                'phone' => $phone !== '' ? $phone : 'Không cung cấp',
                'email' => $data['email'] ?? null,
                'note' => $data['note'] ?? null,
                'extra_data' => $extraData ?: null,
                'reg_code' => $this->generateCode($lockedCampaign),
                'status' => 'pending',
            ]);
        });

        $mailSettings = MailSettingsService::all();
        if (
            (bool) $mailSettings['mail_submitted_enabled']
            && is_string($registration->email)
            && filter_var($registration->email, FILTER_VALIDATE_EMAIL)
        ) {
            $mailable = new RegistrationSubmittedMail($registration);
            if ($mailSettings['mail_send_mode'] === 'sync') {
                try {
                    Mail::to($registration->email)->send($mailable);
                } catch (\Throwable $exception) {
                    report($exception);
                }
            } else {
                Mail::to($registration->email)->queue($mailable);
            }
        }

        return redirect()->route('public.confirmation', $registration->reg_code);
    }

    public function confirmation(string $regCode)
    {
        $registration = Registration::where('reg_code', $regCode)->firstOrFail();
        $campaign = $registration->campaign;
        abort_if(! $campaign, 404);
        $qr = QrCode::format('svg')->size(180)->generate(url('/tra-cuu?ma='.$regCode));

        return view('public.confirmation', ['registration' => $registration, 'campaign' => $campaign, 'qr' => $qr]);
    }

    public function lookup(Request $request)
    {
        $query = trim((string) $request->input('ma'));
        $registrations = $query !== ''
            ? Registration::with('campaign')
                ->whereHas('campaign')
                ->where(fn ($q) => $q->where('reg_code', $query)->orWhere('phone', $query))
                ->latest()
                ->get()
            : collect();
        $registration = $registrations->first();

        return view('public.lookup', compact('registrations', 'registration', 'query'));
    }

    public function qr(string $regCode)
    {
        $svg = QrCode::format('svg')->size(240)->generate(url('/tra-cuu?ma='.$regCode));

        return response($svg)->header('Content-Type', 'image/svg+xml');
    }

    public function individualPdf(Request $request, string $regCode)
    {
        $registration = Registration::where('reg_code', $regCode)->firstOrFail();
        $campaign = $registration->campaign;
        abort_if(! $campaign, 404);
        $template = $request->filled('template_id')
            ? DocTemplate::findOrFail($request->integer('template_id'))
            : ($campaign->templates()->where('type', 'individual')->where('is_default', true)->first()
                ?? $campaign->templates()->where('type', 'individual')->latest()->first()
                ?? DocTemplate::whereNull('campaign_id')->where('type', 'individual')->where('is_default', true)->first()
                ?? DocTemplate::whereNull('campaign_id')->where('type', 'individual')->latest()->first());
        if ($template) {
            abort_unless($template->campaign_id === null || $template->campaign_id === $campaign->id, 404);
        }
        $qrSvg = QrCode::format('svg')->size(140)->generate(url('/tra-cuu?ma='.$registration->reg_code));
        $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        if ($template) {
            $rawHtml = strtr(
                ($template->header_html ? $template->header_html : '').$template->content_html.($template->footer_html ? $template->footer_html : ''),
                $this->individualTemplateReplacements($campaign, $registration, $qrDataUri)
            );
            $html = $this->wrapPdfHtml(HtmlSanitizer::clean($rawHtml));

            return Pdf::loadHTML($html)
                ->setPaper(strtolower($template->page_size), $template->orientation)
                ->download('phieu-'.$regCode.'.pdf');
        }

        $html = view('public.individual-pdf', compact('registration', 'campaign', 'qrDataUri'))->render();

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->download('phieu-'.$regCode.'.pdf');
    }

    /**
     * Build Laravel validation rules for a single dynamic form field.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, list<mixed>>
     */
    private function buildFieldRules(array $field, Campaign $campaign): array
    {
        $key = (string) $field['key'];
        $required = (bool) ($field['required'] ?? false);

        if ($field['type'] === 'checkbox') {
            if (! empty($field['options'])) {
                return [
                    $key => [$required ? 'required' : 'nullable', 'array'],
                    $key.'.*' => [Rule::in($field['options'])],
                ];
            }

            return [
                $key => $required ? ['accepted'] : ['nullable', 'boolean'],
            ];
        }

        if ($field['type'] === 'likert') {
            $optionCount = count((array) ($field['options'] ?? []));
            $parentRules = [$required ? 'required' : 'nullable', 'array'];
            if ($required && $optionCount > 0) {
                $parentRules[] = 'size:'.$optionCount;
            }

            return [
                $key => $parentRules,
                $key.'.*' => ['integer', 'between:1,5'],
            ];
        }

        $rules = [$required ? 'required' : 'nullable'];

        if ($field['type'] === 'email') {
            $rules[] = 'email';
            $rules[] = 'max:150';
        } elseif ($field['type'] === 'number') {
            $rules[] = 'numeric';
        } elseif ($field['type'] === 'date') {
            $rules[] = VietnameseDate::validationRule();
        } elseif ($field['type'] === 'time') {
            $rules[] = 'date_format:H:i';
        } elseif ($field['type'] === 'file') {
            $rules[] = 'file';
            $rules[] = 'mimes:jpg,jpeg,png,pdf,doc,docx';
            $rules[] = 'max:5120';
        } elseif ($field['type'] === 'rating') {
            $rules[] = 'integer';
            $rules[] = 'between:1,5';
        } elseif (in_array($field['type'], ['select', 'radio'], true) && $field['options']) {
            $rules[] = Rule::in($field['options']);
        } elseif ($field['type'] === 'textarea') {
            $rules[] = 'string';
            $rules[] = 'max:2000';
        } else {
            $rules[] = 'string';
            $rules[] = 'max:'.($key === 'phone' ? 20 : 150);
        }

        if ($key === 'phone') {
            $rules[] = Rule::unique('registrations', 'phone')->where(fn ($q) => $q
                ->where('campaign_id', $campaign->id)
                ->where('status', '!=', 'rejected')
                ->whereNull('deleted_at'));
        }

        return [$key => $rules];
    }

    /**
     * @return array<string, string>
     */
    private function individualTemplateReplacements(Campaign $campaign, Registration $registration, string $qrDataUri): array
    {
        $memberLines = $registration->formatHouseholdMembers($campaign);
        $replacements = [
            '{{ten_dot_dang_ky}}' => e($campaign->title),
            '{{ngay_xuat}}' => now()->format('d/m/Y H:i'),
            '{{ma_dang_ky}}' => e($registration->reg_code),
            '{{ho_va_ten}}' => e($registration->full_name),
            '{{so_dien_thoai}}' => e($registration->phone),
            '{{email}}' => e((string) $registration->email),
            '{{ghi_chu}}' => e((string) $registration->note),
            '{{trang_thai}}' => e($registration->statusLabel()),
            '{{ma_qr}}' => '<img src="'.$qrDataUri.'" width="130" height="130" alt="QR" />',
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

    private function wrapPdfHtml(string $html): string
    {
        return '<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:13px}</style></head><body>'.$html.'</body></html>';
    }

    private function isWithinWindow(Campaign $campaign): bool
    {
        if ($campaign->start_at && now()->lt($campaign->start_at)) {
            return false;
        }
        if ($campaign->end_at && now()->gt($campaign->end_at)) {
            return false;
        }

        return true;
    }

    private function generateCode(Campaign $campaign): string
    {
        $year = now()->year;
        $last = Registration::withTrashed()->where('campaign_id', $campaign->id)->count();
        do {
            $code = 'REG-'.$year.'-'.str_pad((string) (++$last), 4, '0', STR_PAD_LEFT);
        } while (Registration::withTrashed()->where('reg_code', $code)->exists());

        return $code;
    }
}

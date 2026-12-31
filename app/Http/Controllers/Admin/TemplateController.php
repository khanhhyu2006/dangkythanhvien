<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Support\DocTemplatePresets;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index()
    {
        $templates = DocTemplate::latest()->paginate(20);
        $campaigns = Campaign::latest()->get();
        $templatePresets = DocTemplatePresets::all();

        return view('admin.templates.index', compact('templates', 'campaigns', 'templatePresets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'template_purpose' => ['nullable', 'in:custom,event,member,household,survey,competition,other'],
            'name' => ['required', 'max:180'],
            'type' => ['required', 'in:list,individual'],
            'page_size' => ['required', 'in:A4,A5'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'content_html' => ['required'],
            'header_html' => ['nullable'],
            'footer_html' => ['nullable'],
            'table_columns' => ['nullable', 'array'],
            'include_all_statuses' => ['nullable'],
        ]);
        $data['is_default'] = $request->boolean('is_default');
        $data['include_all_statuses'] = $request->boolean('include_all_statuses');
        $data['table_columns'] = array_values($request->input('table_columns', []));
        $campaign = isset($data['campaign_id']) ? Campaign::find($data['campaign_id']) : null;
        $data['template_purpose'] = $data['template_purpose'] ?? $campaign?->form_purpose ?? 'event';
        if ($data['type'] === 'list' && $data['table_columns'] === []) {
            $data['table_columns'] = $this->presetColumns($data['template_purpose']);
        }
        if ($data['is_default']) {
            DocTemplate::where('campaign_id', $data['campaign_id'] ?? null)
                ->where('type', $data['type'])
                ->update(['is_default' => false]);
        }
        DocTemplate::create($data);

        return back()->with('success', 'Đã tạo mẫu tài liệu.');
    }

    public function update(Request $request, DocTemplate $template)
    {
        $data = $request->validate([
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'template_purpose' => ['nullable', 'in:custom,event,member,household,survey,competition,other'],
            'name' => ['required', 'max:180'],
            'type' => ['required', 'in:list,individual'],
            'page_size' => ['required', 'in:A4,A5'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'content_html' => ['required'],
            'header_html' => ['nullable'],
            'footer_html' => ['nullable'],
            'table_columns' => ['nullable', 'array'],
            'include_all_statuses' => ['nullable'],
        ]);
        $data['is_default'] = $request->boolean('is_default');
        $data['include_all_statuses'] = $request->boolean('include_all_statuses');
        $data['table_columns'] = array_values($request->input('table_columns', []));
        $campaign = isset($data['campaign_id']) ? Campaign::find($data['campaign_id']) : null;
        $data['template_purpose'] = $data['template_purpose'] ?? $campaign?->form_purpose ?? $template->template_purpose;
        if ($data['type'] === 'list' && $data['table_columns'] === []) {
            $data['table_columns'] = $this->presetColumns($data['template_purpose']);
        }
        if ($data['is_default']) {
            DocTemplate::where('id', '!=', $template->id)
                ->where('campaign_id', $data['campaign_id'] ?? null)
                ->where('type', $data['type'])
                ->update(['is_default' => false]);
        }
        $template->update($data);

        return back()->with('success', 'Đã lưu mẫu tài liệu.');
    }

    public function destroy(DocTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Đã xóa mẫu tài liệu.');
    }

    private function presetColumns(string $purpose): array
    {
        return match ($purpose) {
            'custom' => ['stt', 'reg_code', 'full_name', 'phone', 'status', 'note'],
            'household' => ['stt', 'household_name', 'household_members', 'phone', 'status', 'note'],
            'member' => ['stt', 'reg_code', 'full_name', 'phone', 'email', 'organization', 'role', 'status'],
            'survey' => ['stt', 'reg_code', 'full_name', 'phone', 'feedback', 'status'],
            'competition' => ['stt', 'reg_code', 'full_name', 'phone', 'team_name', 'category', 'status'],
            default => ['stt', 'reg_code', 'full_name', 'ngay_sinh', 'phone', 'status', 'note'],
        };
    }
}

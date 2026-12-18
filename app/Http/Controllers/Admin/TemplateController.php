<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocTemplate;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index()
    {
        $templates = DocTemplate::latest()->paginate(20);
        return view('admin.templates.index', compact('templates'));
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'name' => ['required', 'max:180'],
            'type' => ['required', 'in:list,individual'],
            'page_size' => ['required', 'in:A4,A5'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'content_html' => ['required'],
            'header_html' => ['nullable'],
            'footer_html' => ['nullable'],
        ]);
        $data['is_default'] = $request->boolean('is_default');
        if ($data['is_default']) DocTemplate::where('campaign_id', $data['campaign_id'] ?? null)->update(['is_default' => false]);
        DocTemplate::create($data);
        return back()->with('success', 'Đã tạo mẫu tài liệu.');
    }
    public function update(Request $request, DocTemplate $template)
    {
        $data = $request->validate([
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'name' => ['required', 'max:180'],
            'type' => ['required', 'in:list,individual'],
            'page_size' => ['required', 'in:A4,A5'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'content_html' => ['required'],
            'header_html' => ['nullable'],
            'footer_html' => ['nullable'],
        ]);
        $data['is_default'] = $request->boolean('is_default');
        $template->update($data);
        return back()->with('success', 'Đã lưu mẫu tài liệu.');
    }
    public function destroy(DocTemplate $template)
    {
        $template->delete();
        return back()->with('success', 'Đã xóa mẫu tài liệu.');
    }
}

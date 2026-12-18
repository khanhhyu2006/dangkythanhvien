<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CampaignController extends Controller
{
    public function index()
    {
        $campaigns = Campaign::withCount('registrations')->latest()->paginate(12);
        return view('admin.campaigns.index', compact('campaigns'));
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'max:200'],
            'slug' => ['nullable', 'max:220', 'unique:campaigns,slug'],
            'description' => ['nullable'],
            'max_slots' => ['nullable', 'integer', 'min:1'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'status' => ['required', 'in:draft,open,closed'],
        ]);
        $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        $data['created_by'] = auth()->id();
        $campaign = Campaign::create($data);
        return redirect()->route('admin.campaigns.registrations', $campaign)->with('success', 'Đã tạo đợt đăng ký.');
    }
    public function update(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'title' => ['required', 'max:200'],
            'slug' => ['required', 'max:220', 'unique:campaigns,slug,' . $campaign->id],
            'description' => ['nullable'],
            'max_slots' => ['nullable', 'integer', 'min:1'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'status' => ['required', 'in:draft,open,closed'],
        ]);
        $campaign->update($data);
        return back()->with('success', 'Đã cập nhật đợt đăng ký.');
    }
    public function destroy(Campaign $campaign)
    {
        $campaign->delete();
        return back()->with('success', 'Đã chuyển đợt đăng ký vào thùng rác.');
    }
    public function restore(int $id)
    {
        $campaign = Campaign::withTrashed()->findOrFail($id);
        $campaign->restore();
        return back()->with('success', 'Đã khôi phục chiến dịch.');
    }
    public function trash()
    {
        $campaigns = Campaign::onlyTrashed()->withCount('registrations')->latest()->paginate(12);
        return view('admin.campaigns.trash', compact('campaigns'));
    }
}

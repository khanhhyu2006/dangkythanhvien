<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Registration;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function index(Request $request, Campaign $campaign)
    {
        $status = $request->string('status')->toString();
        $search = $request->string('q')->toString();
        $registrations = $campaign->registrations()
            ->when($request->boolean('trash'), fn ($q) => $q->onlyTrashed())
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(fn ($s) => $s
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('reg_code', 'like', "%{$search}%")))
            ->latest()->paginate(20)->withQueryString();
        $templates = $campaign->templates()->latest()->get();
        return view('admin.registrations.index', compact('campaign', 'registrations', 'templates', 'status', 'search'));
    }
    public function status(Request $request, Registration $registration)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,approved,rejected']]);
        $registration->update($data);
        return back()->with('success', 'Đã cập nhật trạng thái.');
    }
    public function destroy(Registration $registration)
    {
        $registration->delete();
        return back()->with('success', 'Đã xóa và chuyển vào thùng rác.');
    }
    public function restore(int $id)
    {
        $registration = Registration::withTrashed()->findOrFail($id);
        $registration->restore();
        return back()->with('success', 'Đã khôi phục đăng ký.');
    }
}

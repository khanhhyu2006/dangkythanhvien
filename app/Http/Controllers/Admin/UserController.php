<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        $users = User::latest()->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', 'in:super_admin,editor'],
        ]);

        User::create($data);

        return back()->with('success', 'Đã tạo tài khoản quản trị.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:super_admin,editor'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if ($user->isSuperAdmin() && $data['role'] !== 'super_admin' && User::where('role', 'super_admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Không thể hạ quyền quản trị cao nhất cuối cùng.',
            ]);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
        ];
        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return back()->with('success', 'Đã cập nhật tài khoản.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Không thể tự xóa tài khoản đang đăng nhập.']);
        }

        if ($user->isSuperAdmin() && User::where('role', 'super_admin')->count() <= 1) {
            return back()->withErrors(['user' => 'Không thể xóa quản trị cao nhất cuối cùng.']);
        }

        $user->delete();

        return back()->with('success', 'Đã xóa tài khoản.');
    }
}

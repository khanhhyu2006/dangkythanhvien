<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Registration;
use Illuminate\Http\Request;

class CheckinController extends Controller
{
    public function index(Campaign $campaign)
    {
        $approvedCount = $campaign->registrations()->where('status', 'approved')->count();
        $checkedInCount = $campaign->registrations()->whereNotNull('checked_in_at')->count();
        $pendingCount = $campaign->registrations()->where('status', 'pending')->count();
        $notCheckedInCount = $campaign->registrations()
            ->where('status', 'approved')
            ->whereNull('checked_in_at')
            ->count();
        $recentCheckins = $campaign->registrations()
            ->whereNotNull('checked_in_at')
            ->with('checkedInBy')
            ->latest('checked_in_at')
            ->take(15)
            ->get();

        return view('admin.checkin.index', compact(
            'campaign',
            'approvedCount',
            'checkedInCount',
            'pendingCount',
            'notCheckedInCount',
            'recentCheckins'
        ));
    }

    public function store(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'allow_pending' => ['nullable', 'boolean'],
        ]);

        $lookupCode = $this->extractLookupCode($data['code']);
        $upperCode = strtoupper($lookupCode);

        $registration = $campaign->registrations()
            ->where(function ($query) use ($lookupCode, $upperCode): void {
                $query->where('reg_code', $lookupCode)
                    ->orWhereRaw('UPPER(reg_code) = ?', [$upperCode])
                    ->orWhere('phone', $lookupCode);
            })
            ->first();

        if (! $registration) {
            $message = 'Không tìm thấy hồ sơ trong chiến dịch này.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 404)
                : back()->with('error', $message);
        }

        if ($registration->status === 'rejected') {
            $message = 'Hồ sơ này đã bị từ chối, không thể check-in.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : back()->with('error', $message);
        }

        if ($registration->status === 'pending' && ! $request->boolean('allow_pending')) {
            $message = 'Hồ sơ đang chờ duyệt. Hãy duyệt trước hoặc bật tùy chọn cho phép check-in hồ sơ chờ duyệt.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : back()->with('error', $message);
        }

        if ($registration->isCheckedIn()) {
            $message = 'Hồ sơ đã check-in lúc '.$registration->checked_in_at->format('H:i d/m/Y').'.';

            return $request->expectsJson()
                ? response()->json([
                    'ok' => false,
                    'already_checked_in' => true,
                    'message' => $message,
                    'registration' => $this->payload($registration),
                ], 409)
                : back()->with('error', $message);
        }

        $registration->update([
            'checked_in_at' => now(),
            'checked_in_by' => auth()->id(),
        ]);

        $message = 'Check-in thành công: '.$registration->full_name.' ('.$registration->reg_code.')';

        return $request->expectsJson()
            ? response()->json([
                'ok' => true,
                'message' => $message,
                'registration' => $this->payload($registration->fresh()),
            ])
            : back()->with('success', $message);
    }

    public function destroy(Registration $registration)
    {
        $registration->update([
            'checked_in_at' => null,
            'checked_in_by' => null,
        ]);

        return back()->with('success', 'Đã hủy trạng thái check-in.');
    }

    private function extractLookupCode(string $raw): string
    {
        $trimmed = trim($raw);
        if (str_contains($trimmed, 'ma=')) {
            $query = parse_url($trimmed, PHP_URL_QUERY);
            if (is_string($query)) {
                parse_str($query, $params);
                if (! empty($params['ma']) && is_string($params['ma'])) {
                    return trim($params['ma']);
                }
            }
        }

        return $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Registration $registration): array
    {
        return [
            'id' => $registration->id,
            'reg_code' => $registration->reg_code,
            'full_name' => $registration->full_name,
            'phone' => $registration->phone,
            'status_label' => $registration->statusLabel(),
            'checked_in_at' => $registration->checked_in_at?->format('H:i d/m/Y'),
        ];
    }
}

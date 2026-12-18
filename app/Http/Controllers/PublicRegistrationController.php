<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PublicRegistrationController extends Controller
{
    public function campaigns()
    {
        $campaigns = Campaign::where('status', 'open')
            ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()))
            ->latest()->get();
        return view('public.campaigns', compact('campaigns'));
    }

    public function show(Campaign $campaign)
    {
        abort_unless($campaign->status === 'open' && $this->isWithinWindow($campaign), 404);
        if ($campaign->max_slots !== null && $campaign->registrations()->count() >= $campaign->max_slots) {
            return view('public.full', compact('campaign'));
        }
        return view('public.register', compact('campaign'));
    }

    public function store(Request $request, Campaign $campaign)
    {
        abort_unless($campaign->status === 'open' && $this->isWithinWindow($campaign), 404);
        if ($campaign->max_slots !== null && $campaign->registrations()->count() >= $campaign->max_slots) {
            return back()->withErrors(['form' => 'Đợt đăng ký đã đủ số lượng.']);
        }
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', Rule::unique('registrations', 'phone')->where(fn ($q) => $q->where('campaign_id', $campaign->id)->whereNull('deleted_at'))],
            'email' => ['nullable', 'email', 'max:150'],
            'note' => ['nullable', 'string'],
        ]);
        $extraData = $request->except(['_token', 'full_name', 'phone', 'email', 'note']);
        $registration = $campaign->registrations()->create([
            ...$data,
            'extra_data' => $extraData ?: null,
            'reg_code' => $this->generateCode($campaign),
            'status' => 'pending',
        ]);
        return redirect()->route('public.confirmation', $registration->reg_code);
    }

    public function confirmation(string $regCode)
    {
        $registration = Registration::where('reg_code', $regCode)->firstOrFail();
        $qr = QrCode::format('svg')->size(180)->generate(url('/tra-cuu?ma=' . $regCode));
        return view('public.confirmation', ['registration' => $registration, 'campaign' => $registration->campaign, 'qr' => $qr]);
    }

    public function lookup(Request $request)
    {
        $query = trim((string) $request->input('ma'));
        $registration = $query !== ''
            ? Registration::where('reg_code', $query)->orWhere('phone', $query)->first()
            : null;
        return view('public.lookup', compact('registration', 'query'));
    }

    public function qr(string $regCode)
    {
        $svg = QrCode::format('svg')->size(240)->generate(url('/tra-cuu?ma=' . $regCode));
        return response($svg)->header('Content-Type', 'image/svg+xml');
    }

    public function individualPdf(string $regCode)
    {
        $registration = Registration::where('reg_code', $regCode)->firstOrFail();
        $campaign = $registration->campaign;
        $html = view('public.individual-pdf', compact('registration', 'campaign'))->render();
        return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->download('phieu-' . $regCode . '.pdf');
    }

    private function isWithinWindow(Campaign $campaign): bool
    {
        if ($campaign->start_at && now()->lt($campaign->start_at)) return false;
        if ($campaign->end_at && now()->gt($campaign->end_at)) return false;
        return true;
    }

    private function generateCode(Campaign $campaign): string
    {
        $year = now()->year;
        $last = Registration::withTrashed()->where('campaign_id', $campaign->id)->count();
        do {
            $code = 'REG-' . $year . '-' . str_pad((string) (++$last), 4, '0', STR_PAD_LEFT);
        } while (Registration::withTrashed()->where('reg_code', $code)->exists());
        return $code;
    }
}

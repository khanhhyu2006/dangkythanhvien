<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Registration;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $totalCampaigns = Campaign::count();
        $openCampaigns = Campaign::where('status', 'open')->count();
        $draftCampaigns = Campaign::where('status', 'draft')->count();
        $closedCampaigns = Campaign::where('status', 'closed')->count();

        $totalRegistrations = Registration::count();
        $todayRegistrations = Registration::where('created_at', '>=', now()->startOfDay())->count();
        $last7DaysRegistrations = Registration::where('created_at', '>=', now()->subDays(6)->startOfDay())->count();
        $approvedRegistrations = Registration::where('status', 'approved')->count();
        $pendingRegistrations = Registration::where('status', 'pending')->count();
        $rejectedRegistrations = Registration::where('status', 'rejected')->count();
        $checkedInRegistrations = Registration::whereNotNull('checked_in_at')->count();

        $recentDates = Registration::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->get(['created_at']);
        $dailySeries = $this->buildDailySeries($recentDates);

        $campaigns = Campaign::withCount([
            'registrations',
            'registrations as approved_count' => fn ($q) => $q->where('status', 'approved'),
            'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            'registrations as active_count' => fn ($q) => $q->where('status', '!=', 'rejected'),
        ])
            ->latest()
            ->take(10)
            ->get();

        $recentRegistrations = Registration::with('campaign')
            ->latest()
            ->take(10)
            ->get();

        return view('admin.dashboard', compact(
            'totalCampaigns',
            'openCampaigns',
            'draftCampaigns',
            'closedCampaigns',
            'totalRegistrations',
            'todayRegistrations',
            'last7DaysRegistrations',
            'approvedRegistrations',
            'pendingRegistrations',
            'rejectedRegistrations',
            'checkedInRegistrations',
            'dailySeries',
            'campaigns',
            'recentRegistrations'
        ));
    }

    public function campaignReport(Campaign $campaign)
    {
        $registrations = $campaign->registrations()->get();
        $total = $registrations->count();
        $approved = $registrations->where('status', 'approved')->count();
        $pending = $registrations->where('status', 'pending')->count();
        $rejected = $registrations->where('status', 'rejected')->count();
        $active = $registrations->where('status', '!=', 'rejected')->count();
        $checkedIn = $registrations->whereNotNull('checked_in_at')->count();

        $slotUsagePercent = $campaign->max_slots
            ? min(100, (int) round(($active / $campaign->max_slots) * 100))
            : null;
        $checkinPercent = $approved > 0
            ? min(100, (int) round(($checkedIn / $approved) * 100))
            : 0;

        $recentDates = $registrations->filter(
            fn (Registration $item): bool => $item->created_at !== null && $item->created_at->gte(now()->subDays(13)->startOfDay())
        );
        $dailySeries = $this->buildDailySeries($recentDates);

        $fieldAnalytics = $this->buildFieldAnalytics($campaign, $registrations);

        return view('admin.campaigns.report', compact(
            'campaign',
            'total',
            'approved',
            'pending',
            'rejected',
            'active',
            'checkedIn',
            'slotUsagePercent',
            'checkinPercent',
            'dailySeries',
            'fieldAnalytics'
        ));
    }

    /**
     * @param  Collection<int, Registration>  $items
     * @return list<array{date: string, label: string, count: int}>
     */
    private function buildDailySeries(Collection $items): array
    {
        $grouped = [];
        foreach ($items as $item) {
            if (! $item->created_at) {
                continue;
            }
            $day = $item->created_at->format('Y-m-d');
            $grouped[$day] = ($grouped[$day] ?? 0) + 1;
        }

        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->format('Y-m-d');
            $series[] = [
                'date' => $key,
                'label' => $date->format('d/m'),
                'count' => $grouped[$key] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * @param  Collection<int, Registration>  $registrations
     * @return list<array<string, mixed>>
     */
    private function buildFieldAnalytics(Campaign $campaign, Collection $registrations): array
    {
        $analytics = [];

        foreach ($campaign->formFields() as $field) {
            $key = $field['key'];
            $type = $field['type'];

            if ($type === 'rating') {
                $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                $sum = 0;
                $responses = 0;

                foreach ($registrations as $item) {
                    $val = $item->extra_data[$key] ?? null;
                    if (is_numeric($val)) {
                        $score = (int) $val;
                        if ($score >= 1 && $score <= 5) {
                            $counts[$score]++;
                            $sum += $score;
                            $responses++;
                        }
                    }
                }

                $percents = [];
                foreach ($counts as $score => $cnt) {
                    $percents[$score] = $responses > 0 ? (int) round(($cnt / $responses) * 100) : 0;
                }

                $analytics[] = [
                    'type' => 'rating',
                    'label' => $field['label'],
                    'responses' => $responses,
                    'average' => $responses > 0 ? round($sum / $responses, 2) : 0,
                    'counts' => $counts,
                    'percents' => $percents,
                ];
            } elseif ($type === 'likert') {
                $criteria = [];
                foreach (array_values((array) ($field['options'] ?? [])) as $index => $optionLabel) {
                    $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                    $sum = 0;
                    $responses = 0;

                    foreach ($registrations as $item) {
                        $matrix = $item->extra_data[$key] ?? null;
                        if (is_array($matrix) && isset($matrix[$index]) && is_numeric($matrix[$index])) {
                            $score = (int) $matrix[$index];
                            if ($score >= 1 && $score <= 5) {
                                $counts[$score]++;
                                $sum += $score;
                                $responses++;
                            }
                        }
                    }

                    $criteria[] = [
                        'label' => (string) $optionLabel,
                        'responses' => $responses,
                        'average' => $responses > 0 ? round($sum / $responses, 2) : 0,
                        'counts' => $counts,
                    ];
                }

                $analytics[] = [
                    'type' => 'likert',
                    'label' => $field['label'],
                    'criteria' => $criteria,
                ];
            } elseif (in_array($type, ['select', 'radio'], true) || ($type === 'checkbox' && ! empty($field['options']))) {
                $counts = [];
                foreach ((array) ($field['options'] ?? []) as $optionLabel) {
                    $counts[(string) $optionLabel] = 0;
                }
                $responses = 0;

                foreach ($registrations as $item) {
                    $val = $item->extra_data[$key] ?? null;
                    if ($val === null || $val === '' || $val === []) {
                        continue;
                    }
                    $responses++;
                    $values = is_array($val) ? $val : [$val];
                    foreach ($values as $selected) {
                        $label = (string) $selected;
                        $counts[$label] = ($counts[$label] ?? 0) + 1;
                    }
                }

                $items = [];
                foreach ($counts as $optionLabel => $cnt) {
                    $items[] = [
                        'label' => $optionLabel,
                        'count' => $cnt,
                        'percent' => $responses > 0 ? (int) round(($cnt / $responses) * 100) : 0,
                    ];
                }

                $analytics[] = [
                    'type' => 'choice',
                    'label' => $field['label'],
                    'responses' => $responses,
                    'items' => $items,
                ];
            } elseif ($type === 'checkbox') {
                $yes = 0;
                $no = 0;
                foreach ($registrations as $item) {
                    $val = $item->extra_data[$key] ?? null;
                    if ($val === null || $val === '') {
                        continue;
                    }
                    if (filter_var($val, FILTER_VALIDATE_BOOLEAN)) {
                        $yes++;
                    } else {
                        $no++;
                    }
                }
                $responses = $yes + $no;

                $analytics[] = [
                    'type' => 'choice',
                    'label' => $field['label'],
                    'responses' => $responses,
                    'items' => [
                        [
                            'label' => 'Có',
                            'count' => $yes,
                            'percent' => $responses > 0 ? (int) round(($yes / $responses) * 100) : 0,
                        ],
                        [
                            'label' => 'Không',
                            'count' => $no,
                            'percent' => $responses > 0 ? (int) round(($no / $responses) * 100) : 0,
                        ],
                    ],
                ];
            }
        }

        return $analytics;
    }
}

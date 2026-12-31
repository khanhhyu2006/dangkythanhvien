<?php

namespace App\Models;

use App\Support\VietnameseDate;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'campaign_id', 'reg_code', 'full_name', 'phone', 'email',
        'extra_data', 'note', 'status', 'rejection_reason', 'checked_in_at', 'checked_in_by',
    ];

    protected function casts(): array
    {
        return [
            'extra_data' => 'array',
            'checked_in_at' => 'datetime',
        ];
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Đã xác nhận',
            'rejected' => 'Từ chối',
            default => 'Chờ duyệt',
        };
    }

    /**
     * Format a dynamic form field value for display or export.
     *
     * @param  array<string, mixed>  $field
     */
    public function formatFieldValue(array $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        $type = (string) ($field['type'] ?? 'text');

        if ($type === 'checkbox') {
            if (! empty($field['options']) && is_array($value)) {
                return implode(', ', array_map('strval', $value));
            }

            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Có' : 'Không';
        }

        if ($type === 'likert' && is_array($value)) {
            $options = array_values((array) ($field['options'] ?? []));
            $parts = [];
            foreach ($value as $index => $score) {
                $label = $options[$index] ?? ('Tiêu chí '.((int) $index + 1));
                $parts[] = $label.': '.$score.'/5';
            }

            return implode('; ', $parts);
        }

        if ($type === 'rating') {
            return $value.'/5';
        }

        if ($type === 'date') {
            return VietnameseDate::toDisplay((string) $value);
        }

        if (is_array($value)) {
            return implode(', ', array_map('strval', $value));
        }

        return (string) $value;
    }

    /**
     * Format household or team member entries using the campaign's configured member fields.
     *
     * @return list<string>
     */
    public function formatHouseholdMembers(Campaign $campaign): array
    {
        $members = $this->extra_data['household_members'] ?? [];
        if (! is_array($members)) {
            return [];
        }

        $memberFields = $campaign->memberFields();
        $lines = [];

        foreach (array_values($members) as $memberIndex => $member) {
            if (! is_array($member)) {
                continue;
            }

            $values = [];
            foreach ($memberFields as $memberField) {
                $key = $memberField['key'];
                if (! array_key_exists($key, $member)) {
                    continue;
                }
                $formatted = $this->formatFieldValue($memberField, $member[$key]);
                if ($formatted !== '') {
                    $values[] = $formatted;
                }
            }

            if ($values === []) {
                foreach ($member as $rawValue) {
                    if ($rawValue === null || $rawValue === '') {
                        continue;
                    }
                    $values[] = is_array($rawValue) ? implode(', ', array_map('strval', $rawValue)) : (string) $rawValue;
                }
            }

            if ($values !== []) {
                $lines[] = ($memberIndex + 1).'. '.implode(' - ', $values);
            }
        }

        return $lines;
    }
}

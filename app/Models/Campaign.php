<?php

namespace App\Models;

use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by', 'title', 'slug', 'description', 'max_slots',
        'start_at', 'end_at', 'status', 'form_purpose', 'registration_mode', 'member_fields', 'form_schema',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'form_schema' => 'array',
            'member_fields' => 'array',
        ];
    }

    public function isHouseholdMode(): bool
    {
        return $this->registration_mode === 'household';
    }

    public function isTeamCompetition(): bool
    {
        return $this->form_purpose === 'competition' && ! $this->isHouseholdMode();
    }

    public function hasMemberSection(): bool
    {
        return $this->isHouseholdMode() || $this->isTeamCompetition();
    }

    public function activeRegistrationsCount(): int
    {
        return $this->registrations()->where('status', '!=', 'rejected')->count();
    }

    public function memberFields(): array
    {
        $fields = $this->member_fields;
        if (! is_array($fields) || $fields === []) {
            return [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'relation', 'label' => 'Quan hệ với chủ hộ', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => false, 'options' => []],
            ];
        }

        $normalized = [];
        foreach ($fields as $field) {
            if (! is_array($field) || empty($field['key']) || empty($field['label'])) {
                continue;
            }
            $key = preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $field['key']);
            if (isset($normalized[$key])) {
                continue;
            }
            $normalized[$key] = [
                'key' => $key,
                'label' => (string) $field['label'],
                'type' => in_array($field['type'] ?? 'text', ['text', 'textarea', 'email', 'tel', 'number', 'date', 'time', 'select', 'radio', 'checkbox', 'file', 'rating', 'likert'], true)
                    ? $field['type'] : 'text',
                'required' => (bool) ($field['required'] ?? false),
                'options' => array_values(array_filter((array) ($field['options'] ?? []))),
            ];
        }

        return array_values($normalized);
    }

    public function formFields(): array
    {
        $fields = $this->form_schema;
        if (! is_array($fields)) {
            return [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false, 'options' => []],
                ['key' => 'note', 'label' => 'Ghi chú', 'type' => 'textarea', 'required' => false, 'options' => []],
            ];
        }
        if ($fields === []) {
            return [];
        }

        $normalized = array_values(array_filter(array_map(function ($field) {
            if (! is_array($field) || empty($field['key']) || empty($field['label'])) {
                return null;
            }

            return [
                'key' => preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $field['key']),
                'label' => (string) $field['label'],
                'type' => in_array($field['type'] ?? 'text', ['text', 'textarea', 'email', 'tel', 'number', 'date', 'time', 'select', 'radio', 'checkbox', 'file', 'rating', 'likert'], true)
                    ? $field['type'] : 'text',
                'required' => (bool) ($field['required'] ?? false),
                'options' => array_values(array_filter((array) ($field['options'] ?? []))),
            ];
        }, $fields)));
        $unique = [];
        foreach ($normalized as $field) {
            if (isset($unique[$field['key']])) {
                continue;
            }
            $unique[$field['key']] = $field;
        }

        return array_values($unique);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function templates()
    {
        return $this->hasMany(DocTemplate::class);
    }
}

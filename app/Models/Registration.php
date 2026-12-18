<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    /** @use HasFactory<\Database\Factories\RegistrationFactory> */
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'campaign_id', 'reg_code', 'full_name', 'phone', 'email',
        'extra_data', 'note', 'status',
    ];
    protected function casts(): array
    {
        return ['extra_data' => 'array'];
    }
    public function campaign() { return $this->belongsTo(Campaign::class); }
}

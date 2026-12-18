<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportLog extends Model
{
    /** @use HasFactory<\Database\Factories\ExportLogFactory> */
    use HasFactory;
    protected $fillable = ['user_id', 'campaign_id', 'template_id', 'format', 'total_records', 'exported_at'];
    protected function casts(): array
    {
        return ['exported_at' => 'datetime'];
    }
    public function campaign() { return $this->belongsTo(Campaign::class); }
    public function template() { return $this->belongsTo(DocTemplate::class, 'template_id'); }
    public function user() { return $this->belongsTo(User::class); }
}

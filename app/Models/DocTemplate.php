<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocTemplate extends Model
{
    /** @use HasFactory<\Database\Factories\DocTemplateFactory> */
    use HasFactory;
    protected $fillable = [
        'campaign_id', 'name', 'type', 'page_size', 'orientation',
        'content_html', 'header_html', 'footer_html', 'is_default',
    ];
    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}

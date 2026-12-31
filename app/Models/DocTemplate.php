<?php

namespace App\Models;

use Database\Factories\DocTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocTemplate extends Model
{
    /** @use HasFactory<DocTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'campaign_id', 'template_purpose', 'name', 'type', 'page_size', 'orientation',
        'content_html', 'header_html', 'footer_html', 'is_default',
        'table_columns', 'include_all_statuses',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'include_all_statuses' => 'boolean', 'table_columns' => 'array'];
    }
}

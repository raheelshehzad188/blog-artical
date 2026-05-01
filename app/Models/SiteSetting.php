<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_name',
        'logo_url',
        'primary_color',
        'accent_color',
        'text_color',
        'background_color',
        'last_processed_category_id',
        'last_processed_post_id',
        'detail_scrape_last_post_id',
        'detail_scrape_last_title',
        'detail_scrape_last_slug',
        'detail_scrape_last_source_url',
        'detail_scrape_last_at',
    ];

    protected function casts(): array
    {
        return [
            'detail_scrape_last_at' => 'datetime',
        ];
    }
}

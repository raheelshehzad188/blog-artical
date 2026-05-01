<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'source_url',
        'content',
        'featured_image',
    ];

    protected $appends = [
        'featured_image_url',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $post): void {
            if (blank($post->slug) && filled($post->title)) {
                $post->slug = Str::slug($post->title);
            }
        });

        static::deleting(function (self $post): void {
            $path = $post->getRawOriginal('featured_image');
            if (filled($path) && ! preg_match('~^https?://~i', (string) $path) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        });
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        $value = $this->attributes['featured_image'] ?? null;
        if (blank($value)) {
            return null;
        }
        if (preg_match('~^https?://~i', (string) $value)) {
            return $value;
        }

        return Storage::disk('public')->url($value);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(PostFile::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PostQuestion::class);
    }
}

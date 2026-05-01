<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Str;

class ApiPostSerializer
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'category_id' => $post->category_id,
            'featured_image_url' => $post->featured_image_url,
            'excerpt' => Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $post->content))), 220),
            'created_at' => $post->created_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function summaryWithCategory(Post $post): array
    {
        $data = self::summary($post);
        if ($post->relationLoaded('category') && $post->category) {
            $data['category'] = [
                'id' => $post->category->id,
                'name' => $post->category->name,
                'slug' => $post->category->slug,
                'parent_id' => $post->category->parent_id,
            ];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'source_url' => $post->source_url,
            'content' => $post->content,
            'featured_image_url' => $post->featured_image_url,
            'category_id' => $post->category_id,
            'category' => $post->relationLoaded('category') && $post->category
                ? [
                    'id' => $post->category->id,
                    'name' => $post->category->name,
                    'slug' => $post->category->slug,
                    'parent_id' => $post->category->parent_id,
                ]
                : null,
            'files' => $post->relationLoaded('files')
                ? $post->files->map(fn ($f) => [
                    'id' => $f->id,
                    'file_url' => $f->file_url,
                    'file_type' => $f->file_type,
                ])->values()->all()
                : [],
            'created_at' => $post->created_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PostFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_id',
        'file_url',
        'file_type',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}

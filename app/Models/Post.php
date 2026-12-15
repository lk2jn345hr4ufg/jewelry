<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $fillable = [
        'title', 'slug', 'category', 'author', 'excerpt', 'body',
        'cover_image', 'cover_alt', 'meta_title', 'meta_description',
        'is_published', 'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Posts visible to the public: published, and not scheduled for the future. */
    public function scopeLive($query)
    {
        return $query->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeInCategory($query, ?string $category)
    {
        return $category ? $query->where('category', $category) : $query;
    }

    /** Rough reading time in minutes, at 220 words per minute. */
    public function readingTime(): int
    {
        $words = str_word_count(strip_tags((string) $this->body));

        return max(1, (int) ceil($words / 220));
    }

    public function categorySlug(): ?string
    {
        return $this->category ? Str::slug($this->category) : null;
    }

    /** Falls back to the body when no excerpt was written. */
    public function summary(int $length = 160): string
    {
        return Str::limit(trim(strip_tags($this->excerpt ?: (string) $this->body)), $length);
    }

    public function displayDate(): string
    {
        return ($this->published_at ?: $this->created_at)->format('j F Y');
    }
}

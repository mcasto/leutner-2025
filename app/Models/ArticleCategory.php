<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class ArticleCategory extends Model
{
    protected $fillable = [
        'label',
        'sort_order'
    ];

    /** URL segment for the category, e.g. "Race" -> "race" (/media/articles/race). */
    public function getSlugAttribute(): string
    {
        return Str::slug($this->label);
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class)->withTimestamps();
    }
}

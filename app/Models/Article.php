<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Article extends Model
{
    public const INDEX_CACHE_KEY = 'leutner-articles-indes';

    public static function articleCacheKey(string $slug): string
    {
        return "leutner-article-{$slug}";
    }

    /** Clear the cached article list, and one article's cached page if given. */
    public static function forgetCache(?string $slug = null): void
    {
        Cache::forget(self::INDEX_CACHE_KEY);

        if ($slug !== null) {
            Cache::forget(self::articleCacheKey($slug));
        }
    }

    protected $fillable = [
        '_id',
        'folder',
        'label',
        'byline',
        'date',
        'url',
    ];

    protected $appends = [
        'urlLabel',
        'title',
        'formatted_date',
    ];

    protected static function boot()
    {
        parent::boot();

        // Retrieve article when model is retrieved
        static::retrieved(function ($model) {
            $model->loadArticleFile();
        });

        // Delete article when model is deleted
        static::deleted(function ($model) {
            $model->deleteArticleFile();
        });
    }

    public function loadArticleFile()
    {
        $filePath = "articles/{$this->_id}.md";

        if (!Storage::disk('local')->exists($filePath)) {
            $this->setFileContents(null);

            // Some articles have no body of their own - their "content" is a
            // downloadable file (e.g. a PDF) rather than a markdown article,
            // so there's nothing missing to warn about in that case.
            if (!$this->linksToDownloadableFile()) {
                logger()->error("Article Not Found: {$filePath}");
            }

            return;
        }

        $this->setFileContents(Storage::disk('local')->get($filePath));
    }

    /**
     * "contents" comes from the markdown file, not a column. Syncing it into the
     * original attributes keeps Eloquent from treating it as a change to save.
     */
    protected function setFileContents(?string $contents): void
    {
        $this->attributes['contents'] = $contents;
        $this->syncOriginalAttribute('contents');
    }

    protected function linksToDownloadableFile(): bool
    {
        return (bool) preg_match('/\.pdf$/i', (string) $this->url);
    }

    public function deleteArticleFile()
    {
        $filePath = "articles/{$this->_id}.md";
        if (Storage::disk('local')
            ->exists($filePath)
        ) {
            Storage::disk('local')->delete($filePath);
        }
    }

    public function getUrlLabelAttribute()
    {
        return $this->folder != 'Website' ? 'View Original at ' . $this->folder : '';
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ArticleCategory::class)
            ->withTimestamps()
            ->orderBy('article_categories.sort_order');
    }

    public function getTitleAttribute()
    {
        return $this->label;
    }

    public function getFormattedDateAttribute()
    {
        return date("M j, Y", strtotime($this->date));
    }
}

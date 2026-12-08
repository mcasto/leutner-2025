<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ArticleController extends Controller
{
    public function index()
    {
        return Cache::remember(Article::INDEX_CACHE_KEY, now()->addHour(), function () {
            return ['status' => 'ok', 'data' => Article::with('categories')
                ->orderBy('date', 'DESC')
                ->get()
                ->map(function ($article) {
                    return [
                        'id'             => $article->id,
                        '_id'            => $article->_id,
                        'title'          => $article->title, // Uses accessor
                        'byline'         => $article->byline,
                        'date'           => $article->formatted_date, // Uses accessor
                        'categories'     => $article->categories->map(fn ($category) => [
                            'id'    => $category->id,
                            'label' => $category->label,
                            'slug'  => $category->slug,
                            'order' => $category->sort_order,
                        ])->values(),
                    ];
                })];
        });
    }

    public function show(Request $request, string $slug)
    {
        return Cache::remember(Article::articleCacheKey($slug), now()->addHour(), function () use ($slug) {
            $article = Article::where('_id', $slug)
                ->with('categories')
                ->first();

            if (!$article) {
                return ['status' => 'error', 'message' => 'Invalid Article Slug'];
            }

            return ['status' => 'ok', 'data' => $article];
        });
    }
}

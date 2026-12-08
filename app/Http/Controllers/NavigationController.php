<?php

namespace App\Http\Controllers;

use App\Models\ArticleCategory;
use App\Models\Navigation;
use App\Services\NavigationTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NavigationController extends Controller
{
    public const CACHE_KEY = 'leutner-nav';

    // The navigation row the article categories are listed under
    private const ARTICLES_NAV_ID = 'articles';

    public function index(NavigationTools $navTools)
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), function () use ($navTools) {
            $paths = Navigation::where('visible', true)
                ->orderBy('sort_order')
                ->get()
                ->map(function ($item) {
                    if ($item->parent == 'NULL') {
                        $item->parent = null;
                    }
                    return $item;
                });

            // Media > Articles > one item per article category
            $categories = ArticleCategory::orderBy('sort_order')
                ->get()
                ->map(fn ($category) => [
                    'id'         => "article-category-{$category->id}",
                    '_id'        => "article-category-{$category->slug}",
                    'label'      => $category->label,
                    'path'       => "/media/articles/{$category->slug}",
                    'parent'     => self::ARTICLES_NAV_ID,
                    'visible'    => 1,
                    'sort_order' => $category->sort_order,
                ]);

            return ['status' => 'ok', 'data' =>  $navTools->buildNavigationTree($paths->concat($categories))];
        });
    }
}

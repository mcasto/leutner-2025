<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArticleCategoryController extends Controller
{
    /** Save the category order: `ids` lists every category id, first to last. */
    public function order(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'integer|distinct|exists:article_categories,id',
        ]);

        $ids = $validated['ids'];
        if (count($ids) !== ArticleCategory::count()) {
            throw ValidationException::withMessages([
                'ids' => 'The order must list every category. Reload the page and try again.',
            ]);
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                ArticleCategory::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        // the menu and the article list both carry the category order
        Cache::forget(NavigationController::CACHE_KEY);
        Article::forgetCache();

        return response()->json([
            'message'    => 'Category order saved.',
            'categories' => ArticleCategory::orderBy('sort_order')->get(['id', 'label', 'sort_order']),
        ]);
    }
}

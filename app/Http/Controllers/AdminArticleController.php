<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\HTMLToMarkdown\HtmlConverter;

class AdminArticleController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => ArticleCategory::orderBy('sort_order')->get(['id', 'label', 'sort_order']),
        ]);
    }

    public function index(): JsonResponse
    {
        $articles = Article::with('categories')
            ->orderBy('date', 'DESC')
            ->get()
            ->map(fn (Article $article) => [
                'id'         => $article->_id,
                'label'      => $article->label,
                'byline'     => $article->byline,
                'date'       => $article->date,
                'folder'     => $article->folder,
                'url'        => $article->url,
                'has_body'   => $article->contents !== null,
                'categories' => $article->categories->map->only(['id', 'label'])->values(),
            ]);

        return response()->json(['articles' => $articles]);
    }

    public function show(string $slug): JsonResponse
    {
        $article = Article::with('categories')->where('_id', $slug)->firstOrFail();

        return response()->json([
            'article' => [
                'id'           => $article->_id,
                'label'        => $article->label,
                'byline'       => $article->byline,
                'date'         => $article->date,
                'folder'       => $article->folder,
                'url'          => $article->url,
                'category_ids' => $article->categories->pluck('id'),
                'markdown'     => $article->contents,
            ],
        ]);
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $article = Article::where('_id', $slug)->firstOrFail();

        $validated = $request->validate([
            'label'          => 'required|string|max:255',
            'byline'         => 'required|string|max:255',
            'url'            => 'nullable|string|max:500',
            'date'           => 'required|date_format:Y-m-d',
            'category_ids'   => 'required|array|min:1',
            'category_ids.*' => 'integer|distinct|exists:article_categories,id',
            'html'           => 'nullable|string',
        ]);

        DB::transaction(function () use ($article, $validated) {
            $article->update([
                'label'  => $validated['label'],
                'byline' => $validated['byline'],
                'url'    => $validated['url'] ?? null,
                'date'   => $validated['date'],
            ]);

            $article->categories()->sync($validated['category_ids']);
        });

        // An empty editor leaves the body alone, so an article whose content
        // is a linked file (e.g. a PDF) doesn't get an empty markdown file.
        $html = $validated['html'] ?? '';
        if (trim(strip_tags($html, '<img>')) !== '') {
            $markdown = (new HtmlConverter(['strip_tags' => false]))->convert($html);
            Storage::disk('local')->put("articles/{$slug}.md", $markdown);
        }

        Article::forgetCache($slug);

        return response()->json(['message' => "Article '{$slug}' saved."]);
    }

    public function destroy(string $slug): JsonResponse
    {
        $article = Article::where('_id', $slug)->firstOrFail();

        DB::transaction(function () use ($article) {
            $article->categories()->detach();
            $article->delete(); // the model's deleted event removes the markdown file
        });

        Storage::disk('public')->deleteDirectory("article-images/{$slug}");

        Article::forgetCache($slug);

        return response()->json(['message' => "Article '{$slug}' deleted."]);
    }
}

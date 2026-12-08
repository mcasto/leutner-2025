<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminArticlesTest extends TestCase
{
    use RefreshDatabase;

    private ArticleCategory $essays;
    private ArticleCategory $race;
    private ArticleCategory $travel;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->essays = ArticleCategory::create(['label' => 'Essays', 'sort_order' => 10]);
        $this->race   = ArticleCategory::create(['label' => 'Race', 'sort_order' => 20]);
        $this->travel = ArticleCategory::create(['label' => 'Travel', 'sort_order' => 30]);
    }

    private function makeArticle(string $slug, array $categoryIds, ?string $body = 'Body text'): Article
    {
        $article = Article::create([
            '_id'        => $slug,
            'folder'     => 'Medium',
            'label'      => ucfirst($slug),
            'byline'     => 'Carol E. Leutner',
            'date'       => '2026-01-15',
            'url'        => 'https://example.com/' . $slug,
        ]);
        $article->categories()->sync($categoryIds);

        if ($body !== null) {
            Storage::disk('local')->put("articles/{$slug}.md", $body);
        }

        return $article;
    }

    public function test_admin_endpoints_require_sign_in(): void
    {
        $this->getJson('/api/admin/articles')->assertUnauthorized();
        $this->deleteJson('/api/admin/articles/anything')->assertUnauthorized();
    }

    public function test_public_index_lists_every_category_of_an_article(): void
    {
        $this->makeArticle('multi', [$this->travel->id, $this->essays->id, $this->race->id]);

        $data = $this->getJson('/api/get-articles')->assertOk()->json('data');

        $this->assertSame(['Essays', 'Race', 'Travel'], array_column($data[0]['categories'], 'label'));
    }

    public function test_import_attaches_multiple_categories(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $html = '<html><body><article><p>Share</p><p>First paragraph.</p></article></body></html>';

        $this->post('/api/admin/articles/import', [
            'type'         => 'medium',
            'file'         => UploadedFile::fake()->createWithContent('a.html', $html),
            'id'           => 'new-article',
            'label'        => 'New Article',
            'byline'       => 'Carol E. Leutner',
            'url'          => 'https://medium.com/x',
            'date'         => '2026-12-01',
            'category_ids' => [$this->essays->id, $this->race->id, $this->travel->id],
        ], ['Accept' => 'application/json'])->assertOk()->assertJson(['id' => 'new-article']);

        $article = Article::where('_id', 'new-article')->firstOrFail();
        $this->assertCount(3, $article->categories);
        Storage::disk('local')->assertExists('articles/new-article.md');
    }

    public function test_import_requires_at_least_one_category(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/admin/articles/import', [
            'type'         => 'medium',
            'file'         => UploadedFile::fake()->createWithContent('a.html', '<p>x</p>'),
            'id'           => 'no-cats',
            'label'        => 'No Cats',
            'byline'       => 'Carol E. Leutner',
            'url'          => 'https://medium.com/x',
            'date'         => '2026-12-01',
            'category_ids' => [],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('category_ids');
    }

    public function test_show_and_update_article(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->makeArticle('edit-me', [$this->essays->id]);

        $this->getJson('/api/admin/articles/edit-me')
            ->assertOk()
            ->assertJsonPath('article.category_ids', [$this->essays->id])
            ->assertJsonPath('article.markdown', 'Body text');

        $this->putJson('/api/admin/articles/edit-me', [
            'label'        => 'Edited Title',
            'byline'       => 'Someone',
            'url'          => null,
            'date'         => '2026-02-02',
            'category_ids' => [$this->race->id, $this->travel->id],
            'html'         => '<p>New <strong>body</strong></p>',
        ])->assertOk();

        $article = Article::where('_id', 'edit-me')->firstOrFail();
        $this->assertSame('Edited Title', $article->label);
        $this->assertNull($article->url);
        $this->assertEqualsCanonicalizing([$this->race->id, $this->travel->id], $article->categories->pluck('id')->all());
        $this->assertSame('New **body**', Storage::disk('local')->get('articles/edit-me.md'));
    }

    public function test_update_with_empty_body_leaves_file_alone(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->makeArticle('pdf-article', [$this->essays->id], body: null);

        $this->putJson('/api/admin/articles/pdf-article', [
            'label'        => 'PDF',
            'byline'       => 'Carol E. Leutner',
            'url'          => 'https://example.com/file.pdf',
            'date'         => '2026-02-02',
            'category_ids' => [$this->essays->id],
            'html'         => '<br>',
        ])->assertOk();

        Storage::disk('local')->assertMissing('articles/pdf-article.md');
    }

    public function test_destroy_removes_row_links_and_files(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->makeArticle('gone', [$this->essays->id, $this->race->id]);
        Storage::disk('public')->put('article-images/gone/photo.jpg', 'x');

        $this->deleteJson('/api/admin/articles/gone')->assertOk();

        $this->assertDatabaseMissing('articles', ['_id' => 'gone']);
        $this->assertDatabaseCount('article_article_category', 0);
        Storage::disk('local')->assertMissing('articles/gone.md');
        Storage::disk('public')->assertMissing('article-images/gone/photo.jpg');
        $this->assertDatabaseCount('article_categories', 3);
    }
}

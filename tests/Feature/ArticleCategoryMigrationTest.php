<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArticleCategoryMigrationTest extends TestCase
{
    private const MIGRATION = 'database/migrations/2026_12_07_120000_create_article_article_category_table.php';

    public function test_existing_categories_are_carried_over_and_restored(): void
    {
        // Build the schema as it was before the join table existed
        $this->artisan('migrate:fresh');
        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION]);
        $this->assertTrue(Schema::hasColumn('articles', 'article_category_id'));

        $categoryId = DB::table('article_categories')->insertGetId(['label' => 'Essays', 'sort_order' => 10]);
        DB::table('articles')->insert([
            '_id' => 'old', 'folder' => 'Medium', 'label' => 'Old', 'byline' => 'B',
            'date' => '2025-01-01', 'url' => 'u',
            'article_category_id' => $categoryId,
        ]);

        $this->artisan('migrate', ['--path' => self::MIGRATION]);

        $this->assertFalse(Schema::hasColumn('articles', 'article_category_id'));
        $this->assertSame(1, DB::table('article_article_category')->where('article_category_id', $categoryId)->count());

        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION]);

        $this->assertSame($categoryId, (int) DB::table('articles')->where('_id', 'old')->value('article_category_id'));
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Articles move from a single category (articles.article_category_id) to
 * any number of categories through a join table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_article_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['article_id', 'article_category_id']);
        });

        // Carry every article's existing category over to the join table
        DB::table('article_article_category')->insertUsing(
            ['article_id', 'article_category_id', 'created_at', 'updated_at'],
            DB::table('articles')
                ->whereNotNull('article_category_id')
                ->select('id', 'article_category_id', DB::raw('CURRENT_TIMESTAMP'), DB::raw('CURRENT_TIMESTAMP'))
        );

        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['article_category_id']);
            $table->dropColumn('article_category_id');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('article_category_id')->nullable()->constrained()->cascadeOnDelete();
        });

        // An article in several categories keeps only its lowest-sorted one
        $links = DB::table('article_article_category')
            ->join('article_categories', 'article_categories.id', '=', 'article_article_category.article_category_id')
            ->orderBy('article_categories.sort_order')
            ->get(['article_article_category.article_id', 'article_article_category.article_category_id'])
            ->unique('article_id');

        foreach ($links as $link) {
            DB::table('articles')
                ->where('id', $link->article_id)
                ->update(['article_category_id' => $link->article_category_id]);
        }

        Schema::dropIfExists('article_article_category');
    }
};

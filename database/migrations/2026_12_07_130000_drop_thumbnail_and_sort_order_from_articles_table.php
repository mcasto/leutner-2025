<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Articles are listed by date and have no thumbnails, so neither column is read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['thumbnail', 'sort_order']);
        });
    }

    public function down(): void
    {
        // The old values are gone; the columns come back with neutral defaults
        Schema::table('articles', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('url');
            $table->string('thumbnail')->default('')->after('sort_order');
        });
    }
};

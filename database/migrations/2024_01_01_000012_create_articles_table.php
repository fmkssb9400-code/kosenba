<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 300)->comment('記事タイトル');
            $table->string('slug', 300)->unique()->comment('URL用スラッグ');
            $table->string('category', 100)->comment('記事カテゴリ');
            $table->text('excerpt')->nullable()->comment('記事要約');
            $table->longText('content')->comment('記事本文');
            $table->string('featured_image_url', 500)->nullable()->comment('アイキャッチ画像URL');
            $table->string('author', 100)->nullable()->comment('著者名');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft')->comment('ステータス');
            $table->timestamp('published_at')->nullable()->comment('公開日時');
            $table->bigInteger('view_count')->default(0)->comment('閲覧数');
            $table->string('seo_title', 200)->nullable()->comment('SEOタイトル');
            $table->string('seo_description', 300)->nullable()->comment('SEO説明文');
            $table->string('seo_keywords', 500)->nullable()->comment('SEOキーワード');
            $table->boolean('is_featured')->default(false)->comment('注目記事フラグ');
            $table->timestamps();

            $table->index('slug');
            $table->index('category');
            $table->index('status');
            $table->index('published_at');
            $table->index('view_count');
            $table->index('is_featured');
            $table->fullText(['title', 'excerpt', 'content']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
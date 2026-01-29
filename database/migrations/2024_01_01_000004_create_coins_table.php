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
        Schema::create('coins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->comment('カテゴリID');
            $table->string('name', 200)->comment('古銭名');
            $table->string('slug', 200)->unique()->comment('URL用スラッグ');
            $table->integer('year_start')->nullable()->comment('発行開始年');
            $table->integer('year_end')->nullable()->comment('発行終了年');
            $table->string('denomination', 50)->nullable()->comment('額面');
            $table->string('era', 50)->nullable()->comment('時代（明治、大正、昭和等）');
            $table->string('material', 100)->nullable()->comment('材質');
            $table->decimal('weight_grams', 8, 3)->nullable()->comment('重量（グラム）');
            $table->decimal('diameter_mm', 6, 2)->nullable()->comment('直径（mm）');
            $table->decimal('thickness_mm', 5, 2)->nullable()->comment('厚さ（mm）');
            $table->bigInteger('mintage')->nullable()->comment('発行枚数');
            $table->integer('rarity_score')->default(1)->comment('希少度スコア（1-10）');
            $table->text('description')->nullable()->comment('詳細説明');
            $table->text('historical_note')->nullable()->comment('歴史的背景');
            $table->text('identification_tips')->nullable()->comment('識別ポイント');
            $table->string('main_image_url', 500)->nullable()->comment('メイン画像URL');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->string('seo_title', 200)->nullable()->comment('SEOタイトル');
            $table->string('seo_description', 300)->nullable()->comment('SEO説明文');
            $table->string('seo_keywords', 500)->nullable()->comment('SEOキーワード');
            $table->bigInteger('view_count')->default(0)->comment('閲覧数');
            $table->timestamps();

            $table->index('category_id');
            $table->index('slug');
            $table->index('year_start');
            $table->index('year_end');
            $table->index('rarity_score');
            $table->index('is_active');
            $table->index('view_count');
            $table->index(['category_id', 'is_active', 'rarity_score'], 'idx_category_active_rarity');
            $table->fullText(['name', 'description']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coins');
    }
};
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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('カテゴリ名');
            $table->string('slug', 100)->unique()->comment('URL用スラッグ');
            $table->text('description')->nullable()->comment('カテゴリ説明');
            $table->integer('sort_order')->default(0)->comment('表示順');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->string('seo_title', 200)->nullable()->comment('SEOタイトル');
            $table->string('seo_description', 300)->nullable()->comment('SEO説明文');
            $table->timestamps();

            $table->index('slug');
            $table->index('sort_order');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
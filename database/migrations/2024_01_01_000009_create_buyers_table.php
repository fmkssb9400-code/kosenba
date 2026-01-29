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
        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->comment('業者名');
            $table->string('slug', 200)->unique()->comment('URL用スラッグ');
            $table->enum('company_type', ['individual', 'company', 'chain'])->comment('業者種別');
            $table->text('description')->nullable()->comment('業者説明');
            $table->text('strengths')->nullable()->comment('強み・特徴');
            $table->string('website_url', 500)->nullable()->comment('公式サイトURL');
            $table->string('business_hours', 200)->nullable()->comment('営業時間');
            $table->integer('established_year')->nullable()->comment('設立年');
            $table->string('license_number', 100)->nullable()->comment('許可番号');
            $table->decimal('rating_score', 3, 2)->default(0)->comment('評価スコア（5点満点）');
            $table->integer('review_count')->default(0)->comment('レビュー数');
            $table->boolean('is_featured')->default(false)->comment('注目業者フラグ');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->string('seo_title', 200)->nullable()->comment('SEOタイトル');
            $table->string('seo_description', 300)->nullable()->comment('SEO説明文');
            $table->timestamps();

            $table->index('slug');
            $table->index('company_type');
            $table->index('rating_score');
            $table->index('is_featured');
            $table->index('is_active');
            $table->index(['is_active', 'is_featured', 'rating_score'], 'idx_active_featured_rating');
            $table->fullText(['name', 'description']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buyers');
    }
};
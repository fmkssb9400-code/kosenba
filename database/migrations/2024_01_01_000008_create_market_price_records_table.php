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
        Schema::create('market_price_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coin_id')->constrained('coins')->onDelete('cascade')->comment('古銭ID');
            $table->foreignId('condition_id')->constrained('conditions')->comment('保存状態ID');
            $table->date('record_date')->comment('記録日');
            $table->decimal('price_min', 12, 2)->nullable()->comment('最低価格（円）');
            $table->decimal('price_max', 12, 2)->nullable()->comment('最高価格（円）');
            $table->decimal('price_average', 12, 2)->nullable()->comment('平均価格（円）');
            $table->integer('sample_count')->default(1)->comment('サンプル数');
            $table->string('data_source', 200)->nullable()->comment('データソース');
            $table->text('note')->nullable()->comment('備考');
            $table->boolean('is_verified')->default(false)->comment('検証済みフラグ');
            $table->timestamps();

            $table->index(['coin_id', 'condition_id'], 'idx_coin_condition');
            $table->index('record_date');
            $table->index('price_average');
            $table->index(['coin_id', 'record_date', 'condition_id'], 'idx_coin_date_condition');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('market_price_records');
    }
};
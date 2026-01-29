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
        Schema::create('coin_buyer_strengths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coin_id')->constrained('coins')->onDelete('cascade')->comment('古銭ID');
            $table->foreignId('buyer_id')->constrained('buyers')->onDelete('cascade')->comment('買取業者ID');
            $table->enum('strength_level', ['low', 'medium', 'high', 'expert'])->comment('得意度レベル');
            $table->string('specialization_note', 500)->nullable()->comment('専門性メモ');
            $table->date('last_updated')->nullable()->comment('最終更新日');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->timestamps();

            $table->unique(['coin_id', 'buyer_id'], 'unique_coin_buyer');
            $table->index('coin_id');
            $table->index('buyer_id');
            $table->index('strength_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coin_buyer_strengths');
    }
};
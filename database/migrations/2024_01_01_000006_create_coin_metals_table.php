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
        Schema::create('coin_metals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coin_id')->constrained('coins')->onDelete('cascade')->comment('古銭ID');
            $table->enum('metal_type', ['gold', 'silver', 'platinum', 'copper'])->comment('金属種別');
            $table->decimal('purity', 5, 3)->comment('品位（0.999等）');
            $table->decimal('weight_grams', 8, 3)->comment('該当金属重量（グラム）');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->timestamps();

            $table->unique(['coin_id', 'metal_type'], 'unique_coin_metal');
            $table->index('coin_id');
            $table->index('metal_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coin_metals');
    }
};
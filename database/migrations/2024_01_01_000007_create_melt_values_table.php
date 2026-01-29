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
        Schema::create('melt_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coin_id')->constrained('coins')->onDelete('cascade')->comment('古銭ID');
            $table->date('calculation_date')->comment('計算日');
            $table->decimal('total_value_yen', 10, 2)->comment('地金換算総額（円）');
            $table->decimal('gold_value_yen', 10, 2)->default(0)->comment('金価値（円）');
            $table->decimal('silver_value_yen', 10, 2)->default(0)->comment('銀価値（円）');
            $table->decimal('platinum_value_yen', 10, 2)->default(0)->comment('プラチナ価値（円）');
            $table->decimal('copper_value_yen', 10, 2)->default(0)->comment('銅価値（円）');
            $table->timestamps();

            $table->unique(['coin_id', 'calculation_date'], 'unique_coin_date');
            $table->index('coin_id');
            $table->index('calculation_date');
            $table->index('total_value_yen');
            $table->index(['calculation_date', 'total_value_yen'], 'idx_date_value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('melt_values');
    }
};
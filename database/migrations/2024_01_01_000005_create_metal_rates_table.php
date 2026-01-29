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
        Schema::create('metal_rates', function (Blueprint $table) {
            $table->id();
            $table->enum('metal_type', ['gold', 'silver', 'platinum', 'copper'])->comment('金属種別');
            $table->date('rate_date')->comment('相場日付');
            $table->decimal('rate_per_gram', 10, 2)->comment('1グラム単価（円）');
            $table->string('source', 100)->nullable()->comment('データソース');
            $table->timestamps();

            $table->unique(['metal_type', 'rate_date'], 'unique_metal_date');
            $table->index('metal_type');
            $table->index('rate_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metal_rates');
    }
};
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
        Schema::create('buyer_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('buyers')->onDelete('cascade')->comment('買取業者ID');
            $table->enum('contact_type', ['phone', 'email', 'address', 'fax'])->comment('連絡先種別');
            $table->string('value', 300)->comment('連絡先値');
            $table->string('label', 100)->nullable()->comment('ラベル');
            $table->boolean('is_primary')->default(false)->comment('メイン連絡先フラグ');
            $table->boolean('is_public')->default(true)->comment('公開フラグ');
            $table->timestamps();

            $table->index('buyer_id');
            $table->index('contact_type');
            $table->index('is_primary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buyer_contacts');
    }
};
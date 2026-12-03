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
            $table->uuid('id')->primary();

            $table->uuid('user_id')->nullable();

            $table->string('slug')->unique();

            $table->string('image')->nullable();

            $table->boolean('is_active')->default(true);

            $table->uuid('parent_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('parent_id')
                ->references('id')
                ->on('categories')
                ->nullOnDelete();

            $table->index('parent_id');
            $table->index('is_active');
            $table->index('user_id');
        });

        Schema::create('category_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('category_id');

            $table->string('locale', 10);

            $table->string('name');
            $table->text('description')->nullable();

            $table->timestamps();

            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->cascadeOnDelete();

            $table->unique([
                'category_id',
                'locale',
            ]);

            $table->index('locale');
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

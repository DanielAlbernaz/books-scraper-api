<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('scrapes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('status', 20);
            $table->unsignedTinyInteger('active_lock')->nullable()->unique();
            $table->string('batch_id')->nullable();
            $table->unsignedInteger('total_pages')->default(0);
            $table->unsignedInteger('processed_pages')->default(0);
            $table->unsignedInteger('failed_pages')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('unchanged_count')->default(0);
            $table->string('error', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('url', 512)->unique();
            $table->string('upc', 64);
            $table->string('title', 512);
            $table->unsignedInteger('price_cents')->index();
            $table->unsignedInteger('stock');
            $table->unsignedTinyInteger('rating')->index();
            $table->ulid('last_scrape_id')->nullable();
            $table->timestamps();
        });

        Schema::create('price_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_cents');
            $table->timestamp('recorded_at');
            $table->index(['book_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_histories');
        Schema::dropIfExists('books');
        Schema::dropIfExists('scrapes');
        Schema::dropIfExists('categories');
    }
};
